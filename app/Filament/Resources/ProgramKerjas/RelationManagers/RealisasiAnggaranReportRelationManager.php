<?php

namespace App\Filament\Resources\ProgramKerjas\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Filament\Tables\Grouping\Group;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class RealisasiAnggaranReportRelationManager extends RelationManager
{
    protected static string $relationship = 'realisasiAnggaran';

    protected static ?string $pluralModelLabel = 'Actual Budget';

    protected static ?string $pluralLabel = 'Actual Budget';

    protected static ?string $title = 'Actual Budget';

    protected static ?string $label = 'Actual Budget';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('keterangan')
            ->modifyQueryUsing(function($query) {
                // Remove the incorrect where clause compiled by HasMany relationship
                $query->getQuery()->wheres = collect($query->getQuery()->wheres)
                    ->reject(fn ($where) => ($where['column'] ?? '') === 'realisasi_anggarans.id_program_kerja')
                    ->values()
                    ->all();

                // Clear the bindings for the removed where clause
                $query->getQuery()->setBindings([], 'where');

                // Add the correct filter via TanggalFrekuensiPelaksanaanProject
                $query->whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan', function ($q) {
                    $q->where('id_program_kerja', $this->getOwnerRecord()->id);
                })->with([
                    'itemAnggaran',
                    'satuanKuantitas',
                    'satuanFrekuensi',
                    'satuanVolume',
                    'notaRealisasiAnggaran',
                    'tanggalFrekuensi.tanggalPelaksanaanKegiatan'
                ]);
            })
            ->columns([
                TextColumn::make('notaRealisasiAnggaran.nama_nota')
                    ->label('Nota')
                    ->placeholder('-')
                    ->description(fn(Model $record) => $record->notaRealisasiAnggaran?->attachment ? 'Ada Lampiran' : null)
                    ->url(fn($record) => $record->notaRealisasiAnggaran?->attachment ? \Illuminate\Support\Facades\Storage::disk('public')->url($record->notaRealisasiAnggaran->attachment) : null)
                    ->openUrlInNewTab(),

                TextColumn::make('itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
                    ->label('Kategori')
                    ->placeholder('-'),

                TextColumn::make('itemAnggaran.nama_item_anggaran')
                    ->label('Item Budget')
                    ->placeholder('-'),

                TextColumn::make('keterangan')
                    ->label('Keterangan')
                    ->placeholder('-'),

                TextColumn::make('q1_kuantitas')
                    ->label('Q1')
                    ->alignCenter(),

                TextColumn::make('satuanKuantitas.satuan_kuantitas')
                    ->label('SATUAN')
                    ->placeholder('-'),

                TextColumn::make('q2_frekuensi')
                    ->label('Q2')
                    ->alignCenter(),

                TextColumn::make('satuanFrekuensi.satuan_frekuensi')
                    ->label('SATUAN')
                    ->placeholder('-'),

                TextColumn::make('q3_volume')
                    ->label('Q3')
                    ->alignCenter(),

                TextColumn::make('satuanVolume.satuan_volume')
                    ->label('SATUAN')
                    ->placeholder('-'),

                TextColumn::make('harga_satuan')
                    ->label('Harga Satuan')
                    ->money('IDR', locale: 'id')
                    ->alignRight(),

                TextColumn::make('total')
                    ->label('Total Realisasi')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->summarize(
                        \Filament\Tables\Columns\Summarizers\Summarizer::make()
                            ->html()
                            ->using(function () {
                                $owner = $this->getOwnerRecord();

                                $totalRealisasi = (float) \App\Models\RealisasiAnggaran::whereHas('tanggalFrekuensi.tanggalPelaksanaanKegiatan', function ($q) use ($owner) {
                                    $q->where('id_program_kerja', $owner->id);
                                })->sum('total');

                                $totalAnggaran = 0.0;
                                foreach ($owner->tanggalFrekuensiPelaksanaanProject as $frekuensi) {
                                    $totalAnggaran += \App\Utils\Budget\LpjBudgetHelper::calculateTotalAnggaran($frekuensi);
                                }
                                $diff = $totalAnggaran - $totalRealisasi;

                                $formatAnggaran = 'Rp ' . number_format($totalAnggaran, 0, ',', '.');
                                $formatRealisasi = 'Rp ' . number_format($totalRealisasi, 0, ',', '.');
                                $formatDiff = 'Rp ' . number_format($diff, 0, ',', '.');

                                $diffColor = $diff >= 0 ? '#16a34a' : '#dc2626';

                                return new \Illuminate\Support\HtmlString("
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
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'notaRealisasiAnggaran.nama_nota',
                    'itemAnggaran.nama_item_anggaran',
                    'keterangan',
                ],
                optionalColumns: [
                    'itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran',
                ],
            ))
            ->defaultGroup('id_tgl_frekuensi')
            ->groups([
                Group::make('id_tgl_frekuensi')
                    ->label('Kegiatan')
                    ->collapsible()
                    ->getTitleFromRecordUsing(function ($record) {
                        $event = $record->tanggalFrekuensi?->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? '-';
                        $tglMulai = $record->tanggalFrekuensi?->tanggal_mulai ? Carbon::parse($record->tanggalFrekuensi->tanggal_mulai)->format('d M Y') : '';
                        $tglSelesai = $record->tanggalFrekuensi?->tanggal_selesai ? Carbon::parse($record->tanggalFrekuensi->tanggal_selesai)->format('d M Y') : '';
                        $jadwal = ($tglMulai && $tglSelesai) ? " ({$tglMulai} - {$tglSelesai})" : "";
                        return "{$event}{$jadwal}";
                    }),
            ]);
    }
}
