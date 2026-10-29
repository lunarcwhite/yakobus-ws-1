<?php

namespace App\Filament\Resources\TujuanKarakterSpirituals;

use App\Filament\Resources\TujuanKarakterSpirituals\Pages\ManageTujuanKarakterSpirituals;
use App\Models\TujuanKarakterSpiritual;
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

class TujuanKarakterSpiritualResource extends Resource
{
    protected static ?string $model = TujuanKarakterSpiritual::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ArrowUp;

    protected static string|UnitEnum|null $navigationGroup = 'Kelola Master Data';

    protected static ?string $pluralModelLabel = 'Tujuan karakter & spiritual';

    protected static ?string $pluralLabel = 'Tujuan karakter & spiritual';

    protected static ?string $recordTitleAttribute = 'tujuan';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('tujuan'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('tujuan')
            ->columns([
                TextColumn::make('tujuan')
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
                textColumns: ['tujuan'],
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
            'index' => ManageTujuanKarakterSpirituals::route('/'),
        ];
    }
}
