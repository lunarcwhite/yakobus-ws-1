<?php

namespace App\Filament\Resources\RekapHonorPerOrangs;

use App\Filament\Resources\RekapHonorPerOrangs\Pages\CreateRekapHonorPerOrang;
use App\Filament\Resources\RekapHonorPerOrangs\Pages\EditRekapHonorPerOrang;
use App\Filament\Resources\RekapHonorPerOrangs\Pages\ListRekapHonorPerOrangs;
use App\Filament\Resources\RekapHonorPerOrangs\Schemas\RekapHonorPerOrangForm;
use App\Filament\Resources\RekapHonorPerOrangs\Tables\RekapHonorPerOrangsTable;
use App\Models\RekapHonorPerOrang;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RekapHonorPerOrangResource extends Resource
{
    protected static ?string $model = RekapHonorPerOrang::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Report Approval';

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationLabel = 'Honor Recap per Person';

    protected static ?string $pluralModelLabel = 'Honor Recap per Person';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return RekapHonorPerOrangForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RekapHonorPerOrangsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PengajuanHonorRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRekapHonorPerOrangs::route('/'),
            'create' => CreateRekapHonorPerOrang::route('/create'),
            'edit' => EditRekapHonorPerOrang::route('/{record}/edit'),
        ];
    }
}
