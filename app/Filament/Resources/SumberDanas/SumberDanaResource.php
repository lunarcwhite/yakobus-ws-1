<?php

namespace App\Filament\Resources\SumberDanas;

use App\Filament\Resources\SumberDanas\Pages\ManageSumberDanas;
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
use App\Models\SumberDana;
use UnitEnum;

class SumberDanaResource extends Resource
{
    protected static ?string $model = SumberDana::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Banknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Kelola Master Data';

    protected static ?string $pluralModelLabel = 'Sumber Dana';

    protected static ?string $pluralLabel = 'Sumber Dana';

    protected static ?string $recordTitleAttribute = 'sumber_dana';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('sumber_dana')
                    ->required()
                    ->maxLength(255),
                TextInput::make('slug')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('sumber_dana')
            ->columns([
                TextColumn::make('sumber_dana')
                    ->searchable(),
                TextColumn::make('slug')
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['sumber_dana', 'slug'],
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
            'index' => ManageSumberDanas::route('/'),
        ];
    }
}
