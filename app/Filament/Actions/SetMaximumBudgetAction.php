<?php

namespace App\Filament\Actions;

use App\Enums\StatusApproval;
use App\Filament\Resources\ApprovalProgramKerjas\ApprovalProgramKerjaResource;
use App\Models\ProgramKerja;
use App\Services\ProgramKerjaStatusUpdater;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

class SetMaximumBudgetAction
{
    public static function make($user = null): Action
    {
        if (!$user) {
            $user = auth()->user();
        }
        return Action::make('setMaxBudget')
            ->label('Set Project Maximum Budget')
            ->button()
            ->color('info')
            ->visible(fn() => ($user->hasRole(['KEPALA_UNIT'])))
            ->requiresConfirmation()
            ->modalHeading('Set project maximum budget?')
            ->schema([
                TextInput::make('max_anggaran')
                    ->numeric()
                    ->default(function ($record) {
                        if ($record->max_anggaran > 0) {
                            return $record->max_anggaran;
                        } else {
                            return null;
                        }
                    })
                    ->required()
            ])
            ->action(function (ProgramKerja $record, array $data) {
                $record->update(['max_anggaran' => $data['max_anggaran']]);
                Notification::make()->title('Berhasil')->success()->send();
            })
            ->successRedirectUrl(url()->previous());
    }
}
