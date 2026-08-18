<?php

namespace App\Filament\Resources\PengajuanAnggaranDiterimas;

use App\Filament\Resources\PengajuanAnggaranDiterimas\Pages\CreatePengajuanAnggaranDiterima;
use App\Filament\Resources\PengajuanAnggaranDiterimas\Pages\EditPengajuanAnggaranDiterima;
use App\Filament\Resources\PengajuanAnggaranDiterimas\Pages\ListPengajuanAnggaranDiterimas;
use App\Filament\Resources\PengajuanAnggaranDiterimas\Schemas\PengajuanAnggaranDiterimaForm;
use App\Filament\Resources\PengajuanAnggaranDiterimas\Tables\PengajuanAnggaranDiterimasTable;
use App\Models\PengajuanAnggaranDiterima;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use UnitEnum;

class PengajuanAnggaranDiterimaResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja';

    protected static ?string $model = PengajuanAnggaranDiterima::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CheckBadge;

    protected static ?int $navigationSort = 1;

    protected static string|UnitEnum|null $navigationGroup = 'Konfirmasi Pengajuan';

    public static function form(Schema $schema): Schema
    {
        return PengajuanAnggaranDiterimaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PengajuanAnggaranDiterimasTable::configure($table);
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
            'index' => ListPengajuanAnggaranDiterimas::route('/'),
            // 'create' => CreatePengajuanAnggaranDiterima::route('/create'),
            // 'edit' => EditPengajuanAnggaranDiterima::route('/{record}/edit'),
        ];
    }
}
