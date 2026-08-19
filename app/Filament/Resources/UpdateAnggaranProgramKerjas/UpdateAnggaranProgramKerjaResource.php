<?php

namespace App\Filament\Resources\UpdateAnggaranProgramKerjas;

use App\Filament\Resources\UpdateAnggaranProgramKerjas\Pages\CreateUpdateAnggaranProgramKerja;
use App\Filament\Resources\UpdateAnggaranProgramKerjas\Pages\EditUpdateAnggaranProgramKerja;
use App\Filament\Resources\UpdateAnggaranProgramKerjas\Pages\ListUpdateAnggaranProgramKerjas;
use App\Filament\Resources\UpdateAnggaranProgramKerjas\Pages\ViewUpdateAnggaranProgramKerja;
use App\Filament\Resources\UpdateAnggaranProgramKerjas\Schemas\UpdateAnggaranProgramKerjaForm;
use App\Filament\Resources\UpdateAnggaranProgramKerjas\Schemas\UpdateAnggaranProgramKerjaInfolist;
use App\Filament\Resources\UpdateAnggaranProgramKerjas\Tables\UpdateAnggaranProgramKerjasTable;
use App\Models\UpdateAnggaranProgramKerja;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use UnitEnum;

class UpdateAnggaranProgramKerjaResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'programKerja';

    /**
     * DISCLAIMER:
     *
     * UNTUK RESOURCE INI, HANYA DI PAKAI CREATE NYA
     * TUGAS CLASS INI UNTUK UPDATE AnggaranProgramKerja DAN BUAT DATA UpdateAnggaranProgramKerja
     * YANG MASUK KE TABEL UpdateAnggaranProgramKerja ADALAH DATA LAMA SEBELUM FILLED FORM DI EDIT
     * DAN SETELAH FILLED FORM DI EDIT, DATA BARU MENGEDIT DATA DARI AnggaranProgramKerja
     *
     *
     * this is really hacky way, pls fix this later perhaps
     */
    protected static ?string $model = UpdateAnggaranProgramKerja::class;

    protected static string|UnitEnum|null $navigationGroup = 'Proposal';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 3;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $pluralModelLabel = 'Update Anggaran Project';

    protected static ?string $pluralLabel = 'Update Anggaran Project';

    public static function form(Schema $schema): Schema
    {
        return UpdateAnggaranProgramKerjaForm::configure($schema);
    }

    // public static function infolist(Schema $schema): Schema
    // {
    //     return UpdateAnggaranProgramKerjaInfolist::configure($schema);
    // }

    // public static function table(Table $table): Table
    // {
    //     return UpdateAnggaranProgramKerjasTable::configure($table);
    // }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            // 'index' => ListUpdateAnggaranProgramKerjas::route('/'),
            'create' => CreateUpdateAnggaranProgramKerja::route('/create'),
            // 'view' => ViewUpdateAnggaranProgramKerja::route('/{record}'),
            // 'edit' => EditUpdateAnggaranProgramKerja::route('/{record}/edit'),
        ];
    }
}
