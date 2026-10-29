<?php

namespace App\Filament\Pages\Anggaran;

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
use App\Filament\Filters\BulanSelectFilter;
use App\Filament\Filters\OrganizationSelectFilter;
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
    protected string $view = 'filament.pages.anggaran.approved-pengajuan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::InboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Approval Pengajuan';

    protected static ?int $navigationSort = 5;

    protected static ?string $pluralModelName = 'Approved Pengajuan';

    protected static ?string $navigationLabel = 'Approved Pengajuan';

    public static function getNavigationBadge(): ?string
    {
        return PengajuanPencairanAnggaran::where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)->count() ?: null;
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
                ->badge(PengajuanPencairanAnggaran::query()->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Cash')->count()),
            'Transfer Langsung' => Tab::make()
                ->icon('heroicon-m-clipboard-document')
                ->badge(PengajuanPencairanAnggaran::query()->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Transfer Langsung')->count()),
            // 'Transfer PIC' => Tab::make()
            //     ->icon('heroicon-m-document-text')
            //     ->badge(PengajuanPencairanAnggaran::query()->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Transfer PIC')->count()),
        ];
    }

    public function table(Table $table): Table
    {
        $query = PengajuanPencairanAnggaran::with([
            'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran',
            'tanggalPelaksanaanKegiatan.employee',
            'ifJenisPengajuanPencairanAnggaranIsTransfer'
        ])->where('pengajuan_pencairan_anggarans.status_approval', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);

        // Aplikasikan query berdasarkan tab yang sedang di-klik
        match ($this->activeTab) {
            'Cash' => $query->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Cash'),
            'Transfer Langsung' => $query->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Transfer Langsung'),
            // 'Transfer PIC' => $query->where('pengajuan_pencairan_anggarans.jenis_pencairan_anggaran', 'Transfer PIC'),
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
                        $noRekening = $transfer->no_rekening;
                        if (is_numeric($noRekening) && stripos((string) $noRekening, 'e') !== false) {
                            $noRekening = sprintf('%.0f', (float) $noRekening);
                        }
                        return "{$noRekening} - {$transfer->atas_nama} ";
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
                    ->label('Keterangan kebutuhan budget')
                    ->searchable(),
                TextColumn::make('total_pencairan')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->label('Jumlah yang diperlukan'),
                TextColumn::make('approved_at')
                    ->label('Diapprove pada')
                    ->sortable(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: ['tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization', 'tanggalPelaksanaanKegiatan.nama_kegiatan', 'tanggalPelaksanaanKegiatan.employee.nama', 'ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank', 'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran.nama_kategori_item_anggaran', 'keterangan_kebutuhan_anggaran'],
                optionalColumns: ['approved_at'],
            ))
            ->filters([
                OrganizationSelectFilter::make('organization')
                    ->forRelationship('tanggalPelaksanaanKegiatan.programKerja'),
                BulanSelectFilter::make('bulan')
                    ->dateColumn('tanggal_dibutuhkan'),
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
            ])
            ->striped()
            ->defaultSort('tanggal_dibutuhkan', 'asc');
    }
}
