<?php

namespace App\Filament\Resources\RekapHonorPerOrangs\Tables;

use App\Enums\Bulan;
use App\Models\Organization;
use App\Utils\Formater\BulanFormatter;
use App\Utils\Database\QueryUtils;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RekapHonorPerOrangsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn($query) => QueryUtils::applyAccessControl(
                    $query
                        ->withCount('pengajuanHonor as total_pengajuan')
                        ->with(['employee', 'organization', 'pengajuanHonor'])
                )
            )
            ->groups([
                Group::make('bulan')
                    ->label('Bulan')
                    ->getTitleFromRecordUsing(fn($record) => BulanFormatter::format($record->bulan))
                    ->collapsible(),
                Group::make('nama')
                    ->label('Nama')
                    ->collapsible(),
                Group::make('organization.nama_organization')
                    ->label('Unit')
                    ->collapsible(),
            ])
            ->defaultGroup('bulan')
            ->defaultSort('nama', 'asc')
            ->columns([
                TextColumn::make('bulan')
                    ->label('Bulan')
                    ->formatStateUsing(fn($state) => BulanFormatter::format($state))
                    ->sortable(),

                TextColumn::make('nama')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('unit_list')
                    ->label('Unit')
                    ->getStateUsing(fn($record) => $record->unit_list)
                    ->placeholder('-')
                    ->sortable(query: function ($query, $direction) {
                        return $query->orderBy('id_organization', $direction);
                    }),

                TextColumn::make('in_out')
                    ->label('IN / OUT')
                    ->badge()
                    ->color(fn($state) => match ($state) {
                        'IN' => 'success',
                        'OUT' => 'info',
                        default => 'warning',
                    })
                    ->alignCenter(),

                TextColumn::make('total_pengajuan')
                    ->wrapHeader()
                    ->label('Jumlah Pengajuan')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('total_honor')
                    ->label('Total Honor')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->sortable(),

                TextInputColumn::make('dibayarkan')
                    ->label('Dibayarkan')
                    ->moneyInput()
                    ->alignEnd()
                    ->afterStateUpdated(function ($record, $state) {
                        if (blank($state)) {
                            $record->tanggal_dibayarkan = null;
                        } elseif (!blank($state) && $record->tanggal_dibayarkan == null) {
                            $record->tanggal_dibayarkan = now();
                        }
                        $record->save();
                    })
                    ->sortable(),

                TextColumn::make('status_pembayaran')
                    ->label('Status')
                    ->badge()
                    ->state(function ($record) {
                        $dibayarkan = (float) $record->dibayarkan;
                        $total = (float) $record->total_honor;

                        if ($dibayarkan <= 0) {
                            return 'Belum Dibayar';
                        }
                        if ($dibayarkan < $total) {
                            return 'Dibayar Sebagian';
                        }
                        if ($dibayarkan > $total) {
                            return 'Kelebihan Bayar';
                        }
                        return 'Lunas';
                    })
                    ->color(fn($state) => match ($state) {
                        'Belum Dibayar' => 'danger',
                        'Dibayar Sebagian' => 'warning',
                        'Kelebihan Bayar' => 'danger',
                        'Lunas' => 'success',
                        default => 'secondary',
                    })
                    ->sortable(query: function ($query, $direction) {
                        return $query->orderByRaw('dibayarkan >= total_honor ' . $direction);
                    }),

                TextInputColumn::make('tanggal_dibayarkan')
                    ->label('Tanggal Dibayarkan')
                    ->type('date')
                    ->alignCenter()
                    ->sortable(),

                TextInputColumn::make('catatan')
                    ->label('Catatan')
                    ->extraInputAttributes([
                        'style' => 'min-width:350px',
                    ])
            ])
            ->filters([
                SelectFilter::make('nama')
                    ->label('Nama')
                    ->options(
                        fn() =>
                        \App\Models\RekapHonorPerOrang::query()
                            ->distinct()
                            ->orderBy('nama')
                            ->pluck('nama', 'nama')
                            ->toArray()
                    )
                    ->searchable(),
                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options(Bulan::getOptions()),
                SelectFilter::make('id_organization')
                    ->label('Unit')
                    ->options(fn() => Organization::yangPerluDitampilkan()->pluck('nama_organization', 'id')->toArray())
                    ->query(function (Builder $query, array $data) {
                        if (empty($data['value'])) {
                            return $query;
                        }
                        $orgId = (int) $data['value'];
                        $org = Organization::find($orgId);
                        $unitName = $org?->nama_organization;

                        return $query->where(function ($q) use ($orgId, $unitName) {
                            $q->where('id_organization', $orgId)
                                ->orWhereHas('pengajuanHonor', function ($sub) use ($orgId, $unitName) {
                                    $sub->where('id_organization', $orgId);
                                    if ($unitName) {
                                        $sub->orWhere('unit', $unitName);
                                    }
                                });
                        });
                    }),
                SelectFilter::make('in_out')
                    ->label('IN / OUT')
                    ->options([
                        'IN' => 'IN (Internal)',
                        'OUT' => 'OUT (Eksternal)',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (empty($data['value'])) {
                            return $query;
                        }
                        if ($data['value'] === 'IN') {
                            return $query->where(function ($q) {
                                $q->whereNotNull('id_employee')
                                    ->orWhereHas('pengajuanHonor', fn($sub) => $sub->where('transport', false));
                            });
                        }
                        if ($data['value'] === 'OUT') {
                            return $query->where(function ($q) {
                                $q->whereNull('id_employee')
                                    ->where(function ($subQ) {
                                        $subQ->whereNotNull('pelatih_id')
                                            ->orWhereHas('pengajuanHonor', fn($sub) => $sub->where('transport', true));
                                    });
                            });
                        }
                        return $query;
                    }),
                SelectFilter::make('status_pembayaran')
                    ->label('Status Pembayaran')
                    ->options([
                        'belum_dibayar' => 'Belum Dibayar',
                        'dibayar_sebagian' => 'Dibayar Sebagian',
                        'lunas' => 'Lunas',
                        'kelebihan_bayar' => 'Kelebihan Bayar',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (empty($data['value'])) {
                            return $query;
                        }

                        return match ($data['value']) {
                            'belum_dibayar' => $query->where(function ($q) {
                                $q->whereNull('dibayarkan')->orWhere('dibayarkan', '<=', 0);
                            }),
                            'dibayar_sebagian' => $query->whereColumn('dibayarkan', '<', 'total_honor')
                                ->where('dibayarkan', '>', 0),
                            'lunas' => $query->whereColumn('dibayarkan', '=', 'total_honor')
                                ->where('dibayarkan', '>', 0),
                            'kelebihan_bayar' => $query->whereColumn('dibayarkan', '>', 'total_honor'),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
