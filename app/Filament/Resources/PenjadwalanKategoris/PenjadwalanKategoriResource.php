<?php

namespace App\Filament\Resources\PenjadwalanKategoris;

use App\Filament\Resources\PenjadwalanKategoris\Pages\CreatePenjadwalanKategori;
use App\Filament\Resources\PenjadwalanKategoris\Pages\EditPenjadwalanKategori;
use App\Filament\Resources\PenjadwalanKategoris\Pages\ListPenjadwalanKategoris;
use App\Filament\Resources\PenjadwalanKategoris\Schemas\PenjadwalanKategoriForm;
use App\Filament\Resources\PenjadwalanKategoris\Tables\PenjadwalanKategorisTable;
use App\Models\PenjadwalanKategori;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PenjadwalanKategoriResource extends Resource
{
    protected static ?string $model = PenjadwalanKategori::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Tag;

    protected static string|UnitEnum|null $navigationGroup = 'Penjadwalan';

    protected static ?int $navigationSort = 5;

    protected static ?string $pluralModelLabel = 'Kategori Baku';

    protected static ?string $pluralLabel = 'Kategori Baku';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return PenjadwalanKategoriForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PenjadwalanKategorisTable::configure($table);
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
            'index' => ListPenjadwalanKategoris::route('/'),
            // 'create' => CreatePenjadwalanKategori::route('/create'),
            // 'edit' => EditPenjadwalanKategori::route('/{record}/edit'),
        ];
    }
}
