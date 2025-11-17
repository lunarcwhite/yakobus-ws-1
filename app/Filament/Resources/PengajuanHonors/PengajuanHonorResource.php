<?php

namespace App\Filament\Resources\PengajuanHonors;

use App\Filament\Resources\PengajuanHonors\Pages\CreatePengajuanHonor;
use App\Filament\Resources\PengajuanHonors\Pages\EditPengajuanHonor;
use App\Filament\Resources\PengajuanHonors\Pages\ListPengajuanHonors;
use App\Filament\Resources\PengajuanHonors\Pages\ViewPengajuanHonor;
use App\Filament\Resources\PengajuanHonors\Schemas\PengajuanHonorForm;
use App\Filament\Resources\PengajuanHonors\Schemas\PengajuanHonorInfolist;
use App\Filament\Resources\PengajuanHonors\Tables\PengajuanHonorsTable;
use App\Models\PengajuanHonor;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PengajuanHonorResource extends Resource
{
    protected static ?string $model = PengajuanHonor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Pengajuan Pencairan Anggaran';

    protected static ?int $navigationSort = 1 * 30;

    public static function form(Schema $schema): Schema
    {
        return PengajuanHonorForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PengajuanHonorInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PengajuanHonorsTable::configure($table);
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
            'index' => ListPengajuanHonors::route('/'),
            'create' => CreatePengajuanHonor::route('/create'),
            'view' => ViewPengajuanHonor::route('/{record}'),
            'edit' => EditPengajuanHonor::route('/{record}/edit'),
        ];
    }
}
