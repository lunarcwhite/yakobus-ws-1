<?php

namespace App\Filament\Resources\JabatanPanitias;

use App\Filament\Resources\JabatanPanitias\Pages\ManageJabatanPanitias;
use App\Models\JabatanPanitia;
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

class JabatanPanitiaResource extends Resource
{
    protected static ?string $model = JabatanPanitia::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Bookmark;

    protected static string|UnitEnum|null $navigationGroup = 'Lainnya';

    protected static ?string $recordTitleAttribute = 'Jabatan Panitia';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('jabatan'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('Jabatan Panitia')
            ->columns([
                TextColumn::make('jabatan')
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
            'index' => ManageJabatanPanitias::route('/'),
        ];
    }
}
