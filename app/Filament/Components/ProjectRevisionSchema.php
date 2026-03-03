<?php

namespace App\Filament\Components;

use App\Filament\Helpers\CountJumlahItemAnggaranProjectTooltipHelper;
use App\Filament\Helpers\IssuePickerFormHelper;
use App\Filament\Helpers\TooltipProgramKerjaHelper;
use App\Models\ProgramKerja;
use App\Utils\FormatAngkaJadiMataUang;
use App\Utils\ProjectIssueListMapper;
use App\Utils\ScheduleConflict\DraftProgramKerjaScheduleConflict;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;

class ProjectRevisionSchema
{
    public static function make(ProgramKerja $record, $canAddManually = true): array
    {
        $state = $record->toScheduleConflictState();

        $raw = app(DraftProgramKerjaScheduleConflict::class)
            ->executeRaw(state: $state, excludeEventId: null, bufferMinutes: 0);

        // $raw sudah format v2: ['has_conflict' => bool, 'conflicts' => [...]]
        $issuesList = ProjectIssueListMapper::make($raw);


        return [
            TextEntry::make('nama_program_kerja')
                ->label('Nama project')
                ->formatStateUsing(function () use ($record) {
                    $format = $record->nama_program_kerja . TooltipProgramKerjaHelper::make($record);
                    return $format;
                })
                ->html(),

            TextEntry::make('anggaran_project')
                ->label('Budget project')
                ->getStateUsing(
                    function () use ($record) {
                        $format = FormatAngkaJadiMataUang::rupiah($record->anggaranProgramKerja->sum('total_budget_line'))
                            . CountJumlahItemAnggaranProjectTooltipHelper::make($record->id);
                        return $format;
                    }
                )
                ->default(0)
                ->html(),

            ...IssuePickerFormHelper::schema(
                issuesList: $issuesList,
                repeaterName: 'revisi_issue_picker',
                repeaterLabel: 'Catatan revisi otomatis',
                canAddManually: $canAddManually
            ),

            Repeater::make('revisi')
                ->label('Catatan revisi manual')
                ->schema([
                    Select::make('bagian_yang_perlu_direvisi')
                        ->label('Bagian yang perlu perbaikan')
                        ->options([
                            'Informasi project' => 'Informasi project',
                            'Outcome' => 'Outcome',
                            'Tanggal pelaksanaan event' => 'Tanggal pelaksanaan event',
                            // 'Sasaran peserta' => 'Sasaran peserta',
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
    }
}
