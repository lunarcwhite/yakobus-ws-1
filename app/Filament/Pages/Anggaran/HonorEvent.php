<?php

namespace App\Filament\Pages\Anggaran;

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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class HonorEvent extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;
    protected string $view = 'filament.pages.anggaran.honor-event';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Ticket;

    protected static string|UnitEnum|null $navigationGroup = 'Pengajuan Laporan Honor';

    protected static ?string $navigationLabel = 'Laporan Honor Lainnya';

    protected static ?int $navigationSort = 2;

    protected static ?string $pluralModelLabel = 'Laporan Honor Lainnya';

    protected static ?string $pluralLabel = 'Laporan Honor Lainnya';

    protected static ?string $title = 'Laporan Honor Lainnya';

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
            ->filters([
                SelectFilter::make('bulan_pelaksanaan')
                    ->label('Filter Bulan')
                    ->indicator('Bulan')
                    ->options([
                        '1' => 'Januari',
                        '2' => 'Februari',
                        '3' => 'Maret',
                        '4' => 'April',
                        '5' => 'Mei',
                        '6' => 'Juni',
                        '7' => 'Juli',
                        '8' => 'Agustus',
                        '9' => 'September',
                        '10' => 'Oktober',
                        '11' => 'November',
                        '12' => 'Desember',
                    ])
                    // ->default(now()->month + 1)
                    ->query(function ($query, array $data) {
                        if (!empty($data['value'])) {
                            $bulan = $data['value'];

                            return $query->whereHas('tanggalFrekuensiPelaksanaanProject', function ($q) use ($bulan) {
                                // Mencari project yang TANGGAL MULAI-nya ada di bulan tersebut
                                $q->whereMonth('tanggal_mulai', $bulan);

                                // ATAU: Jika "pelaksanaan" artinya project AKTIF / BERJALAN di bulan tersebut (meskipun mulainya bulan lalu), 
                                // kamu bisa pakai logika overlap (hilangkan comment di bawah dan hapus kode whereMonth di atas):
                                /*
                $q->where(function ($subQuery) use ($bulan) {
                    $subQuery->whereMonth('tanggal_mulai', '<=', $bulan)
                             ->whereMonth('tanggal_selesai', '>=', $bulan);
                });
                */
                            });
                        }

                        return $query;
                    }),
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
