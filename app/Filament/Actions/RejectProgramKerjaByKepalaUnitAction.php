<?php

namespace App\Filament\Actions;

use App\Enums\StatusApproval;
use App\Filament\Components\Schema\ProjectRevisionSchema;
use App\Models\ProgramKerja;
use App\Services\BuatCatatanRevisi;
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
                $user->hasRole(['KEPALA_UNIT'])
                    && $record->status_approval == StatusApproval::DIAJUKAN
            )
            ->requiresConfirmation()
            ->modalHeading('Reject Project?')
            ->schema(
                fn(ProgramKerja $record) =>
                ProjectRevisionSchema::make($record, false)
            )
            ->action(function (ProgramKerja $record, array $data) {
                app(BuatCatatanRevisi::class)
                    ->execute(
                        record: $record,
                        data: $data,
                    );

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
