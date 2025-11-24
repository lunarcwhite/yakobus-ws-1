<?php

namespace App\Filament\Resources\Honors;

use App\Filament\Resources\Honors\Pages\CreateHonor;
use App\Filament\Resources\Honors\Pages\EditHonor;
use App\Filament\Resources\Honors\Pages\ListHonors;
use App\Filament\Resources\Honors\Pages\ViewHonor;
use App\Filament\Resources\Honors\Schemas\HonorForm;
use App\Filament\Resources\Honors\Schemas\HonorInfolist;
use App\Filament\Resources\Honors\Tables\HonorsTable;
use App\Models\Honor;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class HonorResource extends Resource
{
    protected static ?string $model = Honor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Pengajuan Pencairan Anggaran';

    protected static ?string $navigationLabel = 'Pengajuan Honor Ekskur';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'ekstrakurikuler';

    public static function form(Schema $schema): Schema
    {
        return HonorForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return HonorInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HonorsTable::configure($table);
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
            'index' => ListHonors::route('/'),
            'create' => CreateHonor::route('/create'),
            'view' => ViewHonor::route('/{record}'),
            'edit' => EditHonor::route('/{record}/edit'),
        ];
    }
}
