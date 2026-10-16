<?php

namespace App\Filament\Resources\Kelas;

use App\Enums\KategoriOrganization;
use App\Filament\Resources\Kelas\Pages\CreateKelas;
use App\Filament\Resources\Kelas\Pages\EditKelas;
use App\Filament\Resources\Kelas\Pages\ListKelas;
use App\Filament\Resources\Kelas\Pages\ViewKelas;
use App\Filament\Resources\Kelas\Schemas\KelasForm;
use App\Filament\Resources\Kelas\Schemas\KelasInfolist;
use App\Filament\Resources\Kelas\Tables\KelasTable;
use App\Models\Kelas;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use App\Utils\Database\QueryUtils;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class KelasResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $model = Kelas::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::UserCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Penjadwalan';

    protected static ?string $recordTitleAttribute = 'nama_kelas';

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = [];

        if ($record->organization?->nama_organization) {
            $details['Unit'] = $record->organization->nama_organization;
        }

        return $details;
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($user->hasRole('SUPER_ADMIN')) {
            return true;
        }

        if ($user->defaultOrganization()?->kategori === KategoriOrganization::Pendidikan) {
            return true;
        }

        return $user->organizations()
            ->where('kategori', KategoriOrganization::Pendidikan->value)
            ->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return KelasForm::configureCreate($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return KelasInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KelasTable::configure($table);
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
            'index' => ListKelas::route('/'),
            'create' => CreateKelas::route('/create'),
            'view' => ViewKelas::route('/{record}'),
            'edit' => EditKelas::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return QueryUtils::applyAccessControl(parent::getEloquentQuery());
    }
}
