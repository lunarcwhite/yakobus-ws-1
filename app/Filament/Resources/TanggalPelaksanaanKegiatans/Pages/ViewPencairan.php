<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanPencairanAnggaranRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

class ViewPencairan extends ViewRecord
{
    protected static array $pencairanSummaryCache = [];

    public static function clearSummaryCache(): void
    {
        static::$pencairanSummaryCache = [];
    }

    protected $listeners = [
        'refreshPencairan' => 'refreshData',
        'refreshHonor' => 'refreshData',
    ];

    public function refreshData()
    {
        static::clearSummaryCache();
        \App\Utils\Budget\SisaBudgetHelper::clearRuntimeCache();
        $this->record->refresh();
    }

    public static function getPencairanSummary($record): array
    {
        $recordId = $record instanceof \App\Models\TanggalPelaksanaanKegiatan ? $record->id : (int) $record;
        if (!$recordId) {
            return [
                'budget_plan' => 0.0,
                'draft_pengajuan' => 0.0,
                'pengajuan_pencairan' => 0.0,
                'approved' => 0.0,
                'budget_left' => 0.0,
                'realisasi_cash' => 0.0,
                'belum_diambil_cash' => 0.0,
                'realisasi_transfer' => 0.0,
                'belum_ditransfer' => 0.0,
                'honor_total' => 0.0,
                'honor_draft' => 0.0,
                'honor_submitted' => 0.0,
                'honor_approved' => 0.0,
                'honor_rejected' => 0.0,
            ];
        }

        if (isset(static::$pencairanSummaryCache[$recordId])) {
            return static::$pencairanSummaryCache[$recordId];
        }

        $event = $record instanceof \App\Models\TanggalPelaksanaanKegiatan ? $record : \App\Models\TanggalPelaksanaanKegiatan::find($recordId);
        if (!$event) {
            return static::$pencairanSummaryCache[$recordId] = [
                'budget_plan' => 0.0,
                'draft_pengajuan' => 0.0,
                'pengajuan_pencairan' => 0.0,
                'approved' => 0.0,
                'budget_left' => 0.0,
                'realisasi_cash' => 0.0,
                'belum_diambil_cash' => 0.0,
                'realisasi_transfer' => 0.0,
                'belum_ditransfer' => 0.0,
                'honor_total' => 0.0,
                'honor_draft' => 0.0,
                'honor_submitted' => 0.0,
                'honor_approved' => 0.0,
                'honor_rejected' => 0.0,
            ];
        }

        // 1. Total Budget Plan
        $budgetPlan = (float) $event->anggaranProgramKerja()->sum('total_budget_line');

        // 2. Pencairan aggregates per status & jenis
        $pencairanRows = \App\Models\PengajuanPencairanAnggaran::where('id_tanggal_pelaksanaan_kegiatan', $recordId)
            ->with(['ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer'])
            ->get();

        $canEditStatuses = StatusApprovalPencairanAnggaran::canEdit();
        $draftPengajuan = 0.0;
        $pengajuanPencairan = 0.0;
        $approved = 0.0;
        $totalPencairan = 0.0;
        $approvedCash = 0.0;
        $approvedTransfer = 0.0;
        $realisasiTransfer = 0.0;

        foreach ($pencairanRows as $p) {
            $nominal = (float) $p->total_pencairan;
            $status = $p->status_approval;

            if ($status !== StatusApprovalPencairanAnggaran::DIREJECT_FINANCE) {
                $totalPencairan += $nominal;
            }

            if (in_array($status, $canEditStatuses, true)) {
                $draftPengajuan += $nominal;
            }

            if ($status === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE) {
                $pengajuanPencairan += $nominal;
            }

            if ($status === StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE) {
                $approved += $nominal;

                if ($p->jenis_pencairan_anggaran === 'Cash') {
                    $approvedCash += $nominal;
                } elseif (in_array($p->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'])) {
                    $approvedTransfer += $nominal;
                }
            }

            if (in_array($p->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'])) {
                if ($p->ifJenisPengajuanPencairanAnggaranIsTransfer?->pengajuanAnggaranTransfer) {
                    $realisasiTransfer += $nominal;
                }
            }
        }

        // 3. Realisasi Cash (PengajuanAnggaranDiambil)
        $pencairanIds = $pencairanRows->pluck('id')->all();
        $realisasiCash = 0.0;
        if (!empty($pencairanIds)) {
            $realisasiCash = (float) \App\Models\PengajuanAnggaranDiambil::whereIn('id_pengajuan_pencairan_anggaran', $pencairanIds)->sum('jumlah_anggaran_yang_diambil');
        }

        // 4. Belum Ditransfer
        $transferredApproved = 0.0;
        foreach ($pencairanRows as $p) {
            if (in_array($p->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'])
                && $p->status_approval === StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE
                && $p->ifJenisPengajuanPencairanAnggaranIsTransfer?->pengajuanAnggaranTransfer
            ) {
                $transferredApproved += (float) $p->total_pencairan;
            }
        }
        $belumDitransfer = max(0.0, $approvedTransfer - $transferredApproved);

        // 5. Honor totals
        $honorRows = $event->rincianHonor()->with('pengajuanHonor')->get();
        $rejectedHonorStatuses = StatusApprovalProposal::rejected();
        $honorTotal = 0.0;
        $honorDraft = 0.0;
        $honorSubmitted = 0.0;
        $honorApproved = 0.0;
        $honorRejected = 0.0;

        foreach ($honorRows as $h) {
            $nom = (float) $h->jumlah_honor;
            $honorTotal += $nom;
            $pengajuan = $h->pengajuanHonor;

            if (!$pengajuan) {
                $honorDraft += $nom;
                continue;
            }

            $status = $pengajuan->status_approval;
            $isSubmitted = filled($pengajuan->submitted_at);

            if (in_array($status, $rejectedHonorStatuses, true)) {
                $honorRejected += $nom;
            } elseif (!$isSubmitted) {
                $honorDraft += $nom;
            } elseif ($status === StatusApprovalProposal::DIAPPROVE_FINANCE) {
                $honorApproved += $nom;
            } else {
                $honorSubmitted += $nom;
            }
        }

        // 6. Cash In pengembalian (dari pencairan + dari LPJ frekuensi event ini)
        $frekuensiIds = \App\Models\TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $recordId)->pluck('id')->all();
        $cashInBreakdown = \App\Utils\Budget\SisaBudgetHelper::getEventCashInBreakdown($recordId, $pencairanIds, $frekuensiIds);
        $totalCashIn = $cashInBreakdown['total'];

        $belumDiambilCash = max(0.0, $approvedCash - $realisasiCash - $cashInBreakdown['sumber_pencairan']);
        $budgetLeft = max(0.0, $budgetPlan - $totalPencairan + $totalCashIn - $honorTotal);

        return static::$pencairanSummaryCache[$recordId] = [
            'budget_plan' => $budgetPlan,
            'draft_pengajuan' => $draftPengajuan,
            'pengajuan_pencairan' => $pengajuanPencairan,
            'approved' => $approved,
            'budget_left' => $budgetLeft,
            'cash_in' => $totalCashIn,
            'realisasi_cash' => $realisasiCash,
            'belum_diambil_cash' => $belumDiambilCash,
            'realisasi_transfer' => $realisasiTransfer,
            'belum_ditransfer' => $belumDitransfer,
            'honor_total' => $honorTotal,
            'honor_draft' => $honorDraft,
            'honor_submitted' => $honorSubmitted,
            'honor_approved' => $honorApproved,
            'honor_rejected' => $honorRejected,
        ];
    }

    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

    protected function getAllRelationManagers(): array
    {
        return [
            'pencairan-anggaran' => PengajuanPencairanAnggaranRelationManager::class,
            'anggaran-tambahan' => \App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanAnggaranTambahanRelationManager::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            Action::make('lihat_event')
                ->label('Kembali')
                ->color('info')
                ->url(function () {
                    if (auth()->user()->hasRole('PIC_EVENT')) {
                        return url('/admin/pengajuan-anggaran');
                    }
                    return url()->previous();
                }),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make('Budget')
                    ->schema([
                        TextEntry::make('budget_plan')
                            ->color('primary')
                            ->state(fn($record) => static::getPencairanSummary($record)['budget_plan'])
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('draft_pengajuan')
                            ->color('gray')
                            ->label('Draft / Rejected')
                            ->state(fn($record) => static::getPencairanSummary($record)['draft_pengajuan'])
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('pengajuan_pencairan')
                            ->color('info')
                            ->label('Submitted')
                            ->state(fn($record) => static::getPencairanSummary($record)['pengajuan_pencairan'])
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('approved')
                            ->color('success')
                            ->label('Approved')
                            ->state(fn($record) => static::getPencairanSummary($record)['approved'])
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('cash_in')
                            ->color('info')
                            ->label('Cash In (Kembali)')
                            ->state(fn($record) => static::getPencairanSummary($record)['cash_in'])
                            ->money('IDR', locale: 'id')
                            ->visible(fn($record) => (static::getPencairanSummary($record)['cash_in'] ?? 0) > 0),
                        TextEntry::make('budget_left')
                            ->state(fn($record) => static::getPencairanSummary($record)['budget_left'])
                            ->money('IDR', locale: 'id'),
                    ])
                    ->columnSpanFull()
                    ->columns(['default' => 2, 'sm' => 3, 'lg' => 5, 'xl' => 6]),

                Fieldset::make('Pengajuan Budget Event')
                    ->schema([
                        TextEntry::make('realisasi_cash')
                            ->label('Total Budget Diambil (Cash)')
                            ->color('success')
                            ->state(fn($record) => static::getPencairanSummary($record)['realisasi_cash'])
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('belum_diambil_cash')
                            ->label('Belum Diambil (Cash)')
                            ->color('warning')
                            ->state(fn($record) => static::getPencairanSummary($record)['belum_diambil_cash'])
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('realisasi_transfer')
                            ->label('Total Budget Ditransfer')
                            ->color('success')
                            ->state(fn($record) => static::getPencairanSummary($record)['realisasi_transfer'])
                            ->money('IDR', locale: 'id'),
                        TextEntry::make('belum_ditransfer')
                            ->label('Belum Ditransfer')
                            ->color('warning')
                            ->state(fn($record) => static::getPencairanSummary($record)['belum_ditransfer'])
                            ->money('IDR', locale: 'id'),
                    ])
                    ->columnSpanFull()
                    ->columns(4),

                Fieldset::make('Pencairan Honor via Menu Laporan Honor')
                    ->schema([
                        TextEntry::make('honor_total')
                            ->label('Terdata')
                            ->color('primary')
                            ->state(fn($record) => static::getPencairanSummary($record)['honor_total'])
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('honor_draft')
                            ->label('Draft')
                            ->color('gray')
                            ->state(fn($record) => static::getPencairanSummary($record)['honor_draft'])
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('honor_submitted')
                            ->label('Submitted')
                            ->color('info')
                            ->state(fn($record) => static::getPencairanSummary($record)['honor_submitted'])
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('honor_approved')
                            ->label('Approved')
                            ->color('success')
                            ->state(fn($record) => static::getPencairanSummary($record)['honor_approved'])
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('honor_rejected')
                            ->label('Rejected')
                            ->color('danger')
                            ->state(fn($record) => static::getPencairanSummary($record)['honor_rejected'])
                            ->money('IDR', locale: 'id')
                            ->suffixAction(
                                Action::make('go_to_honor')
                                    ->label('Buka Menu Laporan Honor')
                                    ->tooltip('Buka Menu Laporan Honor')
                                    ->icon('heroicon-m-arrow-right')
                                    ->color('primary')
                                    ->url(fn($record) => TanggalPelaksanaanKegiatanResource::getUrl('view-honor', ['record' => $record]))
                            ),
                    ])
                    ->columnSpanFull()
                    ->columns(['default' => 2, 'sm' => 3, 'lg' => 5]),
                Fieldset::make('Kontak Penerima Notifikasi WhatsApp')
                    ->schema([
                        TextEntry::make('user_mobile_phone')
                            ->label('Nomor WhatsApp Anda (PIC)')
                            ->state(fn() => auth()->user()->employee?->mobile_phone ?? 'Belum diisi')
                            ->color('success')
                            ->hintAction(
                                Action::make('update_mobile_phone')
                                    ->label('Perbarui Kontak')
                                    ->icon('heroicon-m-pencil-square')
                                    ->schema([
                                        TextInput::make('mobile_phone')
                                            ->label('Nomor Handphone / WhatsApp Baru')
                                            ->default(fn() => auth()->user()->employee?->mobile_phone)
                                            ->required()
                                            ->tel()
                                            ->placeholder('Contoh: 08123456789'),
                                    ])
                                    ->action(function (array $data): void {
                                        $employee = auth()->user()->employee;
                                        if ($employee) {
                                            $employee->update([
                                                'mobile_phone' => $data['mobile_phone'],
                                            ]);

                                            auth()->user()->load('employee');

                                            Notification::make()
                                                ->title('Kontak WhatsApp berhasil diperbarui!')
                                                ->success()
                                                ->send();
                                        } else {
                                            Notification::make()
                                                ->title('Gagal memperbarui!')
                                                ->body('User Anda tidak terhubung dengan data Employee.')
                                                ->danger()
                                                ->send();
                                        }
                                    })
                            )
                    ])
                    ->columnSpanFull()
                    ->columns(1),
                Section::make('Informasi Batas Waktu Pengajuan')
                    ->icon('heroicon-o-information-circle')
                    ->iconColor('info')
                    ->schema([
                        TextEntry::make('info_batas')
                            ->hiddenLabel()
                            ->state('Perhatian: Saat melakukan submit pengajuan dari tab Draft, pastikan "Tanggal Dibutuhkan" memenuhi syarat berikut: Cash minimal 3 hari kerja (≤ Rp 1.000.000) atau 7 hari kerja (> Rp 1.000.000) dari hari ini, dan Transfer minimal 1 hari kerja dari hari ini.')
                            ->color('warning')
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
