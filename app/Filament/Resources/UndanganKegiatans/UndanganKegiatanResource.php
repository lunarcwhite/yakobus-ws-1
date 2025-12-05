<?php

namespace App\Filament\Resources\UndanganKegiatans;

use App\Filament\Resources\UndanganKegiatans\Pages\CreateUndanganKegiatan;
use App\Filament\Resources\UndanganKegiatans\Pages\EditUndanganKegiatan;
use App\Filament\Resources\UndanganKegiatans\Pages\ListUndanganKegiatans;
use App\Filament\Resources\UndanganKegiatans\Schemas\UndanganKegiatanForm;
use App\Filament\Resources\UndanganKegiatans\Tables\UndanganKegiatansTable;
use App\Models\PenjadwalanAktivitas;
use App\Models\PenjadwalanAktivitasApproval;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class UndanganKegiatanResource extends Resource
{
    protected static ?string $model = PenjadwalanAktivitas::class;

    protected static ?string $pluralModelLabel = 'Undangan Kegiatan';

    protected static ?string $pluralLabel = 'Undangan Kegiatan';

    public static function getNavigationBadge(): ?string
    {
        $userOrgId = Auth::user()->id_organization;

        $count = PenjadwalanAktivitasApproval::query()
            ->where('unit_id', $userOrgId)
            ->where('status', 'pending')
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::getNavigationBadge() > 0 ? 'warning' : 'primary';
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return UndanganKegiatanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UndanganKegiatansTable::configure($table);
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
            'index' => ListUndanganKegiatans::route('/'),
            // 'create' => CreateUndanganKegiatan::route('/create'),
            // 'edit' => EditUndanganKegiatan::route('/{record}/edit'),
        ];
    }
}
