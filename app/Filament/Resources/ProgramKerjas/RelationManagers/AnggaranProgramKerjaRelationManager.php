<?php

namespace App\Filament\Resources\ProgramKerjas\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Filament\Tables\Grouping\Group;
use Illuminate\Database\Eloquent\Model;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Budget\CustomizedRateBadgeHelper;

class AnggaranProgramKerjaRelationManager extends RelationManager
{
    protected static string $relationship = 'anggaranProgramKerja';

    protected static ?string $pluralModelLabel = 'Planned Budget';

    protected static ?string $pluralLabel = 'Planned Budget';

    protected static ?string $title = 'Planned Budget';

    protected static ?string $label = 'Planned Budget';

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
            ->recordTitleAttribute('itemAnggaran.nama_item_anggaran')
            ->modifyQueryUsing(fn($query) => $query->with([
                'itemAnggaran',
                'sumberDana',
                'satuanKuantitas',
                'satuanFrekuensi',
                'satuanVolume',
                'tanggalPelaksanaanKegiatan',
                'updateAnggaranProgramKerja'
            ]))
            ->columns([
                TextColumn::make('itemAnggaran.nama_item_anggaran')
                    ->label('Item Budget')
                    ->searchable()
                    ->sortable()
                    ->description(fn(Model $record): string => $record->keterangan ?? ''),

                TextColumn::make('q1_kuantitas')
                    ->label('Kuantitas (Q1)')
                    ->formatStateUsing(fn(Model $record) => "{$record->q1_kuantitas} {$record->satuanKuantitas?->satuan_kuantitas}")
                    ->description(function ($record) {
                        $original = $record->updateAnggaranProgramKerja;
                        if ($original !== null && $record->q1_kuantitas != $original->q1_kuantitas) {
                            return "Desain: {$original->q1_kuantitas} {$original->satuanKuantitas?->satuan_kuantitas}";
                        }
                        return null;
                    })
                    ->color(fn($record) => ($record->updateAnggaranProgramKerja !== null && $record->q1_kuantitas != $record->updateAnggaranProgramKerja->q1_kuantitas) ? 'warning' : null),

                TextColumn::make('q2_frekuensi')
                    ->label('Frekuensi (Q2)')
                    ->formatStateUsing(fn(Model $record) => "{$record->q2_frekuensi} {$record->satuanFrekuensi?->satuan_frekuensi}")
                    ->description(function ($record) {
                        $original = $record->updateAnggaranProgramKerja;
                        if ($original !== null && $record->q2_frekuensi != $original->q2_frekuensi) {
                            return "Desain: {$original->q2_frekuensi} {$original->satuanFrekuensi?->satuan_frekuensi}";
                        }
                        return null;
                    })
                    ->color(fn($record) => ($record->updateAnggaranProgramKerja !== null && $record->q2_frekuensi != $record->updateAnggaranProgramKerja->q2_frekuensi) ? 'warning' : null),

                TextColumn::make('q3_volume')
                    ->label('Volume (Q3)')
                    ->formatStateUsing(fn(Model $record) => "{$record->q3_volume} {$record->satuanVolume?->satuan_volume}")
                    ->description(function ($record) {
                        $original = $record->updateAnggaranProgramKerja;
                        if ($original !== null && $record->q3_volume != $original->q3_volume) {
                            return "Desain: {$original->q3_volume} {$original->satuanVolume?->satuan_volume}";
                        }
                        return null;
                    })
                    ->color(fn($record) => ($record->updateAnggaranProgramKerja !== null && $record->q3_volume != $record->updateAnggaranProgramKerja->q3_volume) ? 'warning' : null),

                TextColumn::make('harga_satuan')
                    ->label('Harga Satuan')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->description(function ($record) {
                        $originalBudget = $record->updateAnggaranProgramKerja?->harga_satuan;
                        if ($originalBudget !== null && $record->harga_satuan != $originalBudget) {
                            return "Desain: " . FormatAngkaJadiMataUang::rupiah($originalBudget);
                        }
                        return CustomizedRateBadgeHelper::make($record->id_item_anggaran, (float) $record->harga_satuan);
                    })
                    ->html()
                    ->color(fn($record) => ($record->updateAnggaranProgramKerja?->harga_satuan != $record->harga_satuan) ? 'warning' : null),

                TextColumn::make('sumberDana.sumber_dana')
                    ->label('Sumber Dana')
                    ->badge()
                    ->description(function ($record) {
                        $original = $record->updateAnggaranProgramKerja;
                        if ($original !== null && $record->id_sumber_dana != $original->id_sumber_dana) {
                            return "Desain: " . $original->sumberDana?->sumber_dana;
                        }
                        return null;
                    })
                    ->color(function ($record) {
                        if ($record->updateAnggaranProgramKerja !== null && $record->id_sumber_dana != $record->updateAnggaranProgramKerja->id_sumber_dana) {
                            return 'warning';
                        }
                        return 'primary';
                    }),

                TextColumn::make('total_budget_line')
                    ->label('Total Budget')
                    ->money('IDR', locale: 'id')
                    ->badge(function ($record) {
                        $originalBudget = $record->updateAnggaranProgramKerja?->total_budget_line;
                        if ($originalBudget > 0) {
                            $persentase = (($record->total_budget_line - $originalBudget) / $originalBudget) * 100;
                            return $persentase != 0;
                        }
                        return false;
                    })
                    ->alignRight()
                    ->description(function ($record) {
                        $originalBudget = $record->updateAnggaranProgramKerja?->total_budget_line;
                        $currentBudget = $record->total_budget_line;

                        if ($record->updateAnggaranProgramKerja) {
                            if ($originalBudget !== null && $currentBudget != $originalBudget) {
                                $persentase = 0;
                                if ($originalBudget > 0) {
                                    $persentase = (($currentBudget - $originalBudget) / $originalBudget) * 100;
                                }
                                $simbol = $persentase > 0 ? "+" : "";
                                $teksPersentase = $simbol . round($persentase, 1) . "%";
                                $formatAsli = FormatAngkaJadiMataUang::rupiah($originalBudget);
                                return "Desain: {$formatAsli} ({$teksPersentase})";
                            }
                            return null;
                        } else {
                            return "Budget line baru";
                        }
                    })
                    ->color(function ($record) {
                        $originalBudget = $record->updateAnggaranProgramKerja?->total_budget_line;
                        $currentBudget = $record->total_budget_line;

                        if ($originalBudget > 0) {
                            $persentase = (($currentBudget - $originalBudget) / $originalBudget) * 100;
                            if ($persentase > 20) {
                                return 'danger';
                            } elseif ($currentBudget != $originalBudget) {
                                return 'warning';
                            }
                        }
                        return null;
                    })
                    ->summarize(Sum::make()->label('Total')->money('IDR', locale: 'id')),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'itemAnggaran.nama_item_anggaran',
                    'sumberDana.sumber_dana',
                ],
            ))
            ->defaultGroup('id_tanggal_pelaksanaan_kegiatan')
            ->groups([
                Group::make('id_tanggal_pelaksanaan_kegiatan')
                    ->label('Kegiatan')
                    ->collapsible()
                    ->getTitleFromRecordUsing(fn($record) => $record->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? '-'),
            ]);
    }
}
