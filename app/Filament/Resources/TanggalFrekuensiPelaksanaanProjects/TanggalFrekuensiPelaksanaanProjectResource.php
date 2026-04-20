<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects;

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\CreateTanggalFrekuensiPelaksanaanProject;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\EditDaftarMateriFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\EditPanitiaEventFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\EditRincianKebutuhanEventFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\EditRundownEventFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\EditSdmEventFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\EditTanggalFrekuensiPelaksanaanProject;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ListTanggalFrekuensiPelaksanaanProjects;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewTanggalFrekuensiPelaksanaanProject;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Schemas\TanggalFrekuensiPelaksanaanProjectForm;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Tables\TanggalFrekuensiPelaksanaanProjectsTable;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TanggalFrekuensiPelaksanaanProjectResource extends Resource
{
    protected static ?string $model = TanggalFrekuensiPelaksanaanProject::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static bool $shouldRegisterNavigation = false;


    protected static ?string $recordTitleAttribute = 'tanggal_mulai';

    public static function form(Schema $schema): Schema
    {
        return TanggalFrekuensiPelaksanaanProjectForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TanggalFrekuensiPelaksanaanProjectsTable::configure($table);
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
            'index' => ListTanggalFrekuensiPelaksanaanProjects::route('/'),
            'create' => CreateTanggalFrekuensiPelaksanaanProject::route('/create'),
            'edit' => EditTanggalFrekuensiPelaksanaanProject::route('/{record}/edit'),
            'view' => ViewTanggalFrekuensiPelaksanaanProject::route('/{record}'),
            'editPanitia' => EditPanitiaEventFrekuensi::route('/{record}/edit/panitia'),
            'editDaftarMateri' => EditDaftarMateriFrekuensi::route('/{record}/edit/materi'),
            'editSdmNonPanitia' => EditSdmEventFrekuensi::route('/{record}/edit/sdm'),
            'editDaftarKebutuhan' => EditRincianKebutuhanEventFrekuensi::route('/{record}/edit/kebutuhan'),
            'editRundown' => EditRundownEventFrekuensi::route('/{record}/edit/rundown'),
        ];
    }
}
