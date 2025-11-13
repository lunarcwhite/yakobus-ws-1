<?php

namespace App\Filament\Resources\SatuanKuantitas;

use App\Filament\Resources\SatuanKuantitas\Pages\CreateSatuanKuantitas;
use App\Filament\Resources\SatuanKuantitas\Pages\EditSatuanKuantitas;
use App\Filament\Resources\SatuanKuantitas\Pages\ListSatuanKuantitas;
use App\Filament\Resources\SatuanKuantitas\Schemas\SatuanKuantitasForm;
use App\Filament\Resources\SatuanKuantitas\Tables\SatuanKuantitasTable;
use App\Models\SatuanKuantitas;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SatuanKuantitasResource extends Resource
{
    protected static ?string $model = SatuanKuantitas::class;

    protected static string | UnitEnum | null $navigationGroup = 'Satuan Item Anggaran';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::FolderArrowDown;

    protected static ?string $recordTitleAttribute = 'Satuan Kuantitas';

    public static function form(Schema $schema): Schema
    {
        return SatuanKuantitasForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SatuanKuantitasTable::configure($table);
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
            'index' => ListSatuanKuantitas::route('/'),
            'create' => CreateSatuanKuantitas::route('/create'),
            'edit' => EditSatuanKuantitas::route('/{record}/edit'),
        ];
    }
}
