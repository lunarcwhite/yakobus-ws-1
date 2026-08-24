<?php

namespace App\Filament\Resources\KepalaUnits;

use App\Filament\Resources\KepalaUnits\Pages\CreateKepalaUnit;
use App\Filament\Resources\KepalaUnits\Pages\EditKepalaUnit;
use App\Filament\Resources\KepalaUnits\Pages\ListKepalaUnits;
use App\Filament\Resources\KepalaUnits\Schemas\KepalaUnitForm;
use App\Filament\Resources\KepalaUnits\Tables\KepalaUnitsTable;
use App\Models\KepalaUnit;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class KepalaUnitResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $model = KepalaUnit::class;

    protected static string|UnitEnum|null $navigationGroup = 'Kelola Master Data';

    protected static ?string $pluralModelLabel = 'Kepala Unit';

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BuildingLibrary;

    public static function form(Schema $schema): Schema
    {
        return KepalaUnitForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KepalaUnitsTable::configure($table);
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
            'index' => ListKepalaUnits::route('/'),
            'create' => CreateKepalaUnit::route('/create'),
            'edit' => EditKepalaUnit::route('/{record}/edit'),
        ];
    }
}
