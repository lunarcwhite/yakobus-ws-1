<?php

namespace App\Filament\Resources\KlasifikasiKebutuhans;

use App\Filament\Resources\KlasifikasiKebutuhans\Pages\ManageKlasifikasiKebutuhans;
use App\Models\KlasifikasiKebutuhan;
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

class KlasifikasiKebutuhanResource extends Resource
{
    protected static ?string $model = KlasifikasiKebutuhan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Equals;

    protected static string|UnitEnum|null $navigationGroup = 'Lainnya';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('klasifikasi_kebutuhan')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('klasifikasi_kebutuhan')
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
                textColumns: ['klasifikasi_kebutuhan'],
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
            'index' => ManageKlasifikasiKebutuhans::route('/'),
        ];
    }
}
