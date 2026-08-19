<?php

namespace App\Filament\Resources\PengajuanAnggaranTransfers;

use App\Filament\Resources\PengajuanAnggaranTransfers\Pages\CreatePengajuanAnggaranTransfer;
use App\Filament\Resources\PengajuanAnggaranTransfers\Pages\EditPengajuanAnggaranTransfer;
use App\Filament\Resources\PengajuanAnggaranTransfers\Pages\ListPengajuanAnggaranTransfers;
use App\Filament\Resources\PengajuanAnggaranTransfers\Schemas\PengajuanAnggaranTransferForm;
use App\Filament\Resources\PengajuanAnggaranTransfers\Tables\PengajuanAnggaranTransfersTable;
use App\Models\PengajuanAnggaranTransfer;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use UnitEnum;

class PengajuanAnggaranTransferResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja';

    protected static ?string $model = PengajuanAnggaranTransfer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CheckBadge;

    protected static ?int $navigationSort = 3;

    protected static string|UnitEnum|null $navigationGroup = 'Konfirmasi Pengajuan';

    public static function form(Schema $schema): Schema
    {
        return PengajuanAnggaranTransferForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PengajuanAnggaranTransfersTable::configure($table);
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
            'index' => ListPengajuanAnggaranTransfers::route('/'),
            // 'create' => CreatePengajuanAnggaranTransfer::route('/create'),
            // 'edit' => EditPengajuanAnggaranTransfer::route('/{record}/edit'),
        ];
    }
}
