<?php

namespace App\Filament\Resources\Organizations;

use App\Filament\Resources\Organizations\Pages\CreateOrganization;
use App\Filament\Resources\Organizations\Pages\EditOrganization;
use App\Filament\Resources\Organizations\Pages\ListOrganizations;
use App\Filament\Resources\Organizations\Schemas\OrganizationForm;
use App\Filament\Resources\Organizations\Tables\OrganizationsTable;
use App\Models\Organization;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

use App\Filament\Resources\Organizations\Pages\ViewOrganization;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\IconEntry;

class OrganizationResource extends Resource
{
    protected static ?string $model = Organization::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Kelola Master Data';

    protected static ?string $pluralModelLabel = 'Unit/division';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'nama_organization';

    public static function form(Schema $schema): Schema
    {
        return OrganizationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrganizationsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                \Filament\Schemas\Components\Section::make('Informasi Unit / Division')
                    ->schema([
                        \Filament\Schemas\Components\Grid::make(2)
                            ->schema([
                                TextEntry::make('nama_organization_full')
                                    ->label('Full Name / Nama Lengkap Unit')
                                    ->placeholder('-'),
                                TextEntry::make('nama_organization')
                                    ->label('Nama Singkatan Unit'),
                                TextEntry::make('kategori')
                                    ->label('Kategori Unit')
                                    ->badge()
                                    ->color('info'),
                                TextEntry::make('anggaran_awal')
                                    ->label('Budget Awal')
                                    ->money('IDR'),
                                TextEntry::make('anggaran_organization')
                                    ->label('Budget Baseline')
                                    ->money('IDR'),
                                TextEntry::make('jumlah_siswa')
                                    ->label('Jumlah Siswa')
                                    ->placeholder('-'),
                                TextEntry::make('anggaran_per_siswa')
                                    ->label('Budget Per Siswa')
                                    ->money('IDR')
                                    ->placeholder('-'),
                                IconEntry::make('is_active')
                                    ->label('Status Aktif')
                                    ->boolean(),
                            ]),
                    ]),
                \Filament\Schemas\Components\Section::make('Kepala Unit')
                    ->schema([
                        TextEntry::make('kepalaUnit.employee.nama')
                            ->label('Nama Kepala Unit')
                            ->placeholder('Belum diset'),
                    ])
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrganizations::route('/'),
            'create' => CreateOrganization::route('/create'),
            'view' => ViewOrganization::route('/{record}'),
            'edit' => EditOrganization::route('/{record}/edit'),
        ];
    }
}
