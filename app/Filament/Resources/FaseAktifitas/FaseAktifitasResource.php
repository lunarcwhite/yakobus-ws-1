<?php

namespace App\Filament\Resources\FaseAktifitas;

use App\Filament\Resources\FaseAktifitas\Pages\CreateFaseAktifitas;
use App\Filament\Resources\FaseAktifitas\Pages\EditFaseAktifitas;
use App\Filament\Resources\FaseAktifitas\Pages\ListFaseAktifitas;
use App\Filament\Resources\FaseAktifitas\Schemas\FaseAktifitasForm;
use App\Filament\Resources\FaseAktifitas\Tables\FaseAktifitasTable;
use App\Models\FaseAktifitas;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class FaseAktifitasResource extends Resource
{
    protected static ?string $model = FaseAktifitas::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Kelola Master Data';

    protected static ?int $navigationSort = 12;

    protected static ?string $recordTitleAttribute = 'fase';

    public static function form(Schema $schema): Schema
    {
        return FaseAktifitasForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FaseAktifitasTable::configure($table);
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
            'index' => ListFaseAktifitas::route('/'),
            'create' => CreateFaseAktifitas::route('/create'),
            'edit' => EditFaseAktifitas::route('/{record}/edit'),
        ];
    }
}
