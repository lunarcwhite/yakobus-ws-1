<?php

namespace App\Filament\Resources\AnggaranProgramKerjas;

use App\Filament\Resources\AnggaranProgramKerjas\Pages\CreateAnggaranProgramKerja;
use App\Filament\Resources\AnggaranProgramKerjas\Pages\EditAnggaranProgramKerja;
use App\Filament\Resources\AnggaranProgramKerjas\Pages\ListAnggaranProgramKerjas;
use App\Filament\Resources\AnggaranProgramKerjas\Pages\ViewAnggaranProgramKerja;
use App\Filament\Resources\AnggaranProgramKerjas\Schemas\AnggaranProgramKerjaForm;
use App\Filament\Resources\AnggaranProgramKerjas\Schemas\AnggaranProgramKerjaInfolist;
use App\Filament\Resources\AnggaranProgramKerjas\Tables\AnggaranProgramKerjasTable;
use App\Models\AnggaranProgramKerja;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use UnitEnum;

class AnggaranProgramKerjaResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'tanggalPelaksanaanKegiatan.programKerja';

    protected static ?string $model = AnggaranProgramKerja::class;

    protected static string | UnitEnum | null $navigationGroup = 'Rencana Kerja Tahunan';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Banknotes;

    protected static ?string $pluralModelLabel = 'Budget Project';

    protected static ?string $pluralLabel = 'Budget Project';
    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->hasRole([
            'SUPER_ADMIN',
            'PLH',
            'KEPALA_UNIT',
            'UNIT',
            'PIC',
            'PIC_EVENT',
            'YAYASAN',
            'PENGURUS_YAYASAN',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return AnggaranProgramKerjaForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AnggaranProgramKerjaInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AnggaranProgramKerjasTable::configure($table);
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
            'index' => ListAnggaranProgramKerjas::route('/'),
            'create' => CreateAnggaranProgramKerja::route('/create'),
            // 'view' => ViewAnggaranProgramKerja::route('/{record}'),
            'edit' => EditAnggaranProgramKerja::route('/{record}/edit'),
        ];
    }
}
