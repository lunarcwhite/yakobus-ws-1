<?php

namespace App\Filament\Resources\ApprovalLpjs;

use App\Filament\Resources\ApprovalLpjs\Pages\CreateApprovalLpj;
use App\Filament\Resources\ApprovalLpjs\Pages\EditApprovalLpj;
use App\Filament\Resources\ApprovalLpjs\Pages\ListApprovalLpjs;
use App\Filament\Resources\ApprovalLpjs\Pages\ViewApprovalLpj;
use App\Filament\Resources\ApprovalLpjs\Schemas\ApprovalLpjForm;
use App\Filament\Resources\ApprovalLpjs\Schemas\ApprovalLpjInfolist;
use App\Filament\Resources\ApprovalLpjs\Tables\ApprovalLpjsTable;
use App\Models\ApprovalLpj;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ApprovalLpjResource extends Resource
{
    protected static ?string $model = ApprovalLpj::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Approval';

    protected static ?string $pluralModelLabel = 'Approval LPJ';

    protected static ?int $navigationSort = 3;

    protected static ?string $pluralLabel = 'Approval LPJ';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return ApprovalLpjForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ApprovalLpjInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ApprovalLpjsTable::configure($table);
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
            'index' => ListApprovalLpjs::route('/'),
            'create' => CreateApprovalLpj::route('/create'),
            'view' => ViewApprovalLpj::route('/{record}'),
            'edit' => EditApprovalLpj::route('/{record}/edit'),
        ];
    }
}
