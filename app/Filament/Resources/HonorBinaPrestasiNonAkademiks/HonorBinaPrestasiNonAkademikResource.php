<?php

namespace App\Filament\Resources\HonorBinaPrestasiNonAkademiks;

use App\Filament\Resources\HonorBinaPrestasiNonAkademiks\Pages\CreateHonorBinaPrestasiNonAkademik;
use App\Filament\Resources\HonorBinaPrestasiNonAkademiks\Pages\EditHonorBinaPrestasiNonAkademik;
use App\Filament\Resources\HonorBinaPrestasiNonAkademiks\Pages\ListHonorBinaPrestasiNonAkademiks;
use App\Filament\Resources\HonorBinaPrestasiNonAkademiks\Pages\ViewHonorBinaPrestasiNonAkademik;
use App\Filament\Resources\HonorBinaPrestasiNonAkademiks\Schemas\HonorBinaPrestasiNonAkademikForm;
use App\Filament\Resources\HonorBinaPrestasiNonAkademiks\Schemas\HonorBinaPrestasiNonAkademikInfolist;
use App\Filament\Resources\HonorBinaPrestasiNonAkademiks\Tables\HonorBinaPrestasiNonAkademiksTable;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class HonorBinaPrestasiNonAkademikResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $model = HonorBinaPrestasiNonAkademik::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Trophy;

    protected static string|UnitEnum|null $navigationGroup = 'Honor';

    protected static ?string $navigationLabel = 'Honor BP Non-Akademik';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'nama_kegiatan';

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole('SUPER_ADMIN') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return HonorBinaPrestasiNonAkademikForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return HonorBinaPrestasiNonAkademikInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HonorBinaPrestasiNonAkademiksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHonorBinaPrestasiNonAkademiks::route('/'),
            'create' => CreateHonorBinaPrestasiNonAkademik::route('/create'),
            'view' => ViewHonorBinaPrestasiNonAkademik::route('/{record}'),
            'edit' => EditHonorBinaPrestasiNonAkademik::route('/{record}/edit'),
        ];
    }
}
