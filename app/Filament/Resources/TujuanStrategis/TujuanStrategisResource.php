<?php

namespace App\Filament\Resources\TujuanStrategis;

use App\Filament\Resources\TujuanStrategis\Pages\ManageTujuanStrategis;
use App\Models\TujuanStrategis;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TujuanStrategisResource extends Resource
{
    protected static ?string $model = TujuanStrategis::class;

    protected static string|UnitEnum|null $navigationGroup = 'Lainnya';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Flag;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('tujuan_strategis')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tujuan_strategis')
                    ->searchable(),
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
                textColumns: ['tujuan_strategis'],
            ))
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTujuanStrategis::route('/'),
        ];
    }
}
