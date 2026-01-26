<?php

namespace App\Filament\Actions;

use App\Enums\StatusApproval;
use App\Filament\Helpers\AnggaranLinkHelper;
use App\Models\ProgramKerja;
use App\Services\ProgramKerjaStatusUpdater;
use App\Utils\QueryUtils;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;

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
                    $record->id_organization == auth()->user()->id_organization &&
                    in_array(
                        $record->status_approval,
                        StatusApproval::showForEditable()
                    ) &&
                    !auth()->user()->hasRole('PLH') &&
                    $record->isComplete()
            )
            ->modalHeading('Ajukan Project?')
            ->schema(function (ProgramKerja $record) {
                $conflictHTML = $record->getScheduleConflictAlert();
                $hasConflict = !empty($conflictHTML);

                return [
                    Hidden::make('has_conflict')->default($hasConflict),
                    TextEntry::make('nama_program_kerja')
                        ->label('Nama project')
                        ->formatStateUsing(fn() => $record->nama_program_kerja),
                    TextEntry::make('anggaran_project')
                        ->getStateUsing(fn() => QueryUtils::getGrandTotal(['id_program_kerja' => $record->id]))
                        ->label('Budget project')
                        ->money('IDR', locale: 'id')
                        ->default(0)
                        ->belowContent(function () use ($record) {
                            return AnggaranLinkHelper::make($record);
                        }),
                    TextEntry::make('conflict_alert')
                        ->hiddenLabel()
                        ->visible($hasConflict)
                        ->state(new HtmlString($conflictHTML)),
                    Textarea::make('catatan_bentrok')
                        ->label('Alasan/Catatan Pengajuan')
                        ->required($hasConflict)
                        ->visible($hasConflict)
                        ->placeholder('Project tetap diajukan karena....')
                        ->rows(3),
                ];
            })
            ->action(function (ProgramKerja $record, array $data) {
                $user = auth()->user();

                if (!empty($data['has_conflict']) && !empty($data['catatan_bentrok'])) {
                    $record->catatanProgramKerja()->create([
                        'catatan' => $data['catatan_bentrok'],
                        'created_by' => $user->id,
                    ]);
                }

                app(ProgramKerjaStatusUpdater::class)->update(
                    record: $record,
                    toStatus: StatusApproval::DIAJUKAN,
                    phase: 'Diajukan',
                    actor: auth()->user(),
                );

                Notification::make()->title('Project Berhasil Diajukan')->success()->send();
            });
    }
}
