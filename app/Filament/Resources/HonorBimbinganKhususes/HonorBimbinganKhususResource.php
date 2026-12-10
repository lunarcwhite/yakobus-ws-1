<?php

namespace App\Filament\Resources\HonorBimbinganKhususes;

use App\Filament\Resources\HonorBimbinganKhususes\Pages\CreateHonorBimbinganKhusus;
use App\Filament\Resources\HonorBimbinganKhususes\Pages\EditHonorBimbinganKhusus;
use App\Filament\Resources\HonorBimbinganKhususes\Pages\ListHonorBimbinganKhususes;
use App\Filament\Resources\HonorBimbinganKhususes\Pages\ViewHonorBimbinganKhusus;
use App\Filament\Resources\HonorBimbinganKhususes\Schemas\HonorBimbinganKhususForm;
use App\Filament\Resources\HonorBimbinganKhususes\Schemas\HonorBimbinganKhususInfolist;
use App\Filament\Resources\HonorBimbinganKhususes\Tables\HonorBimbinganKhususesTable;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use App\Models\HonorBimbinganKhusus;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class HonorBimbinganKhususResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $model = HonorBimbinganKhusus::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Honor';

    protected static ?string $navigationLabel = 'Honor Bimbingan Khusus';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'nama_kegiatan';

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole('SUPER_ADMIN') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return HonorBimbinganKhususForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return HonorBimbinganKhususInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HonorBimbinganKhususesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHonorBimbinganKhususes::route('/'),
            'create' => CreateHonorBimbinganKhusus::route('/create'),
            'view' => ViewHonorBimbinganKhusus::route('/{record}'),
            'edit' => EditHonorBimbinganKhusus::route('/{record}/edit'),
        ];
    }
}
