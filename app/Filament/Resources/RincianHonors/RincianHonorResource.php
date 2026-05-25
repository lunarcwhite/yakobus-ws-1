<?php

namespace App\Filament\Resources\RincianHonors;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\RincianHonors\Pages\ListRincianHonors;
use App\Filament\Resources\RincianHonors\Pages\ViewRincianHonor;
use App\Filament\Resources\RincianHonors\Schemas\RincianHonorForm;
use App\Filament\Resources\RincianHonors\Schemas\RincianHonorInfolist;
use App\Filament\Resources\RincianHonors\Tables\RincianHonorsTable;
use App\Models\RincianHonor;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RincianHonorResource extends Resource
{
    protected static ?string $model = RincianHonor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Approval Laporan';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Laporan Honor';

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status_approval', StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole('KEUANGAN') ?? false;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total laporan honor yang perlu approval';
    }

    public static function form(Schema $schema): Schema
    {
        return RincianHonorForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return RincianHonorInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RincianHonorsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRincianHonors::route('/'),
            'view' => ViewRincianHonor::route('/{record}'),
        ];
    }
}
