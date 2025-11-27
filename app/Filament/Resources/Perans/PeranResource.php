<?php

namespace App\Filament\Resources\Perans;

use App\Filament\Resources\Perans\Pages\CreatePeran;
use App\Filament\Resources\Perans\Pages\EditPeran;
use App\Filament\Resources\Perans\Pages\ListPerans;
use App\Filament\Resources\Perans\Schemas\PeranForm;
use App\Filament\Resources\Perans\Tables\PeransTable;
use App\Models\Peran;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PeranResource extends Resource
{
    protected static ?string $model = Peran::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Lainnya';

    protected static ?string $pluralModelLabel = 'Peran RACI';

    protected static ?string $pluralLabel = 'Peran RACI';

    protected static ?int $navigationSort = 99;

    protected static ?string $recordTitleAttribute = 'peran';

    public static function form(Schema $schema): Schema
    {
        return PeranForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PeransTable::configure($table);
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
            'index' => ListPerans::route('/'),
            'create' => CreatePeran::route('/create'),
            'edit' => EditPeran::route('/{record}/edit'),
        ];
    }
}
