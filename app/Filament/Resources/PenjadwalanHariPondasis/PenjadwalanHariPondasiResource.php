<?php

namespace App\Filament\Resources\PenjadwalanHariPondasis;

use App\Filament\Resources\PenjadwalanHariPondasis\Pages\CreatePenjadwalanHariPondasi;
use App\Filament\Resources\PenjadwalanHariPondasis\Pages\EditPenjadwalanHariPondasi;
use App\Filament\Resources\PenjadwalanHariPondasis\Pages\ListPenjadwalanHariPondasis;
use App\Filament\Resources\PenjadwalanHariPondasis\Schemas\PenjadwalanHariPondasiForm;
use App\Filament\Resources\PenjadwalanHariPondasis\Tables\PenjadwalanHariPondasisTable;
use App\Models\PenjadwalanHariPondasi;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PenjadwalanHariPondasiResource extends Resource
{
    protected static ?string $model = PenjadwalanHariPondasi::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Trophy;

    protected static string|UnitEnum|null $navigationGroup = 'Penjadwalan';

    protected static ?int $navigationSort = 4;

    protected static ?string $pluralModelLabel = 'Tanggal Penting Foundation Board';

    protected static ?string $pluralLabel = 'Tanggal Penting Foundation Board';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return PenjadwalanHariPondasiForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PenjadwalanHariPondasisTable::configure($table);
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
            'index' => ListPenjadwalanHariPondasis::route('/'),
            // 'create' => CreatePenjadwalanHariPondasi::route('/create'),
            // 'edit' => EditPenjadwalanHariPondasi::route('/{record}/edit'),
        ];
    }
}
