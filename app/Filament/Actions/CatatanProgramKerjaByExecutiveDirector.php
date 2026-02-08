<?php

namespace App\Filament\Actions;

use App\Enums\StatusRevisi;
use App\Filament\Helpers\DisplayBudgetProjectHelper;
use App\Filament\Helpers\IssuePickerFormHelper;
use App\Models\ProgramKerja;
use App\Utils\ProjectIssueListMapper;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;

class CatatanProgramKerjaByExecutiveDirector
{
    public static function make($user = null)
    {
        $user = $user ?? auth()->user();

        if (! $user->hasRole('PLH')) {
            return;
        }

        return Action::make('rejectProgram')
            ->label('Buat notes project')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Buat notes project')
            ->schema(function (ProgramKerja $record) {
                // ✅ konflik & issuesList dihitung dari record yang sedang diklik
                $conflicts = $record->getScheduleConflictAlert(
                    global: true,
                    asHtml: false
                );

                $issuesList = ProjectIssueListMapper::make($conflicts ?? []);

                return [
                    TextEntry::make('nama_program_kerja')
                        ->label('Nama project')
                        ->formatStateUsing(fn () => $record->nama_program_kerja),

                    TextEntry::make('anggaran_project')
                        ->label('Budget project')
                        ->getStateUsing(fn () => DisplayBudgetProjectHelper::make($record->id))
                        ->money('IDR', locale: 'id')
                        ->html(),

                    ...IssuePickerFormHelper::schema(
                        issuesList: $issuesList,
                        repeaterName: 'revisi_issue_picker',
                        repeaterLabel: 'Catatan revisi otomatis',
                        canAdd: false
                    ),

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
                ];
            })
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
