<?php

namespace App\Filament\Components\Section;

use App\Enums\StatusRevisi;
use App\Models\ProgramKerja;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;

class LayoutWithRevisionSection
{
    public static function make(string $title, string $revisionKey, array $schema): Group
    {
        return Group::make()->schema([
            // 1. REVISION ALERT
            Section::make()
                ->collapsible()
                ->collapsed(true)
                ->heading('Catatan revisi')

                ->extraAttributes([
                    'style' => 'background-color: #DBDBDB; border: 1px solid #808080; border-left: 6px solid #808080; margin-bottom: -1rem; position: relative; z-index: 10;',
                ])
                ->schema([
                    Action::make('viewHistory_' . str($revisionKey)->slug()) // wajib unik per tab
                        ->label('Lihat riwayat perubahan ' . $title)
                        ->icon('heroicon-m-clock')
                        ->color('info')
                        ->size('sm')
                        ->modalSubmitAction(false)
                        ->modalContent(function ($record) use ($revisionKey) {
                            $programKerja = $record instanceof ProgramKerja
                                ? $record
                                : ($record->programKerja ?? ProgramKerja::find($record->id_program_kerja));

                            if (! $programKerja) {
                                return 'Data tidak ditemukan.';
                            }

                            $activitiesQuery = method_exists($programKerja, 'activities')
                                ? $programKerja->activities()
                                : \Spatie\Activitylog\Models\Activity::forSubject($programKerja);

                            $activities = $activitiesQuery
                                ->whereIn('event', ['updated', 'deleted', 'created'])
                                ->latest()
                                ->get()
                                ->filter(function ($activity) use ($revisionKey) {
                                    $section = $activity->properties['section'] ?? null;
                                    return $section === null || $section == $revisionKey;
                                });

                            return view('filament.components.history-table', [
                                'activities' => $activities,
                            ]);
                        }),
                    RepeatableEntry::make('revisi_notes_' . str($revisionKey)->slug())
                        ->state(
                            fn($record) => $record->revisiProgramKerja
                                ->where('bagian_yang_perlu_direvisi', $revisionKey)
                                ->whereIn('status_revisi', [
                                    StatusRevisi::Aktif,
                                    StatusRevisi::CatatanExecutiveDirector,
                                ])
                        )
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('keterangan_revisi')
                                ->label(fn($record) => '⚠️ Catatan dari ' . strtoupper($record->user->name ?? 'Unit/Division Head'))
                                ->color('danger')
                                ->weight('bold')
                                ->columnSpan(1)
                                ->suffixAction(function ($record) {
                                    return Action::make('balas_revisi_single_' . $record->id)
                                        ->label('Balas Catatan')
                                        ->icon('heroicon-m-chat-bubble-left-right')
                                        ->color('primary')
                                        ->button()
                                        ->visible(fn() => auth()->user()->hasRole(['PIC', 'UNIT', 'KEPALA_UNIT', 'PLH']))
                                        ->modalHeading('Balas Catatan Revisi')
                                        ->modalDescription('⚠️ Catatan dari ' . $record->user->name . ': ' . $record->keterangan_revisi)
                                        ->modalWidth('3xl')
                                        ->modalSubmitActionLabel('Simpan Balasan')
                                        ->fillForm(function () use ($record): array {
                                            return [
                                                'balasanRevisi' => $record->balasanRevisiProgramKerja->map(fn($balasan) => [
                                                    'balasan_id' => $balasan->id,
                                                    'created_by' => $balasan->user->name ?? '--',
                                                    'id_user' => $balasan->created_by,
                                                    'catatan' => $balasan->catatan,
                                                    'created_at' => $balasan->created_at->format('d M Y H:i'),
                                                ])->toArray(),
                                            ];
                                        })
                                        ->schema([
                                            \Filament\Forms\Components\Repeater::make('balasanRevisi')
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
                                                    \Filament\Forms\Components\Hidden::make('balasan_id'),
                                                    \Filament\Forms\Components\Hidden::make('created_by')
                                                        ->default(fn() => auth()->user()->id),
                                                    \Filament\Forms\Components\Hidden::make('id_user')
                                                        ->default(fn() => auth()->user()->id),
                                                    \Filament\Forms\Components\Textarea::make('catatan')
                                                        ->label('Isi Balasan')
                                                        ->rows(2)
                                                        ->required()
                                                        ->disabled(function (\Filament\Schemas\Components\Utilities\Get $get) {
                                                            $balasanId = $get('balasan_id');
                                                            $idUser = $get('id_user');
                                                            if (!empty($balasanId)) {
                                                                return (int)$idUser !== (int)auth()->id();
                                                            }
                                                            return false;
                                                        }),
                                                ])
                                                ->deleteAction(
                                                     fn ($action) => $action->visible(
                                                         function (array $arguments, \Filament\Forms\Components\Repeater $component) {
                                                             $itemKey = $arguments['item'] ?? null;
                                                             if ($itemKey === null) {
                                                                 return true;
                                                             }
                                                             $itemState = $component->getRawState()[$itemKey] ?? [];
                                                             $balasanId = $itemState['balasan_id'] ?? null;
                                                             $idUser = $itemState['id_user'] ?? null;
                                                             if (empty($balasanId)) {
                                                                 return true;
                                                             }
                                                             return (int)$idUser === (int)auth()->id();
                                                         }
                                                     )
                                                 )
                                                ->columnSpanFull(),
                                        ])
                                        ->action(function (array $data) use ($record): void {
                                            \Illuminate\Support\Facades\Log::info('RevisiActionData', [
                                                'record_id' => $record?->id,
                                                'record_class' => $record ? get_class($record) : null,
                                                'data' => $data,
                                            ]);

                                            $userId = auth()->id();
                                            $submittedIds = [];
                                            $balasanBaru = [];

                                            foreach ($data['balasanRevisi'] ?? [] as $balasanData) {
                                                if (empty($balasanData['balasan_id'])) {
                                                    $balasanBaru[] = [
                                                        'catatan' => $balasanData['catatan'],
                                                        'created_by' => $userId,
                                                        'status' => 1,
                                                    ];
                                                } else {
                                                    $submittedIds[] = $balasanData['balasan_id'];
                                                    $existing = \App\Models\BalasanRevisiProgramKerja::find($balasanData['balasan_id']);
                                                    if ($existing && $existing->created_by == $userId) {
                                                        $existing->update([
                                                            'catatan' => $balasanData['catatan'],
                                                        ]);
                                                    }
                                                }
                                            }

                                            $record->balasanRevisiProgramKerja()
                                                ->where('created_by', $userId)
                                                ->whereNotIn('id', $submittedIds)
                                                ->delete();

                                            if (!empty($balasanBaru)) {
                                                $record->balasanRevisiProgramKerja()->createMany($balasanBaru);
                                            }

                                            \Filament\Notifications\Notification::make()
                                                ->title('Balasan revisi berhasil disimpan')
                                                ->success()
                                                ->send();
                                        });
                                }),
                        ]),
                ]),

            // 2. MAIN CONTENT SECTION
            Section::make($title)
                ->collapsible()
                ->schema($schema)
                ->extraAttributes(fn($record) => [
                    'style' => self::hasRevision($record, $revisionKey)
                        ? 'border-top: none; border-top-left-radius: 0; border-top-right-radius: 0;'
                        : '',
                ]),
        ]);
    }

    public static function hasRevision($record, string $sectionName): bool
    {
        return $record->revisiProgramKerja
            ->where('bagian_yang_perlu_direvisi', $sectionName)
            ->whereIn('status_revisi', [
                StatusRevisi::Aktif,
                StatusRevisi::CatatanExecutiveDirector,
            ])
            ->isNotEmpty();
    }

    public static function formatLog($state): ?string
    {
        if (! $state) {
            return null;
        }

        return collect($state)
            ->forget(['updated_at', 'id', 'id_program_kerja'])
            ->map(fn($v, $k) => str($k)->replace('_', ' ')->title() . ': ' . (is_array($v) ? json_encode($v) : $v))
            ->implode("\n");
    }
}
