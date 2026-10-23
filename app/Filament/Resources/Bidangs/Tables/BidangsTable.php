<?php

namespace App\Filament\Resources\Bidangs\Tables;

use App\Models\Organization;
use App\Models\TahunPelajaran;
use App\Utils\Formater\FormatBidangCodeUtils;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BidangsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'unit',
                'tahunPelajaran',
            ]))
            ->columns([

                TextColumn::make('kode_bidang')->label('Kode')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('unit.nama_organization')->label('Unit')
                    ->searchable()
                    ->numeric()
                    ->sortable(),
                TextColumn::make('nama_bidang')->label('Nama')
                    ->searchable(),
                TextColumn::make('tahunPelajaran.tahun_pelajaran')->label('Tahun Pelajaran')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['kode_bidang', 'unit.nama_organization', 'nama_bidang'],
            ))
            ->filters([
                SelectFilter::make('tahun_pelajaran_id')
                    ->label('Tahun Pelajaran')
                    ->options(
                        fn () => TahunPelajaran::withoutGlobalScopes()
                            ->orderBy('id', 'desc')
                            ->pluck('tahun_pelajaran', 'id')
                    )
                    ->searchable()
                    ->query(function ($query, array $data) {
                        if (!empty($data['value'])) {
                            $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                                  ->where('bidang.tahun_pelajaran_id', $data['value']);
                        }
                    }),

                SelectFilter::make('id_unit')
                    ->label('Unit')
                    ->options(
                        fn () => Organization::query()
                            ->orderBy('nama_organization')
                            ->pluck('nama_organization', 'id')
                    )
                    ->searchable(),
            ])

            ->recordActions([
                EditAction::make(),
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->after(
                        fn () => FormatBidangCodeUtils::fixAllCodes()
                    ),
                ]),
            ]);
    }
}
