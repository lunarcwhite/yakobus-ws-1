<?php

namespace App\Filament\Resources\GroupCeks;

use App\Filament\Resources\GroupCeks\Pages\CreateGroupCek;
use App\Filament\Resources\GroupCeks\Pages\EditGroupCek;
use App\Filament\Resources\GroupCeks\Pages\ListGroupCeks;
use App\Filament\Resources\GroupCeks\Schemas\GroupCekForm;
use App\Filament\Resources\GroupCeks\Tables\GroupCeksTable;
use App\Models\GroupCek;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class GroupCekResource extends Resource
{
    protected static ?string $model = GroupCek::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Tag;

    protected static string|UnitEnum|null $navigationGroup = 'Approval Pengajuan';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Cek Tunai';

    protected static ?string $pluralModelLabel = 'Cek Tunai';

    protected static ?string $recordTitleAttribute = 'no_cek';

    public static function form(Schema $schema): Schema
    {
        return GroupCekForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GroupCeksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PengajuanPencairanAnggaranRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGroupCeks::route('/'),
            'create' => CreateGroupCek::route('/create'),
            'edit' => EditGroupCek::route('/{record}/edit'),
        ];
    }
}
