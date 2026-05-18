<?php

namespace App\Filament\Resources\ApprovalProgramKerjaPLHS;

use App\Filament\Resources\ApprovalProgramKerjaPLHS\Pages\CreateApprovalProgramKerjaPLH;
use App\Filament\Resources\ApprovalProgramKerjaPLHS\Pages\EditApprovalProgramKerjaPLH;
use App\Filament\Resources\ApprovalProgramKerjaPLHS\Pages\ListApprovalProgramKerjaPLHS;
use App\Filament\Resources\ApprovalProgramKerjaPLHS\Schemas\ApprovalProgramKerjaPLHForm;
use App\Filament\Resources\ApprovalProgramKerjaPLHS\Tables\ApprovalProgramKerjaPLHSTable;
use App\Models\ApprovalProgramKerjaUnit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ApprovalProgramKerjaPLHResource extends Resource
{
    protected static ?string $model = ApprovalProgramKerjaUnit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Approval RKT';

    protected static ?string $pluralModelLabel = 'Unit/Division Projects Approval';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return ApprovalProgramKerjaPLHForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ApprovalProgramKerjaPLHSTable::configure($table);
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
            'index' => ListApprovalProgramKerjaPLHS::route('/'),
            // 'create' => CreateApprovalProgramKerjaPLH::route('/create'),
            // 'edit' => EditApprovalProgramKerjaPLH::route('/{record}/edit'),
        ];
    }
}
