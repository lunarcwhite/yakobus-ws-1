<?php

namespace App\Filament\Resources\FaseProgramKerjas;

use App\Filament\Resources\FaseProgramKerjas\Pages\CreateFaseProgramKerja;
use App\Filament\Resources\FaseProgramKerjas\Pages\EditFaseProgramKerja;
use App\Filament\Resources\FaseProgramKerjas\Pages\ListFaseProgramKerjas;
use App\Filament\Resources\FaseProgramKerjas\Schemas\FaseProgramKerjaForm;
use App\Filament\Resources\FaseProgramKerjas\Tables\FaseProgramKerjasTable;
use App\Models\FaseProgramKerja;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class FaseProgramKerjaResource extends Resource
{
    protected static ?string $model = FaseProgramKerja::class;

    protected static string|UnitEnum|null $navigationGroup = 'Pengelolaan Program Kerja';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CalendarDateRange;

    protected static ?string $pluralModelLabel = 'Linimasa Program Kerja';

    protected static ?string $pluralLabel = 'Linimasa Program Kerja';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return FaseProgramKerjaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FaseProgramKerjasTable::configure($table);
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
            'index' => ListFaseProgramKerjas::route('/'),
            // 'create' => CreateFaseProgramKerja::route('/create'),
            // 'edit' => EditFaseProgramKerja::route('/{record}/edit'),
        ];
    }
}
