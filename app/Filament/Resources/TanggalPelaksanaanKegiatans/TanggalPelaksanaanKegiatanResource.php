<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\CreateTanggalPelaksanaanKegiatan;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\EditDaftarKebutuhan;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\EditDaftarMateriEvent;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\EditJoinedTanggalPelaksanaanKegiatan;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\EditPanitiaEvent;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\EditSdmNonPanitiaEvent;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\EditTanggalPelaksanaanKegiatan;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\EditTujuanEvent;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ListTanggalPelaksanaanKegiatans;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewHonor;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewJoinedTanggalPelaksanaanKegiatan;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewTanggalPelaksanaanKegiatan;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\EditPesertaEvent;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\EditRundownEvent;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewPencairan;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewProjectManajemen;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Schemas\TanggalPelaksanaanKegiatanForm;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables\TanggalPelaksanaanKegiatansTable;
use App\Models\TanggalPelaksanaanKegiatan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class TanggalPelaksanaanKegiatanResource extends Resource
{
    use HasRecordAccessControl {
        HasRecordAccessControl::getGlobalSearchEloquentQuery as traitGetGlobalSearchEloquentQuery;
    }

    protected static ?string $accessControlRelation = 'programKerja';
    protected static bool $accessControlWithCollaboration = true;
    protected static bool $accessControlWithInvolvement = true;

    protected static ?string $model = TanggalPelaksanaanKegiatan::class;

    protected static ?string $recordTitleAttribute = 'nama_kegiatan';

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return static::traitGetGlobalSearchEloquentQuery()->with(['programKerja.organization']);
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = [];

        if ($record->programKerja?->organization?->nama_organization) {
            $details['Unit'] = $record->programKerja->organization->nama_organization;
        }

        if ($record->programKerja?->nama_program_kerja) {
            $details['Project'] = $record->programKerja->nama_program_kerja;
        }

        return $details;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Perencanaan Project';

    protected static ?int $navigationSort = 90;

    protected static ?string $navigationLabel = 'Perencanaan Event';

    protected static ?string $pluralModelLabel = 'Perencanaan Event';

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole([
            'PIC',
            'PIC_EVENT',
            'MANAJEMEN',
            'SUPER_ADMIN',
            'PLH',
            'KEPALA_UNIT',
            'UNIT',
            'YAYASAN',
            'PENGURUS_YAYASAN',
        ]) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return TanggalPelaksanaanKegiatanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TanggalPelaksanaanKegiatansTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            // LinimasaProgramKerjaRelationManager::class
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTanggalPelaksanaanKegiatans::route('/'),
            'create' => CreateTanggalPelaksanaanKegiatan::route('/create'),
            'edit' => EditTanggalPelaksanaanKegiatan::route('/{record}/edit'),
            'view' => ViewTanggalPelaksanaanKegiatan::route('/{record}'),
            'editJoined' => EditJoinedTanggalPelaksanaanKegiatan::route('/{record}/editJoined'),
            'viewJoined' => ViewJoinedTanggalPelaksanaanKegiatan::route('/{record}/joined'),
            'editTujuan' => EditTujuanEvent::route('/{record}/edit/tujuan'),
            'editPanitia' => EditPanitiaEvent::route('/{record}/edit/panitia'),
            'editDaftarMateri' => EditDaftarMateriEvent::route('/{record}/edit/materi'),
            'editSdmNonPanitia' => EditSdmNonPanitiaEvent::route('/{record}/edit/sdmNonPanitia'),
            'editPeserta' => EditPesertaEvent::route('/{record}/edit/editPeserta'),
            'editDaftarKebutuhan' => EditDaftarKebutuhan::route('/{record}/edit/kebutuhan'),
            'editRundown' => EditRundownEvent::route('/{record}/edit/rundown'),
            'view-pencairan' => ViewPencairan::route('/{record}/pencairan'),
            'view-honor' => ViewHonor::route('/{record}/honor'),
            'view-project-manajemen' => ViewProjectManajemen::route('/{record}/project-manajemen'),
        ];
    }
}
