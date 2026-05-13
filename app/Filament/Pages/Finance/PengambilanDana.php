<?php

namespace App\Filament\Pages\Finance;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\AktorPanitiaProgramKerja;
use App\Models\PengajuanPencairanAnggaran;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PengambilanDana extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Pengambilan Dana';

    protected static ?string $title = 'Pengambilan Dana';

    protected static string|UnitEnum|null $navigationGroup = 'Approval Pengajuan';

    protected string $view = 'filament.pages.finance.pengambilan-dana';

    protected static ?int $navigationSort = 3;

    protected static ?string $pluralModelName = 'Pengambilan Dana';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                PengajuanPencairanAnggaran::query()
                    ->where('jenis_pencairan_anggaran', 'Cash')
                    ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
            )
            ->modifyQueryUsing(function (Builder $query) {
                $query->with([
                    'tanggalPelaksanaanKegiatan.programKerja.organization',
                    'tanggalPelaksanaanKegiatan.employee',
                    'tanggalFrekuensiPelaksanaanProject',
                    'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran'
                ]);
            })
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->searchable()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Nama project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama event')
                    ->searchable()
                    ->description(function ($record) {
                        return $record->tanggalFrekuensiPelaksanaanProject->nama_sub_kegiatan ?? null;
                    })
                    ->sortable(),
                TextColumn::make('tanggal_dibutuhkan')
                    ->label('Tanggal dibutuhkan')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
                    ->alignStart()
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->label('Budget item'),
                TextColumn::make('total_pencairan')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->label('Jumlah yang diperlukan'),
            ])
            ->filters([
                SelectFilter::make('id_group_cek')
                    ->relationship('groupCek', 'no_cek')
                    ->label('Nomor Cek'),
                SelectFilter::make('organization')
                    ->label('Unit/Division')
                    ->relationship('tanggalPelaksanaanKegiatan.programKerja.organization', 'nama_organization')
                    ->preload(),
                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options([
                        '01' => 'Januari',
                        '02' => 'Februari',
                        '03' => 'Maret',
                        '04' => 'April',
                        '05' => 'Mei',
                        '06' => 'Juni',
                        '07' => 'Juli',
                        '08' => 'Agustus',
                        '09' => 'September',
                        '10' => 'Oktober',
                        '11' => 'November',
                        '12' => 'Desember',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['value'])) {
                            $query->whereMonth('tanggal_dibutuhkan', $data['value']);
                        }
                    }),
            ])
            ->groups([
                Group::make('groupCek.no_cek')
                    ->label('Nomor Cek'),
            ])
            ->defaultGroup('groupCek.no_cek')
            ->recordActions([
                Action::make('pengambilanDana')
                    ->label('Pengambilan Dana')
                    ->icon('heroicon-o-banknotes')
                    ->color('info')
                    ->modalHeading('Input Pengambilan Dana')
                    // Menggunakan mountUsing lebih stabil daripada fillForm untuk logika kompleks
                    ->mountUsing(function ($form, PengajuanPencairanAnggaran $record) {
                        $record->refresh();
                        $existingData = $record->pengajuanAnggaranDiambil;

                        $form->fill([
                            'tanggal_diambil' => $existingData?->tanggal_diambil ?? now(),
                            'no_kwitansi' => $existingData?->no_kwitansi,
                            'keterangan' => $existingData?->keterangan,

                            // Logika Default:
                            // 1. Ambil dari database jika sudah pernah diinput (existingData)
                            // 2. Jika NULL (baru pertama kali), ambil dari relasi employee
                            'nama_yang_mengambil' => $existingData?->nama_yang_mengambil
                                ?? $record->tanggalPelaksanaanKegiatan?->employee?->nama,
                        ]);
                    })
                    ->schema([
                        DatePicker::make('tanggal_diambil')
                            ->required()
                            ->displayFormat('d M Y')
                            ->native(false),
                        Select::make('nama_yang_mengambil')
                            ->label('Nama Yang Mengambil')
                            ->options(function (PengajuanPencairanAnggaran $record) {
                                // 1. Ambil semua panitia/aktor
                                $options = AktorPanitiaProgramKerja::query()
                                    ->whereHas('panitiaProgramKerja', function ($q) use ($record) {
                                        $q->where('id_tanggal_pelaksanaan_kegiatan', $record->id_tanggal_pelaksanaan_kegiatan);
                                    })
                                    ->with('employee')
                                    ->get()
                                    ->pluck('employee.nama', 'employee.nama')
                                    ->toArray();

                                // 2. Ambil nama default dari employee kegiatan
                                $defaultName = $record->tanggalPelaksanaanKegiatan?->employee?->nama;

                                // 3. Jika nama default tidak ada di dalam list panitia, masukkan secara manual
                                // agar tidak terkena validasi "invalid"
                                if ($defaultName && !isset($options[$defaultName])) {
                                    $options[$defaultName] = $defaultName;
                                }

                                return $options;
                            })
                            ->preload()
                            ->required()
                            ->searchable(),

                        TextInput::make('no_kwitansi')
                            ->label('Nomor Kwitansi'),

                        Textarea::make('keterangan')
                            ->rows(3)
                    ])
                    ->action(function (PengajuanPencairanAnggaran $record, array $data) {
                        $record->pengajuanAnggaranDiambil()->updateOrCreate(
                            ['id_pengajuan_pencairan_anggaran' => $record->id],
                            $data
                        );

                        // Opsional: Notifikasi sukses
                        Notification::make()
                            ->title('Data berhasil disimpan')
                            ->success()
                            ->send();
                    })
                    ->modalWidth('md'),
                Action::make('cetak')
                    ->label('Cetak')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->visible(fn(PengajuanPencairanAnggaran $record) => $record->pengajuanAnggaranDiambil !== null)
                    ->url(fn(PengajuanPencairanAnggaran $record) => route('cetak.pengambilan-dana', $record))
                    ->openUrlInNewTab()
            ])
            ->striped();
    }
}
