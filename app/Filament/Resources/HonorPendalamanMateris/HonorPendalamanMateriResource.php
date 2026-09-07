<?php

namespace App\Filament\Resources\HonorPendalamanMateris;

use App\Filament\Resources\HonorPendalamanMateris\Pages\CreateHonorPendalamanMateri;
use App\Filament\Resources\HonorPendalamanMateris\Pages\EditHonorPendalamanMateri;
use App\Filament\Resources\HonorPendalamanMateris\Pages\ListHonorPendalamanMateris;
use App\Filament\Resources\HonorPendalamanMateris\Pages\ViewHonorPendalamanMateri;
use App\Filament\Resources\HonorPendalamanMateris\Schemas\HonorPendalamanMateriForm;
use App\Filament\Resources\HonorPendalamanMateris\Schemas\HonorPendalamanMateriInfolist;
use App\Filament\Resources\HonorPendalamanMateris\Tables\HonorPendalamanMaterisTable;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use App\Models\HonorPendalamanMateri;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class HonorPendalamanMateriResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $model = HonorPendalamanMateri::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Honor';

    protected static ?string $navigationLabel = 'Honor Pendalaman Materi';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'nama_kegiatan';

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole('SUPER_ADMIN') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return HonorPendalamanMateriForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return HonorPendalamanMateriInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HonorPendalamanMaterisTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHonorPendalamanMateris::route('/'),
            'create' => CreateHonorPendalamanMateri::route('/create'),
            'view' => ViewHonorPendalamanMateri::route('/{record}'),
            'edit' => EditHonorPendalamanMateri::route('/{record}/edit'),
        ];
    }
}
