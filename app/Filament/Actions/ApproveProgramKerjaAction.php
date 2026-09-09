<?php

namespace App\Filament\Actions;

use App\Enums\StatusApproval;
use App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource;
use App\Services\ProgramKerjaStatusUpdater;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ApproveProgramKerjaAction
{
    public static function make($user = null): Action
    {
        if (!$user) {
            $user = auth()->user();
        }
        return Action::make('approveProgramKU')
            ->label('Approve Project')
            ->color('info')
            ->visible(fn($record) => ($user && $user->hasRole(['KEPALA_UNIT']) && in_array($record->id_organization, $user->organizationIds()) && $record->status_approval == StatusApproval::DIAJUKAN))
            ->requiresConfirmation()
            ->modalHeading('Approve Project?')
            ->action(function ($record) {
                // Menggunakan services
                app(ProgramKerjaStatusUpdater::class)->update(
                    record: $record,
                    toStatus: StatusApproval::DIAPPROVE_KEPALA_UNIT,
                    phase: 'Approved',
                    actor: auth()->user(),
                );
                Notification::make()->title('Project Approved')->success()->send();
            })
            ->successRedirectUrl(ApprovalProgramKerjaResource::getUrl('index'));
    }
}
