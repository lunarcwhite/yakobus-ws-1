<?php

namespace App\Filament\Pages\Finance;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\MessageTemplate;
use App\Models\PengajuanPencairanAnggaran;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\ViewAction;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;
use Filament\Notifications\Notification;
use \Illuminate\Support\Facades\Crypt;

class ApprovedPengajuan extends Page implements HasActions, HasTable
{
    use HasPageShield;
    use InteractsWithTable;

    public ?string $activeTab = 'Cash';

    public function updatedActiveTab()
    {
        $this->resetTable();
    }
    protected string $view = 'filament.pages.finance.approved-pengajuan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::InboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Approval Pengajuan';

    protected static ?int $navigationSort = 5;

    protected static ?string $pluralModelName = 'Approved Pengajuan';

    protected static ?string $navigationLabel = 'Approved Pengajuan';

    public static function getNavigationBadge(): ?string
    {
        return PengajuanPencairanAnggaran::where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Total pengajuan budget yang diapprove';
    }

    public function getTabs(): array
    {
        return [
            'Cash' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(PengajuanPencairanAnggaran::query()->where('jenis_pencairan_anggaran', 'Cash')->count()),
            'Transfer Langsung' => Tab::make()
                ->icon('heroicon-m-clipboard-document')
                ->badge(PengajuanPencairanAnggaran::query()->where('jenis_pencairan_anggaran', 'Transfer Langsung')->count()),
            // 'Transfer PIC' => Tab::make()
            //     ->icon('heroicon-m-document-text')
            //     ->badge(PengajuanPencairanAnggaran::query()->where('jenis_pencairan_anggaran', 'Transfer PIC')->count()),
        ];
    }

    public function table(Table $table): Table
    {
        $query = PengajuanPencairanAnggaran::with([
            'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran',
            'tanggalPelaksanaanKegiatan.employee',
            'ifJenisPengajuanPencairanAnggaranIsTransfer'
        ])->where('status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);

        // Aplikasikan query berdasarkan tab yang sedang di-klik
        match ($this->activeTab) {
            'Cash' => $query->where('jenis_pencairan_anggaran', 'Cash'),
            'Transfer Langsung' => $query->where('jenis_pencairan_anggaran', 'Transfer Langsung'),
            // 'Transfer PIC' => $query->where('jenis_pencairan_anggaran', 'Transfer PIC'),
            default => $query,
        };

        return $table
            ->query($query)
            ->groups([
                Group::make('tanggal_dibutuhkan')
                    ->label('Tanggal dibutuhkan')
                    ->collapsible(),
            ])
            ->defaultGroup('tanggal_dibutuhkan')
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Nama event')
                    ->description(function ($record) {
                        return $record->tanggalFrekuensiPelaksanaanProject->nama_sub_kegiatan ?? null;
                    })
                    ->tooltip('Klik untuk melihat semua list pengajuan event')
                    ->url(function ($record) {
                        return TanggalPelaksanaanKegiatanResource::getUrl('view-pencairan', [
                            'record' => $record->id_tanggal_pelaksanaan_kegiatan
                        ]);
                    })
                    ->color('primary')
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.employee.nama')
                    ->label('PIC')
                    ->alignStart()
                    ->sortable(),
                TextColumn::make('tanggal_dibutuhkan')
                    ->alignCenter()
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank')
                    ->label('Informasi Transfer')
                    ->description(function ($record) {

                        $transfer = $record->ifJenisPengajuanPencairanAnggaranIsTransfer;
                        if (!$transfer) return null;
                        return "{$transfer->no_rekening} - {$transfer->atas_nama} ";
                    })
                    ->hidden(function () {
                        if ($this->activeTab == "Cash") {
                            return true;
                        }

                        return false;
                    })
                    ->placeholder('-'),
                TextColumn::make('rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran')
                    ->alignStart()
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->label('Budget item'),
                TextColumn::make('keterangan_kebutuhan_anggaran')
                    ->multiLineFormat()
                    ->label('Keterangan kebutuhan anggaran')
                    ->searchable(),
                TextColumn::make('total_pencairan')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->label('Jumlah yang diperlukan'),
                TextColumn::make('approved_at')
                    ->label('Diapprove pada')
                    ->sortable(),
            ])
            ->filters([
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
            ->recordActions([
                ViewAction::make()
                    ->label('Lihat catatan'),
                Action::make('upload_bukti')
                    ->label(fn($record) => $record->ifJenisPengajuanPencairanAnggaranIsTransfer?->pengajuanAnggaranTransfer?->bukti_transfer ? 'Bukti Terupload' : 'Upload Bukti')
                    ->icon(fn($record) => $record->ifJenisPengajuanPencairanAnggaranIsTransfer?->pengajuanAnggaranTransfer?->bukti_transfer ? 'heroicon-o-check-circle' : 'heroicon-o-arrow-up-tray')
                    ->color(fn($record) => $record->ifJenisPengajuanPencairanAnggaranIsTransfer?->pengajuanAnggaranTransfer?->bukti_transfer ? 'success' : 'info')
                    ->visible(fn($record) => $record->jenis_pencairan_anggaran !== 'Cash')
                    ->schema([
                        FileUpload::make('bukti_transfer')
                            ->label('Bukti Transfer')
                            ->directory('bukti-transfer')
                            ->disk('public')
                            ->image()
                            ->default(fn($record) => $record->ifJenisPengajuanPencairanAnggaranIsTransfer?->pengajuanAnggaranTransfer?->bukti_transfer)
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $transferInfo = $record->ifJenisPengajuanPencairanAnggaranIsTransfer;
                        if ($transferInfo) {
                            $transferInfo->pengajuanAnggaranTransfer()->updateOrCreate(
                                ['id_transfer_pencairan_anggaran' => $transferInfo->id],
                                ['bukti_transfer' => $data['bukti_transfer']]
                            );
                        }

                        Notification::make()
                            ->title('Berhasil!')
                            ->body('Bukti transfer berhasil diupload')
                            ->success()
                            ->send();
                    })

                    ->modalWidth('md')
                    ->modalHeading('Upload Bukti Transfer'),
                Action::make('whatsapp')
                    ->label('Kirim WA')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->url(fn($record) => $this->generateWhatsAppUrl($record))
                    ->openUrlInNewTab()
                    ->hidden(fn($record) => empty($record->tanggalPelaksanaanKegiatan->employee->mobile_phone)),
            ])
            ->striped()
            ->defaultSort('tanggal_dibutuhkan', 'asc');
    }

    protected function generateWhatsAppUrl(PengajuanPencairanAnggaran $record): ?string
    {
        $employee = $record->tanggalPelaksanaanKegiatan->employee;
        if (!$employee || !$employee->mobile_phone) {
            return null;
        }

        $code = ($record->jenis_pencairan_anggaran === 'Cash')
            ? 'notifikasi_pengambilan_dana'
            : 'notifikasi_transfer_berhasil';

        $template = MessageTemplate::where('code', $code)->first();
        if (!$template) {
            return null;
        }

        $body = $template->body;
        $body = str_replace('{{nama_pic}}', $employee->nama, $body);
        $body = str_replace('{{nama_pengajuan}}', $record->tanggalPelaksanaanKegiatan->nama_kegiatan, $body);
        $body = str_replace('{{nominal}}', number_format($record->total_pencairan, 0, ',', '.'), $body);

        if ($code === 'notifikasi_pengambilan_dana') {
            $body = str_replace('{{lokasi}}', 'Kantor Keuangan', $body);
            $body = str_replace('{{kontak_person}}', 'Finance & Operation', $body);
        } else {
            $transfer = $record->ifJenisPengajuanPencairanAnggaranIsTransfer;
            $transferExec = $transfer?->pengajuanAnggaranTransfer;

            $body = str_replace('{{bank}}', $transfer->nama_bank ?? '-', $body);
            $body = str_replace('{{rekening}}', $transfer->no_rekening ?? '-', $body);
            $body = str_replace('{{atas_nama}}', $transfer->atas_nama ?? '-', $body);

            if ($transferExec && $transferExec->bukti_transfer) {
                $body .= "\n\nBukti Transfer: " . route('download.bukti', ['token' => Crypt::encryptString($transferExec->id)]);
            }
        }

        $phone = preg_replace('/[^0-9]/', '', $employee->mobile_phone); //semestara kirim ke nomor rizuki, di prod ganti nomor ke $employee->mobile_phone
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        return "https://wa.me/{$phone}?text=" . urlencode($body);
    }
}
