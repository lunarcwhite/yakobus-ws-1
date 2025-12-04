<?php

namespace App\Filament\Resources\PerencanaanProgramKerjas;

use App\Filament\Resources\PerencanaanProgramKerjas\Pages\CreatePerencanaanProgramKerja;
use App\Filament\Resources\PerencanaanProgramKerjas\Pages\EditPerencanaanProgramKerja;
use App\Filament\Resources\PerencanaanProgramKerjas\Pages\ListPerencanaanProgramKerjas;
use App\Filament\Resources\PerencanaanProgramKerjas\Pages\ViewPerencanaanProgramKerja;
use App\Filament\Resources\PerencanaanProgramKerjas\Schemas\PerencanaanProgramKerjaForm;
use App\Filament\Resources\PerencanaanProgramKerjas\Schemas\PerencanaanProgramKerjaInfolist;
use App\Filament\Resources\PerencanaanProgramKerjas\Tables\PerencanaanProgramKerjasTable;
use App\Models\PerencanaanProgramKerja;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Filament\Resources\PerencanaanProgramKerjas\Widgets\PerencanaanProgramKerjaWidget;

class PerencanaanProgramKerjaResource extends Resource
{
    protected static ?string $model = PerencanaanProgramKerja::class;

    protected static ?string $pluralModelLabel = 'Perencanaan Program Kerja';

    protected static ?string $pluralLabel = 'Perencanaan Program Kerja';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return PerencanaanProgramKerjaForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PerencanaanProgramKerjaInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PerencanaanProgramKerjasTable::configure($table);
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
            'index' => ListPerencanaanProgramKerjas::route('/'),
            'create' => CreatePerencanaanProgramKerja::route('/create'),
            'view' => ViewPerencanaanProgramKerja::route('/{record}'),
            'edit' => EditPerencanaanProgramKerja::route('/{record}/edit'),
        ];
    }

    public static function getWidgets(): array
    {
        return [
            PerencanaanProgramKerjaWidget::class
        ];
    }
}
