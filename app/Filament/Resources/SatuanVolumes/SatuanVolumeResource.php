<?php

namespace App\Filament\Resources\SatuanVolumes;

use App\Filament\Resources\SatuanVolumes\Pages\CreateSatuanVolume;
use App\Filament\Resources\SatuanVolumes\Pages\EditSatuanVolume;
use App\Filament\Resources\SatuanVolumes\Pages\ListSatuanVolumes;
use App\Filament\Resources\SatuanVolumes\Schemas\SatuanVolumeForm;
use App\Filament\Resources\SatuanVolumes\Tables\SatuanVolumesTable;
use App\Models\SatuanVolume;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SatuanVolumeResource extends Resource
{
    protected static ?string $model = SatuanVolume::class;

    protected static string | UnitEnum | null $navigationGroup = 'Satuan Item Anggaran';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::FolderPlus;

    protected static ?string $recordTitleAttribute = 'Satuan Volume';

    public static function form(Schema $schema): Schema
    {
        return SatuanVolumeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SatuanVolumesTable::configure($table);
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
            'index' => ListSatuanVolumes::route('/'),
            'create' => CreateSatuanVolume::route('/create'),
            'edit' => EditSatuanVolume::route('/{record}/edit'),
        ];
    }
}
