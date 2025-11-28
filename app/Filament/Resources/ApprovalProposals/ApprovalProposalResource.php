<?php

namespace App\Filament\Resources\ApprovalProposals;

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
use UnitEnum;

class ApprovalProposalResource extends Resource
{
    protected static ?string $model = ApprovalProposal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Approval';
    
    protected static ?int $navigationSort = 2;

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
