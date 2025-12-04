<?php

namespace App\Filament\Resources\DaftarKebutuhans;

use App\Filament\Resources\DaftarKebutuhans\Pages\CreateDaftarKebutuhan;
use App\Filament\Resources\DaftarKebutuhans\Pages\EditDaftarKebutuhan;
use App\Filament\Resources\DaftarKebutuhans\Pages\ListDaftarKebutuhans;
use App\Filament\Resources\DaftarKebutuhans\Pages\ViewDaftarKebutuhan;
use App\Filament\Resources\DaftarKebutuhans\Schemas\DaftarKebutuhanForm;
use App\Filament\Resources\DaftarKebutuhans\Schemas\DaftarKebutuhanInfolist;
use App\Filament\Resources\DaftarKebutuhans\Tables\DaftarKebutuhansTable;
use App\Models\DaftarKebutuhan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DaftarKebutuhanResource extends Resource
{
    protected static ?string $model = DaftarKebutuhan::class;

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ArchiveBox;

    protected static ?string $pluralModelLabel = 'Daftar Kebutuhan';

    protected static ?string $pluralLabel = 'Daftar Kebutuhan';

    protected static string|UnitEnum|null $navigationGroup = 'Pengelolaan Program Kerja';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return DaftarKebutuhanForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DaftarKebutuhanInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DaftarKebutuhansTable::configure($table);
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
            'index' => ListDaftarKebutuhans::route('/'),
            'create' => CreateDaftarKebutuhan::route('/create'),
            'view' => ViewDaftarKebutuhan::route('/{record}'),
            'edit' => EditDaftarKebutuhan::route('/{record}/edit'),
        ];
    }
}
