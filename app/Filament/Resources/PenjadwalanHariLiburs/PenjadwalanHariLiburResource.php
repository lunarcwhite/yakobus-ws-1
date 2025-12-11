<?php

namespace App\Filament\Resources\PenjadwalanHariLiburs;

use App\Filament\Resources\PenjadwalanHariLiburs\Pages\CreatePenjadwalanHariLibur;
use App\Filament\Resources\PenjadwalanHariLiburs\Pages\EditPenjadwalanHariLibur;
use App\Filament\Resources\PenjadwalanHariLiburs\Pages\ListPenjadwalanHariLiburs;
use App\Filament\Resources\PenjadwalanHariLiburs\Schemas\PenjadwalanHariLiburForm;
use App\Filament\Resources\PenjadwalanHariLiburs\Tables\PenjadwalanHariLibursTable;
use App\Models\PenjadwalanHariLibur;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PenjadwalanHariLiburResource extends Resource
{
    protected static ?string $model = PenjadwalanHariLibur::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Sun;

    protected static string|UnitEnum|null $navigationGroup = 'Penjadwalan';

    protected static ?int $navigationSort = 5;

    protected static ?string $pluralModelLabel = 'Hari Libur';

    protected static ?string $pluralLabel = 'Hari Libur';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return PenjadwalanHariLiburForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PenjadwalanHariLibursTable::configure($table);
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
            'index' => ListPenjadwalanHariLiburs::route('/'),
            // 'create' => CreatePenjadwalanHariLibur::route('/create'),
            // 'edit' => EditPenjadwalanHariLibur::route('/{record}/edit'),
        ];
    }
}
