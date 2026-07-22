<?php

namespace App\Filament\Pages\Anggaran;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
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
use UnitEnum;

class PengajuanAnggaran extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;
    protected string $view = 'filament.pages.anggaran.pengajuan-anggaran';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Persiapan Project';

    protected static ?string $navigationLabel = 'Pengajuan Budget Event';

    protected static ?int $navigationSort = 2;

    protected static ?string $pluralModelLabel = 'Pengajuan Budget Event';

    protected static ?string $pluralLabel = 'Pengajuan Budget Event';

    public function table(Table $table): Table
    {
        $user = auth()->user();

        $query = TanggalPelaksanaanKegiatan::with([
            'anggaranProgramKerja',
            'employee',
            'programKerja',
            'tanggalFrekuensiPelaksanaanProject'
        ])
            ->whereHas('approvalProposal', function ($q) {
                $q->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE);
            });

        if ($user?->hasRole('MANAJEMEN')) {
            QueryUtils::applyAccessControl($query, 'programKerja');
        } else {
            $query->where('id_employee', $user?->employee?->id);
        }

        $query->withSum('anggaranProgramKerja as total_budget', 'total_budget_line')
            ->withMin('tanggalFrekuensiPelaksanaanProject as tanggal_mulai', 'tanggal_mulai')
            ->withMax('tanggalFrekuensiPelaksanaanProject as tanggal_selesai', 'tanggal_selesai');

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
                TextColumn::make('tanggal_mulai')
                    ->date('d F Y')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('tanggal_selesai')
                    ->date('d F Y')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('total_budget')
                    ->alignRight()
                    ->money('IDR', locale: 'id')
                    ->label('Budget'),
                TextColumn::make('total_budget_diajukan')
                    ->getStateUsing(function ($record) {
                        $pencairan = $record->pengajuanPencairanAnggaran()->sum('total_pencairan');
                        $honor = $record->rincianHonor()->sum('jumlah_honor');
                        return $pencairan + $honor;
                    })
                    ->alignRight()
                    ->default(0)
                    ->money('IDR', locale: 'id')
                    ->label('Budget diajukan'),
                TextColumn::make('sisa_budget')
                    ->getStateUsing(function ($record) {
                        $total = $record->anggaranProgramKerja()->sum('total_budget_line');
                        $pencairan = $record->pengajuanPencairanAnggaran()->sum('total_pencairan');
                        $honor = $record->rincianHonor()->sum('jumlah_honor');
                        return $total - $pencairan - $honor;
                    })
                    ->alignRight()
                    ->default(0)
                    ->money('IDR', locale: 'id')
                    ->label('Sisa budget'),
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
                Action::make('view_submissions')
                    ->label('Buat Pengajuan')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->url(fn($record) => TanggalPelaksanaanKegiatanResource::getUrl('view-pencairan', [
                        'record' => $record->id
                    ])),
            ])
            ->defaultSort('tanggal_mulai_kegiatan', 'asc');
    }
}
