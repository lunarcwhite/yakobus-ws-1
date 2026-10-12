<?php

namespace App\Filament\Resources\PengajuanPencairanAnggarans;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\PengajuanPencairanAnggarans\RelationManagers\PengajuanAnggaranDiambilRelationManager;

use App\Filament\Resources\PengajuanPencairanAnggarans\Pages\CreatePengajuanPencairanAnggaran;
use App\Filament\Resources\PengajuanPencairanAnggarans\Pages\EditPengajuanPencairanAnggaran;
use App\Filament\Resources\PengajuanPencairanAnggarans\Pages\ListPengajuanPencairanAnggarans;
use App\Filament\Resources\PengajuanPencairanAnggarans\Pages\ViewPengajuanPencairanAnggaran;
use App\Filament\Resources\PengajuanPencairanAnggarans\Schemas\PengajuanPencairanAnggaranForm;
use App\Filament\Resources\PengajuanPencairanAnggarans\Schemas\PengajuanPencairanAnggaranInfolist;
use App\Filament\Resources\PengajuanPencairanAnggarans\Tables\PengajuanPencairanAnggaransTable;
use App\Models\PengajuanPencairanAnggaran;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use UnitEnum;

class PengajuanPencairanAnggaranResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'tanggalPelaksanaanKegiatan.programKerja';

    protected static ?string $model = PengajuanPencairanAnggaran::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Wallet;

    protected static string|UnitEnum|null $navigationGroup = 'Approval Pengajuan';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Pengajuan Anggaran Unit/Divisi';

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole(['KEUANGAN', 'SUPER_ADMIN', 'PLH', 'YAYASAN', 'PENGURUS_YAYASAN']) ?? false;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total pengajuan yang perlu approval';
    }

    public static function form(Schema $schema): Schema
    {
        return PengajuanPencairanAnggaranForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PengajuanPencairanAnggaranInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PengajuanPencairanAnggaransTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            PengajuanAnggaranDiambilRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPengajuanPencairanAnggarans::route('/'),
            // 'create' => CreatePengajuanPencairanAnggaran::route('/create'),
            'view' => ViewPengajuanPencairanAnggaran::route('/{record}'),
            'edit' => EditPengajuanPencairanAnggaran::route('/{record}/edit'),
        ];
    }
}
