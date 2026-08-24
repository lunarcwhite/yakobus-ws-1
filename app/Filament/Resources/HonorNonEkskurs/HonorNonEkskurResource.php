<?php

namespace App\Filament\Resources\HonorNonEkskurs;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\HonorNonEkskurs\Pages\EditHonorNonEkskur;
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
use App\Filament\Support\Concerns\HasRecordAccessControl;
use UnitEnum;

class HonorNonEkskurResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'tanggalPelaksanaanKegiatan.programKerja';

    protected static ?string $model = HonorNonEkskur::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Honor';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Honor Non Ekskur';

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole('SUPER_ADMIN') ?? false;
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
            'edit' => EditHonorNonEkskur::route('/{record}/edit'),
        ];
    }
}
