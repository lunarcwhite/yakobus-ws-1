<?php

namespace App\Filament\Pages\Event;

use App\Enums\StatusApprovalProposal;
use App\Models\TanggalPelaksanaanKegiatan;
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
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use Filament\Tables\Grouping\Group;

class TabelPenggunaanAnggaran extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;
    protected string $view = 'filament.pages.event.tabel-penggunaan-anggaran';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Pelaksanaan Project';

    protected static ?string $navigationLabel = 'Penggunaan Budget';

    protected static ?int $navigationSort = 2;

    protected static ?string $pluralModelLabel = 'Penggunaan Budget';

    protected static ?string $pluralLabel = 'Penggunaan Budget';

    protected static ?string $title = 'Penggunaan Budget';

    // ponytail: alur Penggunaan Budget sudah digantikan Realisasi Anggaran di LPJ. Page tetap ada (archive), hanya disembunyikan dari sidebar. Hapus class saat model benar-benar dipensiunkan.
    protected static bool $shouldRegisterNavigation = false;

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $query = TanggalPelaksanaanKegiatan::with([
            'anggaranProgramKerja',
            'employee',
            'programKerja',
        ])
            ->whereHas('approvalProposal', function ($q) {
                $q->whereIn('status_approved', StatusApprovalProposal::readyForPersiapan());
            });

        if ($user && $user->hasActiveRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN'])) {
            // Privileged roles can view all events
        } elseif ($user?->employee?->id) {
            $query->where('id_employee', $user->employee->id);
        } else {
            $query->whereRaw('1 = 0');
        }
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
                TextColumn::make('employee.nama')
                    ->label('PIC'),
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
                TextColumn::make('jadwal_pelaksanaan')
                    ->label('Tanggal Frekuensi Pelaksanaan')
                    ->state(fn($record) => DisplayJadwalPelaksanaan::fetch($record))
                    ->color(fn($record) => DisplayJadwalPelaksanaan::getColor($record))
                    ->tooltip(fn($record) => DisplayJadwalPelaksanaan::getTooltip($record))
                    ->bulleted()
                    ->listWithLineBreaks(),
                TextColumn::make('total_budget')
                    ->getStateUsing(function (Model $record) {
                        return $record->anggaranProgramKerja()->sum('total_budget_line');
                    })
                    ->money('IDR', locale: 'id')
                    ->label('Budget'),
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
                Action::make('lihat_penggunaan_anggaran')
                    ->label('Lihat Tanggal Pelaksanaan')
                    ->icon('heroicon-o-list-bullet')
                    ->url(fn(Model $record): string => ListFrekuensiPenggunaanAnggaran::getUrl(['record' => $record->id]))
                    ->button()
            ])
            ->defaultSort('tanggal_mulai_kegiatan', 'asc');
    }
}
