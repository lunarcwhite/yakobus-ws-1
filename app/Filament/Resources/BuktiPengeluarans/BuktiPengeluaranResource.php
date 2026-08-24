<?php

namespace App\Filament\Resources\BuktiPengeluarans;

use App\Filament\Resources\BuktiPengeluarans\Pages\CreateBuktiPengeluaran;
use App\Filament\Resources\BuktiPengeluarans\Pages\EditBuktiPengeluaran;
use App\Filament\Resources\BuktiPengeluarans\Pages\ListBuktiPengeluarans;
use App\Filament\Resources\BuktiPengeluarans\Pages\ViewBuktiPengeluaran;
use App\Filament\Resources\BuktiPengeluarans\RelationManagers\DefisitsRelationManager;
use App\Filament\Resources\BuktiPengeluarans\Schemas\BuktiPengeluaranForm;
use App\Filament\Resources\BuktiPengeluarans\Schemas\BuktiPengeluaranInfolist;
use App\Filament\Resources\BuktiPengeluarans\Tables\BuktiPengeluaransTable;
use App\Models\BuktiPengeluaran;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class BuktiPengeluaranResource extends Resource
{
    protected static ?string $model = BuktiPengeluaran::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Pengeluaran Budget';

    protected static ?int $navigationSort = 2;


    protected static ?string $pluralModelLabel = 'Bukti Pengeluaran';

    protected static ?string $pluralLabel = 'Bukti Pengeluaran';

    public static function form(Schema $schema): Schema
    {
        return BuktiPengeluaranForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BuktiPengeluaranInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BuktiPengeluaransTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            DefisitsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBuktiPengeluarans::route('/'),
            'create' => CreateBuktiPengeluaran::route('/create'),
            'view' => ViewBuktiPengeluaran::route('/{record}'),
            'edit' => EditBuktiPengeluaran::route('/{record}/edit'),
        ];
    }
}
