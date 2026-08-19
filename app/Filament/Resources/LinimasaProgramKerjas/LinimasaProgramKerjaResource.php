<?php

namespace App\Filament\Resources\LinimasaProgramKerjas;

use App\Filament\Resources\LinimasaProgramKerjas\Pages\CreateLinimasaProgramKerja;
use App\Filament\Resources\LinimasaProgramKerjas\Pages\EditLinimasaProgramKerja;
use App\Filament\Resources\LinimasaProgramKerjas\Pages\ListLinimasaProgramKerjas;
use App\Filament\Resources\LinimasaProgramKerjas\Pages\ViewLinimasaProgramKerja;
use App\Filament\Resources\LinimasaProgramKerjas\Schemas\LinimasaProgramKerjaForm;
use App\Filament\Resources\LinimasaProgramKerjas\Schemas\LinimasaProgramKerjaInfolist;
use App\Filament\Resources\LinimasaProgramKerjas\Tables\LinimasaProgramKerjasTable;
use App\Models\LinimasaProgramKerja;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use UnitEnum;

class LinimasaProgramKerjaResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'tanggalPelaksanaanKegiatan.programKerja';

    protected static ?string $model = LinimasaProgramKerja::class;

    protected static string|UnitEnum|null $navigationGroup = 'Pengelolaan Project';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CalendarDateRange;

    protected static ?string $pluralModelLabel = 'Linimasa Project';

    protected static ?string $pluralLabel = 'Linimasa Project';

    protected static ?int $navigationSort = 7;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return LinimasaProgramKerjaForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return LinimasaProgramKerjaInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LinimasaProgramKerjasTable::configure($table);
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
            'index' => ListLinimasaProgramKerjas::route('/'),
            'create' => CreateLinimasaProgramKerja::route('/create'),
            'edit' => EditLinimasaProgramKerja::route('/{record}/edit'),
            'view' => ViewLinimasaProgramKerja::route('/{record}'),
        ];
    }
}
