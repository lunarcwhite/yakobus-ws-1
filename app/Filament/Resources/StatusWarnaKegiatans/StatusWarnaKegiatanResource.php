<?php

namespace App\Filament\Resources\StatusWarnaKegiatans;

use App\Filament\Resources\StatusWarnaKegiatans\Pages\CreateStatusWarnaKegiatan;
use App\Filament\Resources\StatusWarnaKegiatans\Pages\EditStatusWarnaKegiatan;
use App\Filament\Resources\StatusWarnaKegiatans\Pages\ListStatusWarnaKegiatans;
use App\Filament\Resources\StatusWarnaKegiatans\Schemas\StatusWarnaKegiatanForm;
use App\Filament\Resources\StatusWarnaKegiatans\Tables\StatusWarnaKegiatansTable;
use App\Models\StatusWarnaKegiatan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class StatusWarnaKegiatanResource extends Resource
{
    protected static ?string $model = StatusWarnaKegiatan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Swatch;

    protected static string|UnitEnum|null $navigationGroup = 'Penjadwalan';

    protected static ?int $navigationSort = 8;

    protected static ?string $navigationLabel = 'Status Warna Kegiatan';

    protected static ?string $modelLabel = 'Status Warna Kegiatan';

    protected static ?string $pluralModelLabel = 'Status Warna Kegiatan';

    protected static ?string $pluralLabel = 'Status Warna Kegiatan';

    protected static ?string $recordTitleAttribute = 'status';

    public static function form(Schema $schema): Schema
    {
        return StatusWarnaKegiatanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StatusWarnaKegiatansTable::configure($table);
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
            'index' => ListStatusWarnaKegiatans::route('/'),
            'create' => CreateStatusWarnaKegiatan::route('/create'),
            'edit' => EditStatusWarnaKegiatan::route('/{record}/edit'),
        ];
    }
}
