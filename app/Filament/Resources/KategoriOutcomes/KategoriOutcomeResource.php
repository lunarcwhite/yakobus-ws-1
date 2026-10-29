<?php

namespace App\Filament\Resources\KategoriOutcomes;

use App\Filament\Resources\KategoriOutcomes\Pages\ManageKategoriOutcomes;
use App\Models\KategoriOutcome;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class KategoriOutcomeResource extends Resource
{
    protected static ?string $model = KategoriOutcome::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ServerStack;

    protected static string|UnitEnum|null $navigationGroup = 'Penjadwalan';

    protected static ?string $pluralModelLabel = 'Kategori Outcome';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('kategori_outcome')
                    ->required(),
                // TextInput::make('id_statis')
                //     ->required()
                //     ->numeric(),
                Select::make(name: 'id_pj_categories')
                    ->label('Prioritas')
                    ->relationship('penjadwalanKategori', 'priority')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['penjadwalanKategori']))
            ->columns([
                // TextColumn::make('id_statis')
                //     ->numeric()
                //     ->sortable(),
                TextColumn::make('kategori_outcome')
                    ->searchable(),
                TextColumn::make('penjadwalanKategori.priority')
                    ->label('Prioritas'),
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
                textColumns: ['kategori_outcome'],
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
            'index' => ManageKategoriOutcomes::route('/'),
        ];
    }
}
