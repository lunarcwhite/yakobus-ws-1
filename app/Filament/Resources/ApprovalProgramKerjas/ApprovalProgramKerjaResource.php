<?php

namespace App\Filament\Resources\ApprovalProgramKerjas;

use App\Enums\StatusApproval;
use App\Filament\Resources\ApprovalProgramKerjas\Pages\CreateApprovalProgramKerja;
use App\Filament\Resources\ApprovalProgramKerjas\Pages\EditApprovalProgramKerja;
use App\Filament\Resources\ApprovalProgramKerjas\Pages\ListApprovalProgramKerjas;
use App\Filament\Resources\ApprovalProgramKerjas\Pages\ViewApprovalProgramKerja;
use App\Filament\Resources\ApprovalProgramKerjas\Schemas\ApprovalProgramKerjaForm;
use App\Filament\Resources\ApprovalProgramKerjas\Schemas\ApprovalProgramKerjaInfolist;
use App\Filament\Resources\ApprovalProgramKerjas\Tables\ApprovalProgramKerjasTable;
use App\Models\ProgramKerja;
use App\Models\RevisiProgramKerja;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ApprovalProgramKerjaResource extends Resource
{
    protected static ?string $model = RevisiProgramKerja::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Approval RKT';

    protected static ?string $pluralModelLabel = 'Project Approval';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();

        if (! $user || ! $user->organizationId()) {
            return null;
        }

        $count = ProgramKerja::whereIn('id_organization', $user->organizationIds())
            ->where('status_approval', StatusApproval::DIAJUKAN)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total project yang butuh di Approve';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::checkIfKepalaUnit();
    }

    protected static ?string $pluralLabel = 'Approval project';

    public static function form(Schema $schema): Schema
    {
        return ApprovalProgramKerjaForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ApprovalProgramKerjaInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ApprovalProgramKerjasTable::configure($table);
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
            'index' => ListApprovalProgramKerjas::route('/'),
            // 'create' => CreateApprovalProgramKerja::route('/create'),
            // 'view' => ViewApprovalProgramKerja::route('/{record}'),
            // 'edit' => EditApprovalProgramKerja::route('/{record}/edit'),
        ];
    }

    public static function checkIfKepalaUnit()
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }

        if ($user->hasRole('UNIT')) {
            return false;
        }
        if ($user->hasRole('KEPALA_UNIT')) {
            return true;
        }
        if ($user->hasRole('PLH')) {
            return false;
        }

        return true;
    }
}
