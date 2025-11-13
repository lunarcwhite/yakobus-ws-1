<?php

namespace App\Filament\Resources\SatuanFrekuensis;

use App\Filament\Resources\SatuanFrekuensis\Pages\CreateSatuanFrekuensi;
use App\Filament\Resources\SatuanFrekuensis\Pages\EditSatuanFrekuensi;
use App\Filament\Resources\SatuanFrekuensis\Pages\ListSatuanFrekuensis;
use App\Filament\Resources\SatuanFrekuensis\Schemas\SatuanFrekuensiForm;
use App\Filament\Resources\SatuanFrekuensis\Tables\SatuanFrekuensisTable;
use App\Models\SatuanFrekuensi;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SatuanFrekuensiResource extends Resource
{
    protected static ?string $model = SatuanFrekuensi::class;

    protected static string | UnitEnum | null $navigationGroup = 'Satuan Item Anggaran';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::FolderOpen;

    protected static ?string $recordTitleAttribute = 'Satuan Frekuensi';

    public static function form(Schema $schema): Schema
    {
        return SatuanFrekuensiForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SatuanFrekuensisTable::configure($table);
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
            'index' => ListSatuanFrekuensis::route('/'),
            'create' => CreateSatuanFrekuensi::route('/create'),
            'edit' => EditSatuanFrekuensi::route('/{record}/edit'),
        ];
    }
}
