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
use Filament\Forms\Components\Hidden;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Schemas\Components\Section;
use Filament\Actions\Action;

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

            Section::make('Balasan Catatan Revisi')
                ->description('Catatan revisi Anda yang sudah dibalas oleh Unit')
                ->schema([
                    RepeatableEntry::make('repliedRevisions')
                        ->label('Catatan Revisi & Balasan')
                        ->state(
                            fn() => $record->revisiProgramKerja()
                                ->whereHas('balasanRevisiProgramKerja')
                                ->get()
                        )
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('bagian_yang_perlu_direvisi')
                                ->label('Bagian yang Perlu Direvisi')
                                ->weight('bold'),
                            TextEntry::make('keterangan_revisi')
                                ->label('Keterangan Catatan'),
                            TextEntry::make('balasan_terakhir')
                                ->label('Riwayat Balasan (Unit & Executive)')
                                ->html()
                                ->state(function ($record) {
                                    $balasanList = $record->balasanRevisiProgramKerja;
                                    if ($balasanList->isEmpty()) {
                                        return '-';
                                    }
                                    return $balasanList->map(function ($b) {
                                        $senderName = $b->user->name ?? 'User';
                                        $roleLabel = $b->user->hasRole('PLH') ? 'PLH' : ($b->user->hasRole('KEPALA_UNIT') ? 'Kepala Unit' : 'Unit/PIC');
                                        $time = $b->created_at->format('d M Y H:i');
                                        return "<div style='margin-bottom: 8px; padding: 8px; background: #f3f4f6; border-radius: 6px;'>
                                            <span style='font-weight: 600; color: #1e3a8a;'>{$senderName} ({$roleLabel})</span> 
                                            <span style='font-size: 11px; color: #6b7280; float: right;'>{$time}</span>
                                            <p style='margin: 4px 0 0 0; color: #374151;'>{$b->catatan}</p>
                                        </div>";
                                    })->join('');
                                })
                                ->suffixAction(function ($record) {
                                    return Action::make('balas_revisi_executive_' . $record->id)
                                        ->label('Balas Catatan')
                                        ->icon('heroicon-m-chat-bubble-left-right')
                                        ->color('success')
                                        ->button()
                                        ->visible(fn() => auth()->user()->hasRole(['PLH', 'KEPALA_UNIT', 'PIC', 'UNIT']))
                                        ->modalHeading('Balas Catatan Revisi')
                                        ->modalDescription('⚠️ Catatan revisi bagian: ' . $record->bagian_yang_perlu_direvisi . "\n" . 'Keterangan: ' . $record->keterangan_revisi)
                                        ->modalWidth('3xl')
                                        ->modalSubmitActionLabel('Simpan Balasan')
                                        ->fillForm(function () use ($record): array {
                                            return [
                                                'balasanRevisi' => $record->balasanRevisiProgramKerja->map(fn($balasan) => [
                                                    'id' => $balasan->id,
                                                    'created_by' => $balasan->user->name ?? '--',
                                                    'catatan' => $balasan->catatan,
                                                    'created_at' => $balasan->created_at->format('d M Y H:i'),
                                                ])->toArray(),
                                            ];
                                        })
                                        ->schema([
                                            Repeater::make('balasanRevisi')
                                                ->label('Riwayat Balasan')
                                                ->reorderable(false)
                                                ->collapsible()
                                                ->addActionLabel('Tambah Balasan')
                                                ->live(true)
                                                ->itemLabel(function (array $state): string {
                                                    $catatan = 'Balasan';
                                                    if (! empty($state['catatan'])) {
                                                        $catatan = $state['catatan'];
                                                    }
                                                    if (! empty($state['created_by'])) {
                                                        $catatan .= ' (Oleh: ' . $state['created_by'] . ')';
                                                    }
                                                    return $catatan;
                                                })
                                                ->schema([
                                                    Hidden::make('created_by')
                                                        ->default(function () {
                                                            return auth()->user()->id;
                                                        }),
                                                    Textarea::make('catatan')
                                                        ->label('Isi Balasan')
                                                        ->rows(2)
                                                        ->required(),
                                                ])
                                                ->columnSpanFull(),
                                        ])
                                        ->action(function (array $data) use ($record): void {
                                            $userId = auth()->id();
                                            $balasanBaru = [];

                                            foreach ($data['balasanRevisi'] ?? [] as $balasanData) {
                                                if (empty($balasanData['id'])) {
                                                    $balasanBaru[] = [
                                                        'catatan' => $balasanData['catatan'],
                                                        'created_by' => $userId,
                                                        'status' => 1, // Unread/Active
                                                    ];
                                                }
                                            }

                                            if (!empty($balasanBaru)) {
                                                $record->balasanRevisiProgramKerja()->createMany($balasanBaru);
                                            }

                                            \Filament\Notifications\Notification::make()
                                                ->title('Balasan revisi berhasil disimpan')
                                                ->success()
                                                ->send();
                                        });
                                }),
                        ])
                ])
                ->visible(fn() => $record->revisiProgramKerja()->whereHas('balasanRevisiProgramKerja')->exists())
                ->extraAttributes([
                    'style' => 'background-color: #fffbeb; border: 1px solid #fef3c7; border-left: 6px solid #d97706; margin-bottom: 1rem; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);',
                ]),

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
