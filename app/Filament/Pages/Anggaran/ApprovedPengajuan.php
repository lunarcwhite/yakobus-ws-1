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

    protected static string|UnitEnum|null $navigationGroup = 'Submission Approval';

    protected static ?int $navigationSort = 5;

    protected static ?string $pluralModelName = 'Approved Submissions';

    protected static ?string $navigationLabel = 'Approved Submissions';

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
        return 'Total approved budget submissions';
    }

    public function getTabs(): array
    {
        return [
            'Cash' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(PengajuanPencairanAnggaran::query()->where('jenis_pencairan_anggaran', 'Cash')->count()),
            'Direct Transfer' => Tab::make()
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
            'Direct Transfer' => $query->where('jenis_pencairan_anggaran', 'Transfer Langsung'),
            // 'Transfer PIC' => $query->where('jenis_pencairan_anggaran', 'Transfer PIC'),
            default => $query,
        };

        return $table
            ->query($query)
            ->groups([
                Group::make('tanggal_dibutuhkan')
                    ->label('Date Required')
                    ->collapsible(),
            ])
            ->defaultGroup('tanggal_dibutuhkan')
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit/division')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event name')
                    ->description(function ($record) {
                        return $record->tanggalFrekuensiPelaksanaanProject->nama_sub_kegiatan ?? null;
                    })
                    ->tooltip('Click to see all event submission lists')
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
                    ->label('Date Required')
                    ->alignCenter()
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('ifJenisPengajuanPencairanAnggaranIsTransfer.nama_bank')
                    ->label('Transfer Information')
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
                    ->label('Description')
                    ->searchable(),
                TextColumn::make('total_pencairan')
                    ->money('IDR', locale: 'id')
                    ->alignEnd()
                    ->label('Amount Requested'),
                TextColumn::make('approved_at')
                    ->label('Approved At')
                    ->sortable(),
            ])
            ->filters([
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
            ->recordActions([
                ViewAction::make()
                    ->label('View notes'),
                Action::make('upload_bukti')
                    ->label(fn($record) => $record->ifJenisPengajuanPencairanAnggaranIsTransfer?->pengajuanAnggaranTransfer?->bukti_transfer ? 'Receipt Uploaded' : 'Upload Receipt')
                    ->icon(fn($record) => $record->ifJenisPengajuanPencairanAnggaranIsTransfer?->pengajuanAnggaranTransfer?->bukti_transfer ? 'heroicon-o-check-circle' : 'heroicon-o-arrow-up-tray')
                    ->color(fn($record) => $record->ifJenisPengajuanPencairanAnggaranIsTransfer?->pengajuanAnggaranTransfer?->bukti_transfer ? 'success' : 'info')
                    ->visible(fn($record) => $record->jenis_pencairan_anggaran !== 'Cash')
                    ->schema([
                        FileUpload::make('bukti_transfer')
                            ->label('Transfer Receipt')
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
                            ->title('Success!')
                            ->body('Transfer receipt successfully uploaded')
                            ->success()
                            ->send();
                    })

                    ->modalWidth('md')
                    ->modalHeading('Upload Transfer Receipt'),
            ])
            ->striped()
            ->defaultSort('tanggal_dibutuhkan', 'asc');
    }
}
