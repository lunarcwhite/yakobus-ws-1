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
use App\Filament\Resources\PengajuanPencairanAnggarans\PengajuanPencairanAnggaranResource;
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
                ])->withSum('pengajuanAnggaranDiambil', 'jumlah_anggaran_yang_diambil');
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
                TextColumn::make('total_pencairan')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->label('Jumlah yang diperlukan'),
                TextColumn::make('pengajuan_anggaran_diambil_sum_jumlah_anggaran_yang_diambil')
                    ->label('Total diambil')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->placeholder('Rp 0'),
                TextColumn::make('sisa_anggaran')
                    ->label('Sisa')
                    ->state(function ($record) {
                        return $record->total_pencairan - ($record->pengajuan_anggaran_diambil_sum_jumlah_anggaran_yang_diambil ?? 0);
                    })
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->color(fn($state) => $state > 0 ? 'warning' : 'success'),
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
                    ->url(fn(PengajuanPencairanAnggaran $record) => PengajuanPencairanAnggaranResource::getUrl('view', ['record' => $record])),
            ])
            ->striped();
    }
}
