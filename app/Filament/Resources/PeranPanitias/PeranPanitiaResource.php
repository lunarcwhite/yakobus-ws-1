<?php

namespace App\Filament\Resources\PeranPanitias;

use App\Filament\Resources\PeranPanitias\Pages\ManagePeranPanitias;
use App\Models\PeranPanitia;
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

class PeranPanitiaResource extends Resource
{
    protected static ?string $model = PeranPanitia::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PaperClip;

    protected static string|UnitEnum|null $navigationGroup = 'Lainnya';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('peran_panitia'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('Peran Panitia')
            ->columns([
                TextColumn::make('peran_panitia')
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
                textColumns: ['peran_panitia'],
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
            'index' => ManagePeranPanitias::route('/'),
        ];
    }
}
