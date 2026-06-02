<?php

namespace App\Filament\Resources\HonorEkskurs;

use App\Filament\Resources\HonorEkskurs\Pages\CreateHonorEkskur;
use App\Filament\Resources\HonorEkskurs\Pages\EditHonorEkskur;
use App\Filament\Resources\HonorEkskurs\Pages\ListHonorEkskurs;
use App\Filament\Resources\HonorEkskurs\Pages\ViewHonorEkskur;
use App\Filament\Resources\HonorEkskurs\Schemas\HonorEkskurForm;
use App\Filament\Resources\HonorEkskurs\Schemas\HonorEkskurInfolist;
use App\Filament\Resources\HonorEkskurs\Tables\HonorEkskursTable;
use App\Models\HonorEkskur;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class HonorEkskurResource extends Resource
{
    protected static ?string $model = HonorEkskur::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Approval Laporan';

    protected static ?string $navigationLabel = 'Approval Honor Ekskur';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'ekstrakurikuler';

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status_approval', \App\Enums\StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT)->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Laporan honor ekskur menunggu persetujuan Anda';
    }

    public static function form(Schema $schema): Schema
    {
        return HonorEkskurForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return HonorEkskurInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HonorEkskursTable::configure($table);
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
            'index' => ListHonorEkskurs::route('/'),
            'create' => CreateHonorEkskur::route('/create'),
            'view' => ViewHonorEkskur::route('/{record}'),
            'edit' => EditHonorEkskur::route('/{record}/edit'),
        ];
    }
}
