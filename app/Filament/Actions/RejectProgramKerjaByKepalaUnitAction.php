<?php

namespace App\Filament\Actions;

use App\Enums\StatusApproval;
use App\Filament\Helpers\DisplayBudgetProjectHelper;
use App\Filament\Helpers\IssuePickerFormHelper;
use App\Models\ProgramKerja;
use App\Services\ProgramKerjaStatusUpdater;
use App\Utils\ProjectIssueListMapper;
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

        // Ambil record
        $record = ProgramKerja::find($idProgram);

        // Ambil konflik jadwal (RAW)
        $conflicts = $record?->getScheduleConflictAlert(
            global: true,
            asHtml: false
        );

        // Convert konflik → daftar isu
        $issuesList = ProjectIssueListMapper::make($conflicts ?? []);

        return Action::make('rejectProgram')
            ->label(
                fn($record) => ($record->status_approval == StatusApproval::DIREJECT_KEPALA_UNIT)
                    ? 'Tambah revisi'
                    : 'Reject Project'
            )
            ->color('danger')
            ->visible(
                fn($record) =>
                $user->hasRole('KEPALA_UNIT')
                    && $record->status_approval == StatusApproval::DIAJUKAN
            )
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
                    ->html(),

                // 🔥 ISSUE PICKER (tidak diubah)
                ...IssuePickerFormHelper::schema(
                    issuesList: $issuesList,
                    repeaterName: 'revisi_issue_picker',  // penting agar tidak bentrok!
                    repeaterLabel: 'Catatan revisi otomatis',
                    canAdd: false
                ),

                // 🔥 Repeater manual kamu seperti semula (Select + Textarea)
                Repeater::make('revisi')
                    ->label('Catatan revisi tambahan')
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
                                'Budget project' => 'Project budget',
                            ])
                            ->native(false),

                        Textarea::make('keterangan_revisi')
                            ->label('Keterangan revisi'),
                    ])
                    ->addActionLabel('Tambah catatan manual')
                    ->itemNumbers(),
            ])


            ->action(function (ProgramKerja $record, array $data) {

                // Simpan revisi hasil input user
                foreach ($data['revisi'] as $revisi) {
                    $record->revisiProgramKerja()->create([
                        'id_user' => auth()->id(),
                        'bagian_yang_perlu_direvisi' => $revisi['bagian_yang_perlu_direvisi'],
                        'keterangan_revisi' => $revisi['keterangan_revisi'],
                    ]);
                }

                // menyimpan revisi otomatis (issue picker)
                if (!empty($data['revisi_issue_picker'])) {
                    foreach ($data['revisi_issue_picker'] as $revisiAuto) {
                        $record->revisiProgramKerja()->create([
                            'id_user' => auth()->id(),
                            'bagian_yang_perlu_direvisi' => 'Tanggal pelaksanaan event',
                            'keterangan_revisi' => $revisiAuto['keterangan_revisi'],
                        ]);
                    }
                }


                // Update status proker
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
