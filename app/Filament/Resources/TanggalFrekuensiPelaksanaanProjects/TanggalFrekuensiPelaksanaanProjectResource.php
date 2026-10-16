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
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewPersiapan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewPelaksanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewLpj;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewTanggalFrekuensiPelaksanaanProject;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewPenggunaanAnggaran;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Schemas\TanggalFrekuensiPelaksanaanProjectForm;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Tables\TanggalFrekuensiPelaksanaanProjectsTable;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

use App\Filament\Support\Concerns\HasRecordAccessControl;
use UnitEnum;

class TanggalFrekuensiPelaksanaanProjectResource extends Resource
{
    use HasRecordAccessControl {
        HasRecordAccessControl::getGlobalSearchEloquentQuery as traitGetGlobalSearchEloquentQuery;
    }

    protected static ?string $accessControlRelation = 'tanggalPelaksanaanKegiatan.programKerja';
    protected static bool $accessControlWithCollaboration = true;
    protected static bool $accessControlWithInvolvement = true;

    protected static ?string $model = TanggalFrekuensiPelaksanaanProject::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Perencanaan Project';

    protected static ?int $navigationSort = 91;

    protected static ?string $navigationLabel = 'Perencanaan Berulang';

    protected static ?string $pluralModelLabel = 'Perencanaan Berulang';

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

    protected static ?string $recordTitleAttribute = null;

    public static function getRecordTitle(?Model $record): string|null
    {
        // Pastikan record tidak null sebelum memproses
        if (! $record) {
            return null;
        }

        // Parse tanggal dan ubah formatnya. Jika kosong, kembalikan string kosong.
        $tanggal = $record->tanggal_mulai
            ? Carbon::parse($record->tanggal_mulai)->translatedFormat('d M Y')
            : '-';

        return $record->tanggalPelaksanaanKegiatan?->nama_kegiatan . ' Tanggal: ' . $tanggal;
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return static::traitGetGlobalSearchEloquentQuery()->with(['tanggalPelaksanaanKegiatan']);
    }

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
        return [];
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
            'view-persiapan' => ViewPersiapan::route('/{record}/persiapan'),
            'view-pelaksanaan' => ViewPelaksanaan::route('/{record}/pelaksanaan'),
            'view-lpj' => ViewLpj::route('/{record}/lpj'),
            'view-penggunaan-anggaran' => ViewPenggunaanAnggaran::route('/{record}/penggunaan-anggaran'),
        ];
    }
}
