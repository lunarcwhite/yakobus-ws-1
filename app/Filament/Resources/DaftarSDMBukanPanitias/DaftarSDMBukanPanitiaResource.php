<?php

namespace App\Filament\Resources\DaftarSDMBukanPanitias;

use App\Filament\Resources\DaftarSDMBukanPanitias\Pages\CreateDaftarSDMBukanPanitia;
use App\Filament\Resources\DaftarSDMBukanPanitias\Pages\EditDaftarSDMBukanPanitia;
use App\Filament\Resources\DaftarSDMBukanPanitias\Pages\ListDaftarSDMBukanPanitias;
use App\Filament\Resources\DaftarSDMBukanPanitias\Pages\ViewDaftarSDMBukanPanitia;
use App\Filament\Resources\DaftarSDMBukanPanitias\Schemas\DaftarSDMBukanPanitiaForm;
use App\Filament\Resources\DaftarSDMBukanPanitias\Schemas\DaftarSDMBukanPanitiaInfolist;
use App\Filament\Resources\DaftarSDMBukanPanitias\Tables\DaftarSDMBukanPanitiasTable;
use App\Models\DaftarSDMBukanPanitia;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use UnitEnum;

class DaftarSDMBukanPanitiaResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'programKerja';

    protected static ?string $model = DaftarSDMBukanPanitia::class;

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::UserPlus;

    protected static ?string $pluralModelLabel = 'Daftar SDM Non Panitia';

    protected static ?string $pluralLabel = 'Daftar SDM Non Panitia';

    protected static string | UnitEnum | null $navigationGroup = 'Pengelolaan Project';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return DaftarSDMBukanPanitiaForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DaftarSDMBukanPanitiaInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DaftarSDMBukanPanitiasTable::configure($table);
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
            'index' => ListDaftarSDMBukanPanitias::route('/'),
            'create' => CreateDaftarSDMBukanPanitia::route('/create'),
            'view' => ViewDaftarSDMBukanPanitia::route('/{record}'),
            'edit' => EditDaftarSDMBukanPanitia::route('/{record}/edit'),
        ];
    }
}
