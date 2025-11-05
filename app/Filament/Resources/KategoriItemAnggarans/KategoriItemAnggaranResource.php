<?php

namespace App\Filament\Resources\KategoriItemAnggarans;

use App\Filament\Resources\KategoriItemAnggarans\Pages\CreateKategoriItemAnggaran;
use App\Filament\Resources\KategoriItemAnggarans\Pages\EditKategoriItemAnggaran;
use App\Filament\Resources\KategoriItemAnggarans\Pages\ListKategoriItemAnggarans;
use App\Filament\Resources\KategoriItemAnggarans\Schemas\KategoriItemAnggaranForm;
use App\Filament\Resources\KategoriItemAnggarans\Tables\KategoriItemAnggaransTable;
use App\Models\KategoriItemAnggaran;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class KategoriItemAnggaranResource extends Resource
{
    protected static ?string $model = KategoriItemAnggaran::class;

    protected static string|UnitEnum|null $navigationGroup = 'Kelola Master Data';

    protected static ?string $pluralModelLabel = 'Kategori Item Anggaran';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;
    
    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'nama_kategori_item_anggaran';

    public static function form(Schema $schema): Schema
    {
        return KategoriItemAnggaranForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KategoriItemAnggaransTable::configure($table);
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
            'index' => ListKategoriItemAnggarans::route('/'),
            'create' => CreateKategoriItemAnggaran::route('/create'),
            'edit' => EditKategoriItemAnggaran::route('/{record}/edit'),
        ];
    }
}
