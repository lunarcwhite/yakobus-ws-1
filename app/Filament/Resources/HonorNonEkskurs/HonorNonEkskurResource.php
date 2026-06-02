<?php

namespace App\Filament\Resources\HonorNonEkskurs;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\HonorNonEkskurs\Pages\ListHonorNonEkskurs;
use App\Filament\Resources\HonorNonEkskurs\Pages\ViewHonorNonEkskur;
use App\Filament\Resources\HonorNonEkskurs\Schemas\HonorNonEkskurForm;
use App\Filament\Resources\HonorNonEkskurs\Schemas\HonorNonEkskurInfolist;
use App\Filament\Resources\HonorNonEkskurs\Tables\HonorNonEkskursTable;
use App\Models\HonorNonEkskur;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class HonorNonEkskurResource extends Resource
{
    protected static ?string $model = HonorNonEkskur::class;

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
        return HonorNonEkskurForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return HonorNonEkskurInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HonorNonEkskursTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHonorNonEkskurs::route('/'),
            'view' => ViewHonorNonEkskur::route('/{record}'),
        ];
    }
}
