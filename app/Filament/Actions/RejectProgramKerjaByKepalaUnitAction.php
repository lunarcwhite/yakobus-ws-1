<?php

namespace App\Filament\Actions;

use App\Enums\StatusApproval;
use App\Filament\Helpers\DisplayBudgetProjectHelper;
use App\Models\ProgramKerja;
use App\Services\ProgramKerjaStatusUpdater;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;

class RejectProgramKerjaByKepalaUnitAction
{
    public static function make($user = null, $idProgram = null): Action
    {
        if (!$user) {
            $user = auth()->user();
        }
        return Action::make('rejectProgram')
            ->label(fn($record) => ($record->status_approval == StatusApproval::DIREJECT_KEPALA_UNIT) ? 'Tambah revisi' : 'Reject Project')
            ->color('danger')
            ->visible(fn($record) => $user->hasRole('KEPALA_UNIT') && $record->status_approval == StatusApproval::DIAJUKAN)
            ->requiresConfirmation()
            ->modalHeading('Reject Project?')
            ->schema([
                TextEntry::make('nama_program_kerja')
                    ->label('Nama project')
                    ->formatStateUsing(fn(ProgramKerja $record) => $record->nama_program_kerja),
                TextEntry::make('anggaran_project')
                    ->label('Budget project')
                    ->getStateUsing(fn(ProgramKerja $record) => DisplayBudgetProjectHelper::make($record->id))
                    ->money('IDR', locale: 'id')
                    ->default(0)
                    ->html(),
                Repeater::make('revisi')
                    ->hiddenLabel()
                    ->schema([
                        Select::make('bagian_yang_perlu_direvisi')
                            ->label('Bagian yang perlu perbaikan')
                            ->options([
                                'Informasi project' => 'Informasi project',
                                'Outcome' => 'Outcome',
                                'Tanggal pelaksanaan event' => 'Tanggal pelaksanaan event',
                                'Sasaran peserta' => 'Sasaran peserta',
                                'Phase project' => 'Project phase',
                                'Raci' => 'Raci',
                                'Budget project' => 'Budget project',
                            ])->live()->native(false),
                        Textarea::make('keterangan_revisi')->label('Keterangan revisi'),
                    ])->createItemButtonLabel('Tambah catatan')->itemNumbers(),
            ])
            ->action(function (ProgramKerja $record, array $data) { // Menggunakan Type Hinting ProgramKerja
                foreach ($data['revisi'] as $revisi) {
                    $record->revisiProgramKerja()->create([ // Menggunakan relasi model jika tersedia
                        'id_user' => auth()->id(),
                        'bagian_yang_perlu_direvisi' => $revisi['bagian_yang_perlu_direvisi'],
                        'keterangan_revisi' => $revisi['keterangan_revisi'],
                    ]);
                }

                // Menggunakan services

                app(ProgramKerjaStatusUpdater::class)->update(
                    record: $record,
                    toStatus: StatusApproval::DIREJECT_KEPALA_UNIT,
                    phase: 'Rejected',
                    actor: auth()->user(),
                );

                Notification::make()->title('Project direject')->success()->send();
            });
    }
}
