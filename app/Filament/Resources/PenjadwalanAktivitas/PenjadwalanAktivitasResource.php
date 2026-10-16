<?php

namespace App\Filament\Resources\PenjadwalanAktivitas;

use App\Filament\Resources\PenjadwalanAktivitas\Pages\CreatePenjadwalanAktivitas;
use App\Filament\Resources\PenjadwalanAktivitas\Pages\EditPenjadwalanAktivitas;
use App\Filament\Resources\PenjadwalanAktivitas\Pages\ListPenjadwalanAktivitas;
use App\Filament\Resources\PenjadwalanAktivitas\Schemas\PenjadwalanAktivitasForm;
use App\Filament\Resources\PenjadwalanAktivitas\Tables\PenjadwalanAktivitasTable;
use App\Models\PenjadwalanAktivitas;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use UnitEnum;

class PenjadwalanAktivitasResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'programKerja';
    protected static bool $accessControlWithCollaboration = true;

    protected static ?string $model = PenjadwalanAktivitas::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Penjadwalan';

    protected static ?int $navigationSort = 2;

    protected static ?string $pluralModelLabel = 'Event';

    protected static ?string $pluralLabel = 'Event';

    // protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return PenjadwalanAktivitasForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PenjadwalanAktivitasTable::configure($table);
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
            'index' => ListPenjadwalanAktivitas::route('/'),
            'create' => CreatePenjadwalanAktivitas::route('/create'),
            'edit' => EditPenjadwalanAktivitas::route('/{record}/edit'),
        ];
    }
}
