<?php

namespace App\Filament\Resources\ApprovalProposals;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\ApprovalProposals\Pages\CreateApprovalProposal;
use App\Filament\Resources\ApprovalProposals\Pages\EditApprovalProposal;
use App\Filament\Resources\ApprovalProposals\Pages\ListApprovalProposals;
use App\Filament\Resources\ApprovalProposals\Pages\ViewApprovalProposal;
use App\Filament\Resources\ApprovalProposals\Schemas\ApprovalProposalForm;
use App\Filament\Resources\ApprovalProposals\Schemas\ApprovalProposalInfolist;
use App\Filament\Resources\ApprovalProposals\Tables\ApprovalProposalsTable;
use App\Models\ApprovalProposal;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Override;
use UnitEnum;

class ApprovalProposalResource extends Resource
{
    protected static ?string $model = ApprovalProposal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Approval Proposal';

    // protected static ?string $recordTitleAttribute = 'tanggalPelaksanaanKegiatan.nama_kegiatan';

    protected static ?int $navigationSort = 1;

    protected static ?string $pluralModelLabel = 'Event approval & pengajuan';

    protected static ?string $pluralLabel = 'Event approval & pengajuan';

    #[Override]
    public static function shouldRegisterNavigation(): bool
    {
        return Auth::user()->hasRole(['KEPALA_UNIT', 'SUPER_ADMIN']);
    }

    protected static ?string $memoizedBadge = null;
    protected static bool $badgeCalculated = false;

    public static function getNavigationBadge(): ?string
    {
        if (static::$badgeCalculated) {
            return static::$memoizedBadge;
        }

        static::$badgeCalculated = true;
        $user = auth()->user();

        if (! $user || empty($user->organizationIds())) {
            return static::$memoizedBadge = null;
        }

        $count = ApprovalProposal::where('status_approved', StatusApprovalProposal::DIAJUKAN)
            ->whereHas('programKerja', function ($query) use ($user) {
                $query->whereIn('id_organization', $user->organizationIds());
            })->count();

        return static::$memoizedBadge = ($count > 0 ? (string) $count : null);
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total proposal event yang diajukan';
    }

    public static function form(Schema $schema): Schema
    {
        return ApprovalProposalForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ApprovalProposalInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ApprovalProposalsTable::configure($table);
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
            'index' => ListApprovalProposals::route('/'),
            'create' => CreateApprovalProposal::route('/create'),
            'view' => ViewApprovalProposal::route('/{record}'),
            'edit' => EditApprovalProposal::route('/{record}/edit'),
        ];
    }
}
