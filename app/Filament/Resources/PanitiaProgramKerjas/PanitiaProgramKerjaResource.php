<?php

namespace App\Filament\Resources\PanitiaProgramKerjas;

use App\Filament\Resources\PanitiaProgramKerjas\Pages\CreatePanitiaProgramKerja;
use App\Filament\Resources\PanitiaProgramKerjas\Pages\EditPanitiaProgramKerja;
use App\Filament\Resources\PanitiaProgramKerjas\Pages\ListPanitiaProgramKerjas;
use App\Filament\Resources\PanitiaProgramKerjas\Pages\ViewPanitiaProgramKerja;
use App\Filament\Resources\PanitiaProgramKerjas\Schemas\PanitiaProgramKerjaForm;
use App\Filament\Resources\PanitiaProgramKerjas\Schemas\PanitiaProgramKerjaInfolist;
use App\Filament\Resources\PanitiaProgramKerjas\Tables\PanitiaProgramKerjasTable;
use App\Models\PanitiaProgramKerja;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use UnitEnum;

class PanitiaProgramKerjaResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'programKerja';

    protected static ?string $model = PanitiaProgramKerja::class;

    protected static string | UnitEnum | null $navigationGroup = 'Pengelolaan Project';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::UserGroup;

    protected static ?string $pluralModelLabel = 'Panitia Project';

    protected static ?string $pluralLabel = 'Panitia Project';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return PanitiaProgramKerjaForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PanitiaProgramKerjaInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PanitiaProgramKerjasTable::configure($table);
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
            'index' => ListPanitiaProgramKerjas::route('/'),
            'create' => CreatePanitiaProgramKerja::route('/create'),
            'view' => ViewPanitiaProgramKerja::route('/{record}'),
            'edit' => EditPanitiaProgramKerja::route('/{record}/edit'),
        ];
    }
}
