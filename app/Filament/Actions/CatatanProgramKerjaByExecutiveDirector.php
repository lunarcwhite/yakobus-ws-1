<?php

namespace App\Filament\Actions;

use App\Enums\StatusApproval;
use App\Enums\StatusRevisi;
use App\Filament\Components\ProjectRevisionSchema;
use App\Models\ProgramKerja;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class CatatanProgramKerjaByExecutiveDirector
{
    public static function make($user = null)
    {
        $user = $user ?? auth()->user();

        if (! $user->hasRole('PLH')) {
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
                fn (ProgramKerja $record) => ProjectRevisionSchema::make($record)
            )
            ->action(function (ProgramKerja $record, array $data) {
                foreach (($data['revisi'] ?? []) as $revisi) {
                    $record->revisiProgramKerja()->create([
                        'id_user' => auth()->id(),
                        'bagian_yang_perlu_direvisi' => $revisi['bagian_yang_perlu_direvisi'] ?? null,
                        'keterangan_revisi' => $revisi['keterangan_revisi'] ?? null,
                        'status_revisi' => StatusRevisi::CatatanExecutiveDirector,
                    ]);
                }

                foreach (($data['revisi_issue_picker'] ?? []) as $revisiAuto) {
                    $record->revisiProgramKerja()->create([
                        'id_user' => auth()->id(),
                        'bagian_yang_perlu_direvisi' => 'Tanggal pelaksanaan event',
                        'keterangan_revisi' => $revisiAuto['keterangan_revisi'] ?? null,
                        'status_revisi' => StatusRevisi::CatatanExecutiveDirector,
                    ]);
                }

                Notification::make()
                    ->title('Berhasil memberi catatan ke project')
                    ->success()
                    ->send();
            });
    }
}
