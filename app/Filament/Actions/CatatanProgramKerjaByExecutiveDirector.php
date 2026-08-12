<?php

namespace App\Filament\Actions;

use App\Enums\StatusApproval;
use App\Filament\Components\Schema\ProjectRevisionSchema;
use App\Models\ProgramKerja;
use App\Services\BuatCatatanRevisi;
use Filament\Actions\Action;

class CatatanProgramKerjaByExecutiveDirector
{
    public static function make($user = null)
    {
        $user = $user ?? auth()->user();

        if (! $user->hasRole(['PLH'])) {
            return;
        }

        return Action::make('catatanProgramKerjaByExecutiveDirector')
            ->label('Buat project notes')
            ->color('info')
            ->requiresConfirmation()
            ->modalHeading('Buat project notes')
            ->visible(function ($record) {
                return $record->status_approval == StatusApproval::DIAJUKAN_KE_PLH;
            })
            ->schema(
                fn(ProgramKerja $record) => ProjectRevisionSchema::make($record, false)
            )
            ->action(function (ProgramKerja $record, array $data) {
                app(BuatCatatanRevisi::class)
                    ->execute(
                        record: $record,
                        data: $data,
                    );
            });
    }
}
