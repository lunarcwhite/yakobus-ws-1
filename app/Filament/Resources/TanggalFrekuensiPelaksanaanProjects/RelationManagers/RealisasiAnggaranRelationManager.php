<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers;

use App\Models\RealisasiAnggaran;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Model;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Illuminate\Support\HtmlString;
use Illuminate\Database\Query\Builder;
use App\Utils\Budget\LpjBudgetHelper;

class RealisasiAnggaranRelationManager extends RelationManager
{
    protected static string $relationship = 'realisasiAnggaran';

    protected static ?string $title = 'Realisasi Anggaran';

    protected $listeners = [
        'lpjSubmitted' => 'refreshRelation',
    ];

    public function refreshRelation()
    {
        $this->getOwnerRecord()->refresh();
    }

    public function isReadOnly(): bool
    {
        if ($this->getOwnerRecord()->lpj_submitted_at !== null) {
            return true;
        }

        if (auth()->user()->employee->id == $this->ownerRecord->id_employee || auth()->user()->hasRole('SUPER_ADMIN')) {
            return false;
        }
        return true;
    }

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        return Tab::make('Realisasi Anggaran')
            ->icon('heroicon-o-banknotes');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Select::make('id_item_anggaran')
                    ->relationship('itemAnggaran', 'nama_item_anggaran')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set) {
                        $item = \App\Models\ItemAnggaran::find($state);
                        if ($item) {
                            $set('harga_satuan', $item->budget_item_anggaran ?? 0);
                            $set('q1_kuantitas', 1);
                            $set('id_satuan_kuantitas', $item->kategoriItemAnggaran->id_satuan_kuantitas ?? null);
                            $set('q2_frekuensi', 1);
                            $set('id_satuan_frekuensi', $item->kategoriItemAnggaran->id_satuan_frekuensi ?? null);
                            $set('q3_volume', 1);
                            $set('id_satuan_volume', $item->kategoriItemAnggaran->id_satuan_volume ?? null);
                        }
                    }),
                Textarea::make('keterangan')
                    ->rows(3)
                    ->columnSpanFull(),
                TextInput::make('q1_kuantitas')
                    ->numeric()
                    ->default(1),
                Select::make('id_satuan_kuantitas')
                    ->relationship('satuanKuantitas', 'satuan_kuantitas')
                    ->searchable()
                    ->preload(),
                TextInput::make('q2_frekuensi')
                    ->numeric()
                    ->default(1),
                Select::make('id_satuan_frekuensi')
                    ->relationship('satuanFrekuensi', 'satuan_frekuensi')
                    ->searchable()
                    ->preload(),
                TextInput::make('q3_volume')
                    ->numeric()
                    ->default(1),
                Select::make('id_satuan_volume')
                    ->relationship('satuanVolume', 'satuan_volume')
                    ->searchable()
                    ->preload(),
                TextInput::make('harga_satuan')
                    ->moneyInput()
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('keterangan')
            ->columns([
                ColumnGroup::make('KETERANGAN')
                    ->columns([
                        // SelectColumn::make('id_item_anggaran')
                        //     ->label('Item Anggaran')
                        //     ->options(fn() => \App\Models\ItemAnggaran::pluck('nama_item_anggaran', 'id')->toArray())
                        //     ->searchable()
                        //     ->disabled(fn() => $this->isReadOnly()),
                        TextColumn::make('itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
                            ->label('Kategori')
                            ->placeholder('-'),
                        TextInputColumn::make('keterangan')
                            ->disabled(fn() => $this->isReadOnly())
                            ->afterStateUpdated(fn() => $this->updateLinimasa())
                            ->label('Keterangan'),
                    ]),
                ColumnGroup::make('KUANTITAS')
                    ->columns([
                        TextInputColumn::make('q1_kuantitas')
                            ->label('Q1')
                            ->disabled(fn() => $this->isReadOnly())
                            ->afterStateUpdated(fn() => $this->updateLinimasa())
                            ->rules(['numeric']),
                        SelectColumn::make('id_satuan_kuantitas')
                            ->label('SATUAN')
                            ->options(fn() => \App\Models\SatuanKuantitas::pluck('satuan_kuantitas', 'id')->toArray())
                            ->afterStateUpdated(fn() => $this->updateLinimasa())
                            ->disabled(fn() => $this->isReadOnly()),
                    ]),
                ColumnGroup::make('FREKUENSI')
                    ->columns([
                        TextInputColumn::make('q2_frekuensi')
                            ->label('Q2')
                            ->disabled(fn() => $this->isReadOnly())
                            ->afterStateUpdated(fn() => $this->updateLinimasa())
                            ->rules(['numeric']),
                        SelectColumn::make('id_satuan_frekuensi')
                            ->label('SATUAN')
                            ->options(fn() => \App\Models\SatuanFrekuensi::pluck('satuan_frekuensi', 'id')->toArray())
                            ->afterStateUpdated(fn() => $this->updateLinimasa())
                            ->disabled(fn() => $this->isReadOnly()),
                    ]),
                ColumnGroup::make('VOLUME')
                    ->columns([
                        TextInputColumn::make('q3_volume')
                            ->label('Q3')
                            ->disabled(fn() => $this->isReadOnly())
                            ->afterStateUpdated(fn() => $this->updateLinimasa())
                            ->rules(['numeric']),
                        SelectColumn::make('id_satuan_volume')
                            ->label('SATUAN')
                            ->options(fn() => \App\Models\SatuanVolume::pluck('satuan_volume', 'id')->toArray())
                            ->afterStateUpdated(fn() => $this->updateLinimasa())
                            ->disabled(fn() => $this->isReadOnly()),
                    ]),
                TextInputColumn::make('harga_satuan')
                    ->label('H_SATUAN')
                    ->disabled(fn() => $this->isReadOnly())
                    ->afterStateUpdated(fn() => $this->updateLinimasa())
                    ->moneyInput(),
                TextColumn::make('total')
                    ->label('JUMLAH')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->summarize(
                        Summarizer::make()
                            ->html()
                            ->using(function (Builder $query) {
                                // 1. Hitung total realisasi dari query
                                $totalRealisasi = (float) $query->sum('total');

                                // 2. Hitung sisa anggaran yang tersedia menggunakan helper
                                $owner = $this->getOwnerRecord();
                                $totalAnggaran = LpjBudgetHelper::calculateAnggaranTersedia($owner);

                                // 3. Hitung surplus/defisit
                                $diff = $totalAnggaran - $totalRealisasi;

                                // Format
                                $formatAnggaran = 'Rp ' . number_format($totalAnggaran, 0, ',', '.');
                                $formatRealisasi = 'Rp ' . number_format($totalRealisasi, 0, ',', '.');
                                $formatDiff = 'Rp ' . number_format($diff, 0, ',', '.');

                                $diffColor = $diff >= 0 ? '#16a34a' : '#dc2626';

                                return new HtmlString("
                                    <div style='display: grid; grid-template-columns: auto 1fr; gap: 8px; text-align: left; font-size: 0.875rem; line-height: 1.5; padding: 4px 0;'>
                                        <div style='font-weight: 600; min-width: 150px;'>ANGGARAN</div>
                                        <div style='text-align: right;'>{$formatAnggaran}</div>
                                        
                                        <div style='font-weight: 600; min-width: 150px; border-top: 1px solid #e5e7eb; padding-top: 4px;'>REALISASI</div>
                                        <div style='text-align: right; border-top: 1px solid #e5e7eb; padding-top: 4px;'>{$formatRealisasi}</div>
                                        
                                        <div style='font-weight: 600; min-width: 150px; border-top: 1px solid #e5e7eb; padding-top: 4px;'>SURPLUS / DEFISIT</div>
                                        <div style='text-align: right; font-weight: 700; color: {$diffColor}; border-top: 1px solid #e5e7eb; padding-top: 4px;'>{$formatDiff}</div>
                                    </div>
                                ");
                            })
                    ),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->visible(fn() => !$this->isReadOnly())
                    ->after(fn() => $this->updateLinimasa()),
                Action::make('cetak_lpj')
                    ->label('Cetak Laporan Kegiatan')
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->url(fn() => route('cetak.lpj', $this->getOwnerRecord()->id))
                    ->openUrlInNewTab()
                    ->disabled(fn() => $this->getOwnerRecord()->lpj_submitted_at === null)
                    ->tooltip(fn() => $this->getOwnerRecord()->lpj_submitted_at === null
                        ? 'Silakan lakukan submit LPJ Event terlebih dahulu untuk mengaktifkan tombol cetak.'
                        : 'Cetak Laporan Pertanggungjawaban (LPJ) Event'),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn() => !$this->isReadOnly())
                    ->after(fn() => $this->updateLinimasa()),
                DeleteAction::make()
                    ->visible(fn() => !$this->isReadOnly())
                    ->after(fn() => $this->updateLinimasa()),
            ]);
    }

    protected function updateLinimasa(): void
    {
        $record = $this->getOwnerRecord();
        $employeeId = $record->id_employee ?? auth()->user()?->employee?->id;

        $tanggalMulai = $record->tanggal_mulai;
        $tanggalSelesai = $record->tanggal_selesai;
        $minTanggal = $tanggalSelesai ? \Illuminate\Support\Carbon::parse($tanggalSelesai)->addDay() : null;
        $maxTanggal = $tanggalSelesai ? \Illuminate\Support\Carbon::parse($tanggalSelesai)->addWeeks(2) : null;

        // Cek apakah ada data realisasi anggaran yang diinput
        $hasData = $record->realisasiAnggaran()->exists();

        \App\Models\LinimasaEventFrekuensi::updateOrCreate(
            [
                'id_tgl_frekuensi' => $record->id,
                'kegiatan' => 'Submit LPJ Event',
                'input_phase' => 'Reporting and Evaluation',
            ],
            [
                'id_employee' => $employeeId,
                'rencana_mulai' => $minTanggal,
                'rencana_selesai' => $maxTanggal,
                'output' => 'LPJ Event terupdate',
                'status' => $hasData ? 1 : 0,
                'aktual_selesai' => $hasData ? now() : null,
                'slug' => "{$record->id}/lpj",
            ]
        );

        $this->dispatch('linimasaUpdated');
    }
}
