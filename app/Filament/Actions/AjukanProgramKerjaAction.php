<?php

namespace App\Filament\Actions;

use App\Enums\StatusApproval;
use App\Filament\Helpers\DisplayBudgetProjectHelper;
use App\Filament\Helpers\DisplayProjectHelper;
use App\Models\ProgramKerja;
use App\Services\ProgramKerjaStatusUpdater;
use App\Utils\ScheduleConflict\DraftProgramKerjaScheduleConflict;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\DB;

class AjukanProgramKerjaAction
{
    public static function make($idProgram = null): Action
    {
        return Action::make('ajukanProgram')
            ->label('Ajukan Project')
            ->icon('heroicon-o-paper-airplane')
            ->color('info')
            ->requiresConfirmation()
            ->modalWidth('2xl')
            // KUNCINYA: Paksa record menjadi ProgramKerja jika idProgram disediakan
            ->record(fn() => $idProgram ? ProgramKerja::find($idProgram) : null)
            ->visible(
                fn(?ProgramKerja $record) =>
                $record &&
                    ($record->id_organization == auth()->user()->id_organization || auth()->user()->hasRole('PIC')) &&
                    in_array(
                        $record->status_approval,
                        StatusApproval::showForEditable()
                    ) &&
                    !auth()->user()->hasRole(['PLH', 'SUPER_ADMIN', 'KEPALA_UNIT']) &&
                    $record->isComplete()
            )
            ->modalHeading('Ajukan Project?')
            ->schema(function (ProgramKerja $record) {
                $state = $record->toScheduleConflictState();

                $conflictHTML = app(DraftProgramKerjaScheduleConflict::class)
                    // excludeEventId: null (service harus exclude per item jika key numeric)
                    ->execute(state: $state, excludeEventId: null, bufferMinutes: 0);
                $hasConflict = !empty($conflictHTML);

                return [
                    Hidden::make('has_conflict')->default($hasConflict),
                    TextEntry::make('nama_program_kerja')
                        ->label('Nama project')
                        ->getStateUsing(fn(ProgramKerja $record) => DisplayProjectHelper::make($record->id)),
                    TextEntry::make('anggaran_project')
                        ->getStateUsing(fn(ProgramKerja $record) => DisplayBudgetProjectHelper::make($record->id))
                        ->label('Budget project')
                        ->default(0),
                    TextEntry::make('conflict_alert')
                        ->hiddenLabel()
                        ->visible($hasConflict)
                        ->state(new HtmlString($conflictHTML)),
                    Textarea::make('catatan_bentrok')
                        ->label('Alasan/Catatan Pengajuan')
                        ->required($hasConflict)
                        ->visible($hasConflict || in_array(
                            $record->status_approval,
                            StatusApproval::showInRejectedNotification()
                        ))
                        ->placeholder(function () use ($hasConflict) {
                            return $hasConflict ? 'Project ini tetap diajukan kareana...' : 'Catatan project';
                        })
                        ->rows(3),
                ];
            })
            ->action(function (ProgramKerja $record, array $data) {
                $user = auth()->user();
                if (!$user) return; // Keamanan dasar

                $orgName = $user->organization?->nama_organization; // Gunakan ?-> untuk mencegah null error
                $isFastTrack = in_array($orgName, ["GA1", "GA2"]);

                // Tentukan target status & phase berdasarkan organisasi
                $targetStatus = $isFastTrack ? StatusApproval::DIAJUKAN_KE_PLH : StatusApproval::DIAJUKAN;
                $targetPhase  = $isFastTrack ? 'Diajukan Langsung ke Executive Director' : 'Diajukan';

                try {
                    // Gunakan DB Transaction agar Catatan dan Status tersimpan secara atomik (bersamaan)
                    DB::transaction(function () use ($record, $data, $user, $targetStatus, $targetPhase) {

                        // 1. Simpan Catatan Bentrok (jika ada)
                        if (!empty($data['has_conflict']) && !empty($data['catatan_bentrok'])) {
                            $record->catatanProgramKerja()->create([
                                'catatan' => $data['catatan_bentrok'],
                                'created_by' => $user->id,
                            ]);
                        }

                        // 2. Update Status menggunakan Updater yang tersentralisasi
                        app(ProgramKerjaStatusUpdater::class)->update(
                            record: $record,
                            toStatus: $targetStatus,
                            phase: $targetPhase,
                            actor: $user,
                            enforceTransition: true
                        );
                    });

                    Notification::make()
                        ->title('Project berhasil diajukan')
                        ->success()
                        ->send();
                } catch (\Throwable $th) {
                    report($th); // Catat error di log Laravel
                    Notification::make()
                        ->title('Gagal mengajukan project: ' . $th->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }
}
