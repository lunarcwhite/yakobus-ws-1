<?php

namespace App\Filament\Resources\AnggaranProgramKerjas\Schemas;

use App\Models\ProgramKerja;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;

class AnggaranProgramKerjaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Project')
                    ->schema([
                        TextEntry::make('id_program_kerja')
                            ->label('Nama project')
                            ->placeholder('-')
                            ->hidden(),
                        TextEntry::make('nama_project')
                            ->label('Nama project')
                            ->placeholder('-'),
                        TextEntry::make('anggaran_project')
                            ->money('IDR')
                            ->label('Total budget project')
                            ->default(0),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->collapsible(),
                Section::make('Budget summary')
                    ->schema([
                        TextEntry::make('id_program_kerja')
                            ->label('Nama project')
                            ->placeholder('-')
                            ->hidden(),
                        TextEntry::make('nama_project')
                            ->label('Nama project')
                            ->placeholder('-'),
                        TextEntry::make('anggaran_project')
                            ->money('IDR')
                            ->label('Total budget project')
                            ->default(0),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->collapsible(),
                self::layoutWithRevision('Budget project', 'Budget project', [
                    Section::make('Project budget detail')
                        ->schema([
                            RepeatableEntry::make('tanggalPelaksanaanKegiatan')
                                ->hiddenLabel()
                                ->contained(false)
                                ->schema([
                                    TextEntry::make('nama_kegiatan')
                                        ->hiddenLabel()
                                        ->weight('bold')
                                        ->color('primary'),
                                    RepeatableEntry::make('budgetCategories')
                                        ->hiddenLabel()
                                        ->schema([
                                            TextEntry::make(name: 'nama_kategori')
                                                ->hiddenLabel()
                                                ->weight('bold')
                                                ->color('info'),
                                            RepeatableEntry::make('items')
                                                ->hiddenLabel()
                                                ->contained(false)
                                                ->table([
                                                    TableColumn::make('Budget item'),
                                                    TableColumn::make('Rate'),
                                                    TableColumn::make('Keterangan'),
                                                    TableColumn::make('Qty'),
                                                    TableColumn::make('Freq'),
                                                    TableColumn::make('Vol'),
                                                    TableColumn::make('Total'),
                                                ])
                                                ->schema([
                                                    TextEntry::make('nama_item_anggaran')
                                                        ->label('Item Budget')
                                                        ->placeholder('-'),
                                                    TextEntry::make('harga_satuan')
                                                        ->label('Rate')
                                                        ->html()
                                                        ->placeholder('-'),
                                                    TextEntry::make('keterangan')
                                                        ->label('Keterangan')
                                                        ->placeholder('-'),

                                                    TextEntry::make('qty')->label('Q1')
                                                        ->numeric()
                                                        ->placeholder('-'),

                                                    TextEntry::make('freq')->label('Q2')
                                                        ->numeric()
                                                        ->placeholder('-'),

                                                    TextEntry::make('vol')->label('Q3')
                                                        ->numeric()
                                                        ->placeholder('-'),

                                                    TextEntry::make('total_budget_line')
                                                        ->label('Total')
                                                        ->money('IDR', locale: 'id')
                                                        ->placeholder('-')
                                                ]),
                                        ]),
                                ])
                                ->columnSpanFull()
                        ])
                        ->collapsible()
                        ->columnSpanFull()
                        ->collapsed(false),
                ])->columnSpanFull(),


                // Section::make('Informasi Sistem')
                //     ->schema([
                //         TextEntry::make('created_at')
                //             ->label('Dibuat Pada')
                //             ->dateTime('d M Y H:i')
                //             ->placeholder('-'),
                //         TextEntry::make('updated_at')
                //             ->label('Diperbarui Pada')
                //             ->dateTime('d M Y H:i')
                //             ->placeholder('-'),
                //     ])
                //     ->columns(2),

            ]);
    }

    protected static function layoutWithRevision(string $title, string $revisionKey, array $schema): Group
    {
        return Group::make()->schema([

            /* -------------------------------------------
         * 1. REVISION ALERT
         * -------------------------------------------*/
            Section::make()
                ->visible(fn(Get $get) => self::hasRevision($get, $revisionKey))
                ->extraAttributes([
                    'style' => 'background-color: #fef2f2; border: 1px solid #fee2e2; border-left: 6px solid #ef4444; margin-bottom: -1rem; position: relative; z-index: 10;',
                ])
                ->schema([

                    RepeatableEntry::make('revisi_notes_' . str($revisionKey)->slug())
                        ->state(function (Get $get) use ($revisionKey) {

                            $programKerja = ProgramKerja::find($get('id_program_kerja'));

                            return $programKerja?->revisiProgramKerja
                                ->where('bagian_yang_perlu_direvisi', $revisionKey)
                                ?? collect();
                        })
                        ->hiddenLabel()
                        ->schema([
                            Grid::make(2)->schema([

                                TextEntry::make('keterangan_revisi')
                                    ->label(function (Get $get) {

                                        $programKerja = ProgramKerja::find($get('id_program_kerja'));
                                        $user = $programKerja?->user?->name ?? 'Unit/Division Head';

                                        return '⚠️ Catatan dari ' . strtoupper($user);
                                    })
                                    ->color('danger')
                                    ->weight('bold')
                                    ->columnSpan(1),

                                /* VIEW HISTORY ACTION */
                                Action::make('viewHistory')
                                    ->label('Lihat riwayat perubahan ' . $title)
                                    ->icon('heroicon-m-clock')
                                    ->color('danger')
                                    ->size('sm')
                                    ->modalSubmitAction(false)
                                    ->modalContent(function ($record) use ($revisionKey) {

                                        $programKerja = $record instanceof ProgramKerja
                                            ? $record
                                            : ($record->programKerja ?? ProgramKerja::find($record->id_program_kerja));

                                        if (!$programKerja) {
                                            return "Data tidak ditemukan.";
                                        }

                                        // Filter logs berdasarkan revisionKey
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

                            ]),
                        ]),
                ]),

            /* -------------------------------------------
         * 2. MAIN CONTENT
         * -------------------------------------------*/
            Section::make($title)
                ->collapsible()
                ->schema($schema)
                ->extraAttributes(fn(Get $get) => [
                    'style' => self::hasRevision($get, $revisionKey)
                        ? 'border-top: none; border-top-left-radius: 0; border-top-right-radius: 0;'
                        : '',
                ]),
        ]);
    }


    protected static function hasRevision(Get $get, $sectionName): bool
    {
        $idProgramKerja = $get('id_program_kerja');
        $programKerja = ProgramKerja::find($idProgramKerja);
        return $programKerja->revisiProgramKerja->where('bagian_yang_perlu_direvisi', $sectionName)->isNotEmpty();
    }

    protected static function formatLog($state): ?string
    {
        if (! $state) {
            return null;
        }

        return collect($state)
            ->forget(['updated_at', 'id', 'id_program_kerja']) // Hide technical fields
            ->map(fn($v, $k) => str($k)->replace('_', ' ')->title() . ': ' . (is_array($v) ? json_encode($v) : $v))
            ->implode("\n");
    }
}
