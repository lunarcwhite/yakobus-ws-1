<?php

namespace App\Filament\Actions;

use App\Enums\StatusApproval;
use App\Filament\Components\ProjectRevisionSchema;
use App\Models\ProgramKerja;
use App\Services\ProgramKerjaStatusUpdater;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class RejectProgramKerjaByKepalaUnitAction
{
    public static function make($user = null): Action
    {
        $user ??= auth()->user();

        return Action::make('rejectProgram')
            ->label(
                fn(ProgramKerja $record) => ($record->status_approval == StatusApproval::DIREJECT_KEPALA_UNIT)
                    ? 'Tambah revisi'
                    : 'Reject Project'
            )
            ->color('danger')
            ->visible(
                fn(ProgramKerja $record) =>
                $user->hasRole('KEPALA_UNIT')
                    && $record->status_approval == StatusApproval::DIAJUKAN
            )
            ->requiresConfirmation()
            ->modalHeading('Reject Project?')
            ->schema(
                fn(ProgramKerja $record) =>
                ProjectRevisionSchema::make($record)
            )
            ->action(function (ProgramKerja $record, array $data) {
                foreach (($data['revisi'] ?? []) as $revisi) {
                    $record->revisiProgramKerja()->create([
                        'id_user' => auth()->id(),
                        'bagian_yang_perlu_direvisi' => $revisi['bagian_yang_perlu_direvisi'] ?? null,
                        'keterangan_revisi' => $revisi['keterangan_revisi'] ?? null,
                    ]);
                }

                foreach (($data['revisi_issue_picker'] ?? []) as $revisiAuto) {
                    $record->revisiProgramKerja()->create([
                        'id_user' => auth()->id(),
                        'bagian_yang_perlu_direvisi' => 'Tanggal pelaksanaan event',
                        'keterangan_revisi' => $revisiAuto['keterangan_revisi'] ?? null,
                    ]);
                }

                app(ProgramKerjaStatusUpdater::class)->update(
                    record: $record,
                    toStatus: StatusApproval::DIREJECT_KEPALA_UNIT,
                    phase: 'Rejected',
                    actor: auth()->user(),
                );

                Notification::make()
                    ->title('Project direject')
                    ->success()
                    ->send();
            });
    }
}
