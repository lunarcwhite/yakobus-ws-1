<?php

namespace App\Filament\Pages\Anggaran;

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
use Filament\Schemas\Components\Tabs\Tab;

class PengambilanDana extends Page implements HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    public ?string $activeTab = 'Not Withdrawn / Partially Withdrawn';

    public function updatedActiveTab()
    {
        $this->resetTable();
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Fund Withdrawal';

    protected static ?string $title = 'Fund Withdrawal';

    protected static string|UnitEnum|null $navigationGroup = 'Submission Approval';

    protected string $view = 'filament.pages.anggaran.pengambilan-dana';

    protected static ?int $navigationSort = 3;

    protected static ?string $pluralModelName = 'Fund Withdrawal';

    public function getTabs(): array
    {
        $subquerySql = '(SELECT COALESCE(SUM(jumlah_anggaran_yang_diambil), 0) FROM pengajuan_anggaran_diambil WHERE pengajuan_anggaran_diambil.id_pengajuan_pencairan_anggaran = pengajuan_pencairan_anggarans.id)';

        return [
            'Not Withdrawn / Partially Withdrawn' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(
                    PengajuanPencairanAnggaran::query()
                        ->where('jenis_pencairan_anggaran', 'Cash')
                        ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                        ->whereRaw("total_pencairan > {$subquerySql}")
                        ->count()
                ),
            'Fully Withdrawn' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(
                    PengajuanPencairanAnggaran::query()
                        ->where('jenis_pencairan_anggaran', 'Cash')
                        ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
                        ->whereRaw("total_pencairan <= {$subquerySql}")
                        ->count()
                ),
        ];
    }

    public function table(Table $table): Table
    {
        $query = PengajuanPencairanAnggaran::query()
            ->where('jenis_pencairan_anggaran', 'Cash')
            ->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);

        $subquerySql = '(SELECT COALESCE(SUM(jumlah_anggaran_yang_diambil), 0) FROM pengajuan_anggaran_diambil WHERE pengajuan_anggaran_diambil.id_pengajuan_pencairan_anggaran = pengajuan_pencairan_anggarans.id)';

        match ($this->activeTab) {
            'Not Withdrawn / Partially Withdrawn' => $query->whereRaw("total_pencairan > {$subquerySql}"),
            'Fully Withdrawn' => $query->whereRaw("total_pencairan <= {$subquerySql}"),
            default => null,
        };

        return $table
            ->query($query)
            ->modifyQueryUsing(function (Builder $query) {
                $query->with([
                    'tanggalPelaksanaanKegiatan.programKerja.organization',
                    'tanggalPelaksanaanKegiatan.employee',
                    'tanggalFrekuensiPelaksanaanProject',
                    'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran'
                ])->withSum('pengajuanAnggaranDiambil', 'jumlah_anggaran_yang_diambil');
            })
            ->columns([
                TextColumn::make('tanggal_dibutuhkan')
                    ->label('Date Required')
                    ->date('d F Y', 'Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit/Division')
                    ->searchable()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                    ->label('Project / Event Name')
                    ->searchable()
                    ->description(function ($record) {
                        $event = $record->tanggalPelaksanaanKegiatan->nama_kegiatan ?? '';
                        $subEvent = $record->tanggalFrekuensiPelaksanaanProject->nama_sub_kegiatan ?? null;
                        return $subEvent ? "Event: {$event} ({$subEvent})" : ($event ? "Event: {$event}" : null);
                    })
                    ->sortable(),
                TextColumn::make('rincianItemPencairanAnggaran')
                    ->label('Category Description')
                    ->state(function ($record) {
                        $uraianItems = [];
                        if ($record->rincianItemPencairanAnggaran) {
                            foreach ($record->rincianItemPencairanAnggaran as $rincian) {
                                $katName = $rincian->anggaranProgramKerja->itemAnggaran->kategoriItemAnggaran->nama_kategori_item_anggaran ?? '';
                                $ket = $rincian->keterangan ?? '';
                                if ($katName) {
                                    $uraianItems[] = $ket ? "{$katName} ({$ket})" : $katName;
                                }
                            }
                        }
                        return count($uraianItems) > 0 ? implode(', ', $uraianItems) : '-';
                    })
                    ->wrap()
                    ->limit(100),
                TextColumn::make('total_pencairan')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->label('Required')
                    ->sortable(),
                TextColumn::make('pengajuan_anggaran_diambil_sum_jumlah_anggaran_yang_diambil')
                    ->label('Withdrawn')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->placeholder('Rp 0')
                    ->sortable(),
                TextColumn::make('sisa_anggaran')
                    ->label('Remaining')
                    ->state(function ($record) {
                        return $record->total_pencairan - ($record->pengajuan_anggaran_diambil_sum_jumlah_anggaran_yang_diambil ?? 0);
                    })
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->color(fn($state) => $state > 0 ? 'warning' : 'success')
                    ->sortable(),
                TextColumn::make('status_pengambilan')
                    ->label('Status')
                    ->state(function ($record) {
                        $taken = $record->pengajuan_anggaran_diambil_sum_jumlah_anggaran_yang_diambil ?? 0;
                        $sisa = $record->total_pencairan - $taken;
                        if ($taken == 0) {
                            return 'Not Withdrawn';
                        }
                        if ($sisa > 0) {
                            return 'Partially Withdrawn';
                        }
                        return 'Fully Paid / Completed';
                    })
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'Not Withdrawn' => 'danger',
                        'Partially Withdrawn' => 'warning',
                        'Fully Paid / Completed' => 'success',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('id_group_cek')
                    ->relationship('groupCek', 'no_cek')
                    ->label('Check Number'),
                SelectFilter::make('organization')
                    ->label('Unit/Division')
                    ->relationship('tanggalPelaksanaanKegiatan.programKerja.organization', 'nama_organization')
                    ->preload(),
                SelectFilter::make('bulan')
                    ->label('Month')
                    ->options([
                        '01' => 'January',
                        '02' => 'February',
                        '03' => 'March',
                        '04' => 'April',
                        '05' => 'May',
                        '06' => 'June',
                        '07' => 'July',
                        '08' => 'August',
                        '09' => 'September',
                        '10' => 'October',
                        '11' => 'November',
                        '12' => 'December',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['value'])) {
                            $query->whereMonth('tanggal_dibutuhkan', $data['value']);
                        }
                    }),
            ])
            ->groups([
                Group::make('groupCek.no_cek')
                    ->label('Check Number'),
            ])
            ->defaultGroup('groupCek.no_cek')
            ->defaultSort('tanggal_dibutuhkan', 'asc')
            ->recordActions([
                Action::make('pengambilanDana')
                    ->label('Fund Withdrawal')
                    ->icon('heroicon-o-banknotes')
                    ->color('info')
                    ->url(fn(PengajuanPencairanAnggaran $record) => PengajuanPencairanAnggaranResource::getUrl('view', ['record' => $record])),
            ])
            ->striped();
    }
}
