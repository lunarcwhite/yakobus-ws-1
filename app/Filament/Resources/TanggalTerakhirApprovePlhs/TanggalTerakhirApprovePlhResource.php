<?php

namespace App\Filament\Resources\TanggalTerakhirApprovePlhs;

use App\Filament\Resources\TanggalTerakhirApprovePlhs\Pages\CreateTanggalTerakhirApprovePlh;
use App\Filament\Resources\TanggalTerakhirApprovePlhs\Pages\EditTanggalTerakhirApprovePlh;
use App\Filament\Resources\TanggalTerakhirApprovePlhs\Pages\ListTanggalTerakhirApprovePlhs;
use App\Filament\Resources\TanggalTerakhirApprovePlhs\Schemas\TanggalTerakhirApprovePlhForm;
use App\Filament\Resources\TanggalTerakhirApprovePlhs\Tables\TanggalTerakhirApprovePlhsTable;
use App\Models\TanggalTerakhirApprovalPlh;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TanggalTerakhirApprovePlhResource extends Resource
{
    protected static ?string $model = TanggalTerakhirApprovalPlh::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Cog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Lainnya';

    protected static ?string $pluralModelLabel = 'Tanggal Terakhir Approval PLH';

    protected static ?string $pluralLabel = 'Tanggal Terakhir Approval PLH';

    public static function form(Schema $schema): Schema
    {
        return TanggalTerakhirApprovePlhForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TanggalTerakhirApprovePlhsTable::configure($table);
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
            'index' => ListTanggalTerakhirApprovePlhs::route('/'),
            // 'create' => CreateTanggalTerakhirApprovePlh::route('/create'),
            // 'edit' => EditTanggalTerakhirApprovePlh::route('/{record}/edit'),
        ];
    }
}
