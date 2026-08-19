<?php

namespace App\Filament\Actions;

use App\Enums\StatusApproval;
use App\Utils\Budget\DisplayBudgetProjectHelper;
use App\Utils\ProgramKerja\DisplayProjectHelper;
use App\Models\ProgramKerja;
use App\Services\ProgramKerjaStatusUpdater;
use App\Utils\ScheduleConflict\DraftProgramKerjaScheduleConflict;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
                    (in_array($record->id_organization, auth()->user()->organizationIds()) || auth()->user()->hasRole(['PIC'])) &&
                    in_array(
                        $record->status_approval,
                        StatusApproval::showForEditable()
                    ) &&
                    !auth()->user()->hasRole(['PLH', 'SUPER_ADMIN', 'KEPALA_UNIT']) &&
                    $record->isComplete()
            )
            ->modalHeading('Ajukan Project?')
            ->schema(function (ProgramKerja $record) {
                // Compute initial count for visibility setup - CACHED
                $rawConflicts = app(DraftProgramKerjaScheduleConflict::class)->getCachedConflicts($record);
                $grouped = $rawConflicts['grouped'] ?? [];

                $hasConflict = !empty($grouped);
                $totalPages = count($grouped);

                // Build detailed options matching the specific Event names
                $conflictOptions = [];
                $index = 1;
                foreach ($grouped as $g) {
                    $title = $g['title'] ?? 'Event';
                    $titleClean = str_contains($title, ' — ') ? explode(' — ', $title, 2)[1] : $title;
                    $conflictOptions[$index] = "Event {$index} dari {$totalPages} ({$titleClean})";
                    $index++;
                }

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
                        ->state(function (Get $get) use ($record) {
                            $currentPage = (int) ($get('conflict_page') ?? 1);

                            $conflictResult = app(DraftProgramKerjaScheduleConflict::class)
                                ->executePaginatedCached(
                                    record: $record,
                                    page: $currentPage,
                                    perPage: 1,
                                    maxItems: 20
                                );

                            $htmlContent = $conflictResult['html'] ?? '';

                            return new HtmlString('
                            <div style="display: block;">
                                <style>
                                    @keyframes conflict-pulse {
                                        0%, 100% { opacity: 1; }
                                        50% { opacity: .4; }
                                    }
                                </style>
                                <div wire:loading.remove style="display: block;">
                                    ' . $htmlContent . '
                                </div>
                                <div wire:loading style="display: none; animation: conflict-pulse 1.5s infinite; border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px; background: #f9fafb;">
                                    <div style="height: 20px; background: #e5e7eb; border-radius: 4px; width: 60%; margin-bottom: 10px;"></div>
                                    <div style="height: 14px; background: #e5e7eb; border-radius: 4px; width: 40%; margin-bottom: 20px;"></div>
                                    <div style="height: 40px; background: #e5e7eb; border-radius: 6px; width: 100%;"></div>
                                </div>
                            </div>
                            ');
                        }),
                    Select::make('conflict_page')
                        ->label('Pilih Event Bentrok')
                        ->options($conflictOptions)
                        ->default(1)
                        ->selectablePlaceholder(false)
                        ->live()
                        ->visible($hasConflict && $totalPages > 1),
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
                $targetPhase  = $isFastTrack ? 'Diajukan Langsung ke Pelaksana Harian (ED)' : 'Diajukan';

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
