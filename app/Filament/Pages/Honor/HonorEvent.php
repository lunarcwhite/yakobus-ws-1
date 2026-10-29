<?php

namespace App\Filament\Pages\Honor;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\KategoriItemAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Database\QueryUtils;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use App\Filament\Filters\BulanSelectFilter;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class HonorEvent extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;
    protected string $view = 'filament.pages.honor.honor-event';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Ticket;

    protected static string|UnitEnum|null $navigationGroup = 'Pengajuan Laporan Honor';

    protected static ?string $navigationLabel = 'Laporan Honor';

    protected static ?int $navigationSort = 2;

    protected static ?string $pluralModelLabel = 'Laporan Honor';

    protected static ?string $pluralLabel = 'Laporan Honor';

    protected static ?string $title = 'Laporan Honor';

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            ...parent::getHeaderActions(),
        ];
    }

    public static function table(Table $table): Table
    {
        $kategoriHonor = KategoriItemAnggaran::where(
            'nama_kategori_item_anggaran',
            'Honorarium Kegiatan'
        )->value('id');
        $query = TanggalPelaksanaanKegiatan::with([
            'employee',
            'programKerja',
        ])
            ->withSum([
                'anggaranProgramKerja as total_honor' => function ($q) use ($kategoriHonor) {
                    $q->whereHas('itemAnggaran', function ($sub) use ($kategoriHonor) {
                        $sub->where('kategori_item_anggaran_id', $kategoriHonor);
                    });
                }
            ], 'total_budget_line')
            ->withSum('rincianHonor as total_honor_terpakai', 'jumlah_honor')
            ->whereHas('approvalProposal', function ($q) {
                $q->whereIn('status_approved', StatusApprovalProposal::readyForPersiapan());
            });
        QueryUtils::applyAccessControl($query, 'programKerja');
        return $table
            ->query($query)
            ->striped()
            ->groups([
                Group::make('programKerja.nama_program_kerja')
                    ->label('Project')
                    ->collapsible(),
            ])
            ->defaultGroup('programKerja.nama_program_kerja')
            ->columns([
                TextColumn::make('nama_kegiatan')
                    ->label('Event')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggal_mulai_kegiatan')
                    ->date('d F Y')
                    ->alignCenter()
                    ->label('Tanggal mulai')
                    ->sortable(),
                TextColumn::make('tanggal_selesai_kegiatan')
                    ->date('d F Y')
                    ->alignCenter()
                    ->label('Tanggal selesai')
                    ->sortable(),
                TextColumn::make('employee.nama')
                    ->label('PIC'),
                TextColumn::make('jadwal_pelaksanaan')
                    ->label('Tanggal Frekuensi Pelaksanaan')
                    ->state(fn($record) => DisplayJadwalPelaksanaan::fetch($record))
                    ->color(fn($record) => DisplayJadwalPelaksanaan::getColor($record))
                    ->tooltip(fn($record) => DisplayJadwalPelaksanaan::getTooltip($record))
                    ->bulleted()
                    ->listWithLineBreaks(),
                TextColumn::make('total_honor')
                    ->money('IDR', locale: 'id')
                    ->label('Budget Honor'),

                TextColumn::make('total_honor_terpakai')
                    ->money('IDR', locale: 'id')
                    ->label('Honor Dilaporkan')
                    ->color('warning')
                    ->state(function ($record) use ($kategoriHonor) {
                        $terpakaiHonor = $record->total_honor_terpakai ?? 0;
                        $terpakaiPencairan = \App\Models\RincianItemPencairanAnggaran::whereIn(
                            'id_anggaran',
                            $record->anggaranProgramKerja()
                                ->whereRelation('itemAnggaran', 'kategori_item_anggaran_id', $kategoriHonor)
                                ->pluck('id')
                        )->sum('jumlah_pengajuan');
                        return $terpakaiHonor + $terpakaiPencairan;
                    }),

                TextColumn::make('sisa_budget_honor')
                    ->label('Sisa Budget')
                    ->money('IDR', locale: 'id')
                    ->color('success')
                    ->state(function ($record) use ($kategoriHonor) {
                        $totalHonor = $record->total_honor ?? 0;
                        $terpakaiHonor = $record->rincianHonor()->sum('jumlah_honor');
                        $terpakaiPencairan = \App\Models\RincianItemPencairanAnggaran::whereIn(
                            'id_anggaran',
                            $record->anggaranProgramKerja()
                                ->whereRelation('itemAnggaran', 'kategori_item_anggaran_id', $kategoriHonor)
                                ->pluck('id')
                        )->sum('jumlah_pengajuan');
                        return max(0, $totalHonor - $terpakaiHonor - $terpakaiPencairan);
                    }),
            ])
            ->tap(fn(Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'nama_kegiatan',
                    'employee.nama',
                    'jadwal_pelaksanaan',
                ],
                optionalColumns: [
                    'employee.nama',
                    'tanggal_mulai_kegiatan',
                    'tanggal_selesai_kegiatan',
                ],
            ))
            ->filters([
                BulanSelectFilter::make('bulan_pelaksanaan')
                    ->forEventSchedule(),
            ])
            ->recordActions([
                Action::make('lihat_persiapan')
                    ->label('Buat Laporan Honor')
                    ->icon('heroicon-o-list-bullet')
                    ->url(fn($record) => TanggalPelaksanaanKegiatanResource::getUrl('view-honor', [
                        'record' => $record->id
                    ]))
                    ->button()
            ])
            ->defaultSort('tanggal_mulai_kegiatan', 'asc');
    }
}
