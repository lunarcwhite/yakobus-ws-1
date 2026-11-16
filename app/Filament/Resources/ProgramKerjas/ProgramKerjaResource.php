<?php

namespace App\Filament\Resources\ProgramKerjas;

use App\Filament\Resources\ProgramKerjas\Pages\CreateProgramKerja;
use App\Filament\Resources\ProgramKerjas\Pages\EditProgramKerja;
use App\Filament\Resources\ProgramKerjas\Pages\ListProgramKerjas;
use App\Filament\Resources\ProgramKerjas\Pages\ViewProgramKerja;
use App\Filament\Resources\ProgramKerjas\Schemas\ProgramKerjaForm;
use App\Filament\Resources\ProgramKerjas\Schemas\ProgramKerjaInfolist;
use App\Filament\Resources\ProgramKerjas\Tables\ProgramKerjasTable;
use App\Models\ProgramKerja;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ProgramKerjaResource extends Resource
{
    use HasRecordAccessControl {
        HasRecordAccessControl::getGlobalSearchEloquentQuery as traitGetGlobalSearchEloquentQuery;
    }

    protected static bool $accessControlWithCollaboration = true;
    protected static bool $accessControlWithInvolvement = true;

    protected static ?string $model = ProgramKerja::class;

    protected static string|UnitEnum|null $navigationGroup = 'Rencana Kerja Tahunan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Briefcase;

    protected static ?int $navigationSort = 1;

    protected static ?string $pluralModelLabel = 'Project';

    protected static ?string $pluralLabel = 'Project';

    protected static ?string $recordTitleAttribute = 'nama_program_kerja';

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return static::traitGetGlobalSearchEloquentQuery()->with(['organization']);
    }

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

        return $user->hasRole([
            'SUPER_ADMIN',
            'PLH',
            'KEPALA_UNIT',
            'UNIT',
            'PIC',
            'PIC_EVENT',
            'ADMIN',
            'YAYASAN',
            'PENGURUS_YAYASAN',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return ProgramKerjaForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ProgramKerjaInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProgramKerjasTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PengajuanEventTambahanRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProgramKerjas::route('/'),
            'create' => CreateProgramKerja::route('/create'),
            'ajukan-event-tambahan' => Pages\AjukanEventTambahan::route('/{record}/ajukan-event-tambahan'),
            'view' => ViewProgramKerja::route('/{record}'),
            'view-project-report' => Pages\ViewProjectReport::route('/{record}/view-project-report'),
            'edit' => EditProgramKerja::route('/{record}/edit'),
            'reject' => Pages\RejectProgramKerja::route('/{record}/edit/reject'),
            'catatan' => Pages\CatatanExecutiveProgramKerja::route('/{record}/edit/catatan'),
        ];
    }
}
