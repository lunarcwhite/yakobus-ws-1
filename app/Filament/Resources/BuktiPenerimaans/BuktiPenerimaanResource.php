<?php

namespace App\Filament\Resources\BuktiPenerimaans;

use App\Filament\Resources\BuktiPenerimaans\Pages\CreateBuktiPenerimaan;
use App\Filament\Resources\BuktiPenerimaans\Pages\EditBuktiPenerimaan;
use App\Filament\Resources\BuktiPenerimaans\Pages\ListBuktiPenerimaans;
use App\Filament\Resources\BuktiPenerimaans\Pages\ViewBuktiPenerimaan;
use App\Filament\Resources\BuktiPenerimaans\Schemas\BuktiPenerimaanForm;
use App\Filament\Resources\BuktiPenerimaans\Schemas\BuktiPenerimaanInfolist;
use App\Filament\Resources\BuktiPenerimaans\Tables\BuktiPenerimaansTable;
use App\Models\BuktiPenerimaan;
use App\Filament\Resources\BuktiPenerimaans\RelationManagers\CashInsRelationManager;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class BuktiPenerimaanResource extends Resource
{
    protected static ?string $model = BuktiPenerimaan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Penerimaan Anggaran';

    protected static ?string $pluralModelLabel = 'Bukti Penerimaan';

    protected static ?string $pluralLabel = 'Bukti Penerimaan';

    public static function form(Schema $schema): Schema
    {
        return BuktiPenerimaanForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BuktiPenerimaanInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BuktiPenerimaansTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            CashInsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBuktiPenerimaans::route('/'),
            'create' => CreateBuktiPenerimaan::route('/create'),
            'view' => ViewBuktiPenerimaan::route('/{record}'),
            'edit' => EditBuktiPenerimaan::route('/{record}/edit'),
        ];
    }
}
