<?php

namespace App\Filament\Resources\PengajuanAnggaranDiambils;

use App\Filament\Resources\PengajuanAnggaranDiambils\Pages\CreatePengajuanAnggaranDiambil;
use App\Filament\Resources\PengajuanAnggaranDiambils\Pages\EditPengajuanAnggaranDiambil;
use App\Filament\Resources\PengajuanAnggaranDiambils\Pages\ListPengajuanAnggaranDiambils;
use App\Filament\Resources\PengajuanAnggaranDiambils\Schemas\PengajuanAnggaranDiambilForm;
use App\Filament\Resources\PengajuanAnggaranDiambils\Tables\PengajuanAnggaranDiambilsTable;
use App\Models\PengajuanAnggaranDiambil;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use UnitEnum;

class PengajuanAnggaranDiambilResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja';

    protected static ?string $model = PengajuanAnggaranDiambil::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CheckBadge;

    protected static ?int $navigationSort = 2;

    protected static string|UnitEnum|null $navigationGroup = 'Konfirmasi Pengajuan';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return PengajuanAnggaranDiambilForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PengajuanAnggaranDiambilsTable::configure($table);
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
            'index' => ListPengajuanAnggaranDiambils::route('/'),
            // 'create' => CreatePengajuanAnggaranDiambil::route('/create'),
            // 'edit' => EditPengajuanAnggaranDiambil::route('/{record}/edit'),
        ];
    }
}
