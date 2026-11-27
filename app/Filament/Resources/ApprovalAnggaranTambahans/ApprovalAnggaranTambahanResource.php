<?php

namespace App\Filament\Resources\ApprovalAnggaranTambahans;

use App\Enums\StatusApprovalAnggaranTambahan;
use App\Filament\Resources\ApprovalAnggaranTambahans\Pages\ListApprovalAnggaranTambahans;
use App\Filament\Support\Concerns\HasRecordAccessControl;
use App\Models\PengajuanAnggaranTambahan;
use App\Utils\Budget\AnggaranTambahanHelper;
use App\Utils\Budget\UnitBudgetCalculationHelper;
use App\Utils\Database\QueryUtils;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\View\View;
use UnitEnum;

class ApprovalAnggaranTambahanResource extends Resource
{
    use HasRecordAccessControl;

    protected static ?string $accessControlRelation = 'tanggalPelaksanaanKegiatan.programKerja';

    protected static ?string $model = PengajuanAnggaranTambahan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Banknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Approval Pengajuan';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Approval Anggaran Tambahan';

    protected static ?string $pluralModelLabel = 'Approval Anggaran Tambahan';

    protected static ?string $pluralLabel = 'Approval Anggaran Tambahan';

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();
        return $user?->hasRole(['KEPALA_UNIT', 'PLH', 'SUPER_ADMIN']) ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (!$user) {
            return null;
        }

        $query = PengajuanAnggaranTambahan::query();

        if ($user->hasRole('SUPER_ADMIN')) {
            $query->whereIn('status_approval', [
                StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT,
                StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
            ]);
        } elseif ($user->hasRole('PLH')) {
            $query->where('status_approval', StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR);
        } elseif ($user->hasRole('KEPALA_UNIT')) {
            $query->where('status_approval', StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT);
            QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja');
        } else {
            return null;
        }

        $count = $query->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make('Informasi Kegiatan & Unit')
                    ->schema([
                        TextEntry::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                            ->label('Unit Organisasi')
                            ->placeholder('-'),
                        TextEntry::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                            ->label('Nama Event')
                            ->placeholder('-'),
                        TextEntry::make('tanggalPelaksanaanKegiatan.programKerja.nama_program_kerja')
                            ->label('Program Kerja')
                            ->placeholder('-'),
                        TextEntry::make('tanggalFrekuensiPelaksanaanProject.tanggal_mulai')
                            ->label('Tanggal Pelaksanaan')
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('tanggal_dibutuhkan')
                            ->label('Tanggal Dibutuhkan')
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('status_approval')
                            ->label('Status Approval')
                            ->badge(),
                        TextEntry::make('creator.name')
                            ->label('Diajukan Oleh (PIC)')
                            ->placeholder('-'),
                        TextEntry::make('submitted_at')
                            ->label('Waktu Submit')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),
                        TextEntry::make('keterangan_kebutuhan')
                            ->label('Alasan Kebutuhan Anggaran Tambahan')
                            ->columnSpanFull()
                            ->placeholder('-'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                RepeatableEntry::make('rincianItems')
                    ->label('Rincian Item Anggaran')
                    ->schema([
                        TextEntry::make('itemAnggaran.nama_item_anggaran')
                            ->label('Item Anggaran Master')
                            ->placeholder('-'),
                        TextEntry::make('keterangan')
                            ->label('Keterangan / Rincian')
                            ->placeholder('-'),
                        TextEntry::make('jumlah_pengajuan')
                            ->label('Nominal Pengajuan')
                            ->money('IDR', locale: 'id')
                            ->placeholder('-'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Fieldset::make('Informasi Pencairan Dana')
                    ->schema([
                        TextEntry::make('jenis_pencairan_anggaran')
                            ->label('Metode Pencairan')
                            ->badge()
                            ->formatStateUsing(fn($state) => $state === 'Transfer Langsung' ? 'Transfer' : $state),
                        TextEntry::make('total_nominal')
                            ->label('Total Nominal Disetujui')
                            ->money('IDR', locale: 'id')
                            ->color('primary'),
                        TextEntry::make('transferInfo.nama_bank')
                            ->label('Nama Bank')
                            ->placeholder('-')
                            ->visible(fn($record) => in_array($record?->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'])),
                        TextEntry::make('transferInfo.atas_nama')
                            ->label('Atas Nama')
                            ->placeholder('-')
                            ->visible(fn($record) => in_array($record?->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'])),
                        TextEntry::make('transferInfo.no_rekening')
                            ->label('No Rekening')
                            ->placeholder('-')
                            ->visible(fn($record) => in_array($record?->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'])),
                        TextEntry::make('pengajuanPencairanAnggaran.status_approval')
                            ->label('Status Pencairan Finance')
                            ->badge()
                            ->placeholder('Menunggu Persetujuan ED'),
                        TextEntry::make('pengajuanPencairanAnggaran.groupCek.no_cek')
                            ->label('Nomor Cek (Finance)')
                            ->placeholder('-')
                            ->visible(fn($record) => $record?->jenis_pencairan_anggaran === 'Cash' && $record?->pengajuanPencairanAnggaran?->id_group_cek),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Fieldset::make('Catatan Penolakan')
                    ->visible(fn($record) => !empty($record?->alasan_reject))
                    ->schema([
                        TextEntry::make('alasan_reject')
                            ->label('Alasan Penolakan')
                            ->color('danger')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                return QueryUtils::applyAccessControl(
                    $query,
                    'tanggalPelaksanaanKegiatan.programKerja'
                )->with([
                    'tanggalPelaksanaanKegiatan.programKerja.organization',
                    'tanggalFrekuensiPelaksanaanProject',
                    'rincianItems.itemAnggaran',
                    'transferInfo',
                    'creator',
                ]);
            })
            ->columns([
                TextColumn::make('tanggalPelaksanaanKegiatan.programKerja.organization.nama_organization')
                    ->label('Unit')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('tanggalPelaksanaanKegiatan.nama_kegiatan')
                    ->label('Event Kegiatan')
                    ->description(fn($record) => $record->tanggalPelaksanaanKegiatan?->programKerja?->nama_program_kerja)
                    ->sortable()
                    ->searchable(),
                TextColumn::make('status_approval')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('pengajuanPencairanAnggaran.status_approval')
                    ->label('Status Finance')
                    ->badge()
                    ->description(function ($record) {
                        $pencairan = $record->pengajuanPencairanAnggaran;
                        if (!$pencairan) {
                            return null;
                        }
                        if ($pencairan->id_group_cek && $pencairan->groupCek) {
                            return 'Cek #' . ($pencairan->groupCek->no_cek ?? '-');
                        }
                        return null;
                    })
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('tanggal_dibutuhkan')
                    ->label('Tanggal Dibutuhkan')
                    ->date('d M Y')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('total_nominal')
                    ->label('Total Nominal')
                    ->money('IDR', locale: 'id')
                    ->alignRight()
                    ->sortable(),
                TextColumn::make('jenis_pencairan_anggaran')
                    ->label('Jenis')
                    ->badge()
                    ->alignCenter()
                    ->formatStateUsing(fn($state) => $state === 'Transfer Langsung' ? 'Transfer' : $state),
                TextColumn::make('rincianItems.itemAnggaran.nama_item_anggaran')
                    ->label('Item Rincian')
                    ->listWithLineBreaks()
                    ->bulleted(),
                TextColumn::make('transferInfo.nama_bank')
                    ->label('Info Transfer')
                    ->description(function ($record) {
                        $transfer = $record->transferInfo;
                        if (!$transfer) {
                            return null;
                        }
                        return new HtmlString("{$transfer->no_rekening} <br/> {$transfer->atas_nama}");
                    })
                    ->default('Cash')
                    ->toggleable(),
                TextColumn::make('creator.name')
                    ->label('Diajukan Oleh')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('submitted_at')
                    ->label('Waktu Submit')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->tap(fn (Table $table) => \App\Filament\Tables\TableReadability::apply(
                $table,
                textColumns: [
                    'tanggalPelaksanaanKegiatan.nama_kegiatan',
                ],
                optionalColumns: [
                    'status_approval',
                    'pengajuanPencairanAnggaran.status_approval',
                    'jenis_pencairan_anggaran',
                    'submitted_at',
                ],
            ))
            ->defaultSort('submitted_at', 'desc')
            ->recordActions([
                ViewAction::make(),
                Action::make('lihat_invoice')
                    ->label('Lihat Invoice')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('info')
                    ->visible(fn($record) => in_array($record->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC']) && $record->transferInfo?->invoice_pembayaran)
                    ->modalHeading('Invoice Pembayaran')
                    ->modalContent(function ($record): View {
                        $invoice = $record->transferInfo?->invoice_pembayaran;
                        $url = $invoice ? Storage::url($invoice) : null;
                        return view('filament.components.attachment-preview', [
                            'url' => $url,
                            'title' => 'Invoice Pembayaran',
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn($action) => $action->label('Tutup')),

                // Aksi Review Kepala Unit
                Action::make('approve_ku')
                    ->label('Approve ke ED')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve & Teruskan ke ED')
                    ->modalDescription('Apakah Anda yakin menyetujui anggaran tambahan ini untuk diteruskan ke Executive Director (ED)?')
                    ->visible(fn($record) => auth()->user()?->hasRole(['KEPALA_UNIT', 'SUPER_ADMIN']) && $record->status_approval === StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT)
                    ->action(function ($record) {
                        try {
                            AnggaranTambahanHelper::approveKepalaUnit($record);
                            Notification::make()
                                ->title('Pengajuan Disetujui')
                                ->body('Pengajuan telah diteruskan ke Executive Director untuk approval final.')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Approval Ditolak')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('reject_ku')
                    ->label('Tolak (KU)')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn($record) => auth()->user()?->hasRole(['KEPALA_UNIT', 'SUPER_ADMIN']) && $record->status_approval === StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT)
                    ->form([
                        Textarea::make('alasan_reject')
                            ->label('Alasan Penolakan')
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        AnggaranTambahanHelper::rejectKepalaUnit($record, $data['alasan_reject']);
                        Notification::make()
                            ->title('Pengajuan Ditolak oleh Kepala Unit')
                            ->danger()
                            ->send();
                    }),

                // Aksi Review Executive Director
                Action::make('approve_ed')
                    ->label('Approve (ED)')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approval Executive Director')
                    ->modalDescription(function ($record) {
                        $event = $record?->tanggalPelaksanaanKegiatan;
                        $org = $event?->programKerja?->organization;
                        $totalNominal = (float) ($record?->total_nominal ?? 0);

                        $msg = "Apakah Anda menyetujui pengajuan anggaran tambahan sebesar Rp " . number_format($totalNominal, 0, ',', '.') . "? ";

                        if ($org) {
                            $baseline = (float) $org->anggaran_organization;
                            if ($baseline <= 0) {
                                $baseline = UnitBudgetCalculationHelper::getDesignTotalBudget($org->id);
                            }
                            $limit = $baseline * 1.05;
                            $currentTotal = UnitBudgetCalculationHelper::getRealTotalBudget($org->id);
                            $projectedTotal = $currentTotal + $totalNominal;

                            if ($projectedTotal > $limit) {
                                $msg .= "\n\n⚠️ PERHATIAN: Total alokasi unit akan menjadi Rp " . number_format($projectedTotal, 0, ',', '.') . " yang melebihi 105% batas fleksibilitas plafon (Rp " . number_format($limit, 0, ',', '.') . "). Menyetujui pengajuan ini akan OTOMATIS menaikkan baseline plafon unit organisasi terkait.";
                            } else {
                                $msg .= "Pengajuan ini masih dalam batas alokasi/fleksibilitas plafon unit.";
                            }
                        }
                        return $msg;
                    })
                    ->visible(fn($record) => auth()->user()?->hasRole(['PLH', 'SUPER_ADMIN']) && $record->status_approval === StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR)
                    ->action(function ($record) {
                        try {
                            AnggaranTambahanHelper::approveED($record);
                            Notification::make()
                                ->title('Anggaran Tambahan Berhasil Diapprove')
                                ->body('Pengajuan telah disetujui. Dana siap dicairkan/ditransfer oleh bagian Keuangan.')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Gagal Melakukan Approval')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('reject_ed')
                    ->label('Tolak (ED)')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn($record) => auth()->user()?->hasRole(['PLH', 'SUPER_ADMIN']) && $record->status_approval === StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR)
                    ->form([
                        Textarea::make('alasan_reject')
                            ->label('Alasan Penolakan oleh Executive Director')
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        AnggaranTambahanHelper::rejectED($record, $data['alasan_reject']);
                        Notification::make()
                            ->title('Pengajuan Ditolak oleh Executive Director')
                            ->danger()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApprovalAnggaranTambahans::route('/'),
        ];
    }
}
