<?php

namespace App\Filament\Resources\Defisits;

use App\Filament\Resources\Defisits\Pages\CreateDefisit;
use App\Filament\Resources\Defisits\Pages\EditDefisit;
use App\Filament\Resources\Defisits\Pages\ListDefisits;
use App\Filament\Resources\Defisits\Pages\ViewDefisit;
use App\Filament\Resources\Defisits\Schemas\DefisitForm;
use App\Filament\Resources\Defisits\Schemas\DefisitInfolist;
use App\Filament\Resources\Defisits\Tables\DefisitsTable;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use App\Models\Defisit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DefisitResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja';

    protected static ?string $model = Defisit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Banknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Pengeluaran Budget';

    protected static ?int $navigationSort = 1;


    protected static ?string $pluralModelLabel = 'Defisit';

    protected static ?string $pluralLabel = 'Defisit';

    public static function form(Schema $schema): Schema
    {
        return DefisitForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DefisitInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DefisitsTable::configure($table);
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
            'index' => ListDefisits::route('/'),
            'create' => CreateDefisit::route('/create'),
            'view' => ViewDefisit::route('/{record}'),
            'edit' => EditDefisit::route('/{record}/edit'),
        ];
    }
}
