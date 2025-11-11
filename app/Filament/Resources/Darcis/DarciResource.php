<?php

namespace App\Filament\Resources\Darcis;

use App\Filament\Resources\Darcis\Pages\CreateDarci;
use App\Filament\Resources\Darcis\Pages\EditDarci;
use App\Filament\Resources\Darcis\Pages\ListDarcis;
use App\Filament\Resources\Darcis\Schemas\DarciForm;
use App\Filament\Resources\Darcis\Tables\DarcisTable;
use App\Models\Darci;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DarciResource extends Resource
{
    protected static ?string $model = Darci::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::User;

    protected static string|UnitEnum|null $navigationGroup = 'Lainnya';

    protected static ?string $pluralModelLabel = 'RACI';

    protected static ?string $pluralLabel = 'RACI';

    protected static ?int $navigationSort = 99;

    protected static ?string $recordTitleAttribute = 'darci';

    public static function form(Schema $schema): Schema
    {
        return DarciForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DarcisTable::configure($table);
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
            'index' => ListDarcis::route('/'),
            'create' => CreateDarci::route('/create'),
            'edit' => EditDarci::route('/{record}/edit'),
        ];
    }
}
