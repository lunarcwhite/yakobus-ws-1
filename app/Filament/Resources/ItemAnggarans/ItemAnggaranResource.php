<?php

namespace App\Filament\Resources\ItemAnggarans;

use App\Filament\Resources\ItemAnggarans\Pages\CreateItemAnggaran;
use App\Filament\Resources\ItemAnggarans\Pages\EditItemAnggaran;
use App\Filament\Resources\ItemAnggarans\Pages\ListItemAnggarans;
use App\Filament\Resources\ItemAnggarans\Pages\ViewItemAnggaran;
use App\Filament\Resources\ItemAnggarans\Schemas\ItemAnggaranForm;
use App\Filament\Resources\ItemAnggarans\Tables\ItemAnggaransTable;
use App\Models\ItemAnggaran;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ItemAnggaranResource extends Resource
{
    protected static ?string $model = ItemAnggaran::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Kelola Master Data';

    protected static ?string $pluralModelLabel = 'Item Anggaran';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'nama_item_anggaran';

    public static function form(Schema $schema): Schema
    {
        return ItemAnggaranForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ItemAnggaransTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListItemAnggarans::route('/'),
            'create' => CreateItemAnggaran::route('/create'),
            'edit' => EditItemAnggaran::route('/{record}/edit'),
            'view' => ViewItemAnggaran::route('/{record}'),
        ];
    }
}
