<?php

namespace App\Filament\Resources\HonorBinaPrestasiAkademiks;

use App\Filament\Resources\HonorBinaPrestasiAkademiks\Pages\CreateHonorBinaPrestasiAkademik;
use App\Filament\Resources\HonorBinaPrestasiAkademiks\Pages\EditHonorBinaPrestasiAkademik;
use App\Filament\Resources\HonorBinaPrestasiAkademiks\Pages\ListHonorBinaPrestasiAkademiks;
use App\Filament\Resources\HonorBinaPrestasiAkademiks\Pages\ViewHonorBinaPrestasiAkademik;
use App\Filament\Resources\HonorBinaPrestasiAkademiks\Schemas\HonorBinaPrestasiAkademikForm;
use App\Filament\Resources\HonorBinaPrestasiAkademiks\Schemas\HonorBinaPrestasiAkademikInfolist;
use App\Filament\Resources\HonorBinaPrestasiAkademiks\Tables\HonorBinaPrestasiAkademiksTable;
use App\Models\HonorBinaPrestasiAkademik;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class HonorBinaPrestasiAkademikResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $model = HonorBinaPrestasiAkademik::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::AcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Honor';

    protected static ?string $navigationLabel = 'Honor BP Akademik';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'nama_kegiatan';

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole('SUPER_ADMIN') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return HonorBinaPrestasiAkademikForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return HonorBinaPrestasiAkademikInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HonorBinaPrestasiAkademiksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHonorBinaPrestasiAkademiks::route('/'),
            'create' => CreateHonorBinaPrestasiAkademik::route('/create'),
            'view' => ViewHonorBinaPrestasiAkademik::route('/{record}'),
            'edit' => EditHonorBinaPrestasiAkademik::route('/{record}/edit'),
        ];
    }
}
