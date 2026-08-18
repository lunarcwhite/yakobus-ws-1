<?php

namespace App\Filament\Resources\DaftarMateris;

use App\Filament\Resources\DaftarMateris\Pages\CreateDaftarMateri;
use App\Filament\Resources\DaftarMateris\Pages\EditDaftarMateri;
use App\Filament\Resources\DaftarMateris\Pages\ListDaftarMateris;
use App\Filament\Resources\DaftarMateris\Pages\ViewDaftarMateri;
use App\Filament\Resources\DaftarMateris\Schemas\DaftarMateriForm;
use App\Filament\Resources\DaftarMateris\Schemas\DaftarMateriInfolist;
use App\Filament\Resources\DaftarMateris\Tables\DaftarMaterisTable;
use App\Models\DaftarMateri;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use UnitEnum;

class DaftarMateriResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'programKerja';

    protected static ?string $model = DaftarMateri::class;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Bookmark;

    protected static ?string $pluralModelLabel = 'Materi Project';

    protected static ?string $pluralLabel = 'Materi Project';

    protected static string | UnitEnum | null $navigationGroup = 'Pengelolaan Project';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return DaftarMateriForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DaftarMateriInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DaftarMaterisTable::configure($table);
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
            'index' => ListDaftarMateris::route('/'),
            'create' => CreateDaftarMateri::route('/create'),
            'view' => ViewDaftarMateri::route('/{record}'),
            'edit' => EditDaftarMateri::route('/{record}/edit'),
        ];
    }
}
