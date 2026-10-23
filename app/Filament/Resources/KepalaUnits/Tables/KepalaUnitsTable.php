<?php

namespace App\Filament\Resources\KepalaUnits\Tables;

use App\Utils\Database\QueryUtils;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use App\Filament\Filters\OrganizationSelectFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class KepalaUnitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn($query) => QueryUtils::applyAccessControl($query)->with(['organization', 'employee']))
            ->columns([
                TextColumn::make('organization.nama_organization')->label('Unit')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('employee.nama')->label('Nama Pegawai')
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
                textColumns: ['organization.nama_organization', 'employee.nama'],
            ))
            ->filters([
                OrganizationSelectFilter::make('organization_id'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                //     DeleteBulkAction::make(),
                // ]),
            ]);
    }
}
