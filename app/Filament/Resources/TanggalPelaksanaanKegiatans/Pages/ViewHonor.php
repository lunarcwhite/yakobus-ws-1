<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\HonorNonEkskurRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Utils\Budget\SisaBudgetHelper;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;

class ViewHonor extends ViewRecord
{
    protected static array $honorSummaryCache = [];

    public static function clearSummaryCache(): void
    {
        static::$honorSummaryCache = [];
    }

    protected $listeners = [
        'refreshHonor' => 'refreshData',
        'refreshPencairan' => 'refreshData',
    ];

    public function refreshData()
    {
        static::clearSummaryCache();
        SisaBudgetHelper::clearRuntimeCache();
        $this->record->refresh();
    }

    public static function getHonorSummary($record): array
    {
        $recordId = $record instanceof \App\Models\TanggalPelaksanaanKegiatan ? $record->id : (int) $record;
        if (!$recordId) {
            return [
                'budget_honor' => 0.0,
                'draft_honor' => 0.0,
                'submitted_honor' => 0.0,
                'approved_honor' => 0.0,
                'sisa_budget_honor' => 0.0,
                'honor_pencairan_total' => 0.0,
                'honor_pencairan_draft' => 0.0,
                'honor_pencairan_submitted' => 0.0,
                'honor_pencairan_approved' => 0.0,
                'honor_pencairan_rejected' => 0.0,
            ];
        }

        if (isset(static::$honorSummaryCache[$recordId])) {
            return static::$honorSummaryCache[$recordId];
        }

        $event = $record instanceof \App\Models\TanggalPelaksanaanKegiatan ? $record : \App\Models\TanggalPelaksanaanKegiatan::find($recordId);
        if (!$event) {
            return static::$honorSummaryCache[$recordId] = [
                'budget_honor' => 0.0,
                'draft_honor' => 0.0,
                'submitted_honor' => 0.0,
                'approved_honor' => 0.0,
                'sisa_budget_honor' => 0.0,
                'honor_pencairan_total' => 0.0,
                'honor_pencairan_draft' => 0.0,
                'honor_pencairan_submitted' => 0.0,
                'honor_pencairan_approved' => 0.0,
                'honor_pencairan_rejected' => 0.0,
            ];
        }

        $totalBudget = SisaBudgetHelper::totalBudget($event);

        // Ambil semua rincian honor beserta pengajuanHonor dalam 1 query
        $honorRows = $event->rincianHonor()->with('pengajuanHonor')->get();
        $rejectedStatuses = StatusApprovalProposal::rejected();

        $rejected = 0.0;
        $draft = 0.0;
        $submitted = 0.0;
        $approved = 0.0;
        $terpakaiHonor = 0.0;

        foreach ($honorRows as $row) {
            $nom = (float) $row->jumlah_honor;
            $terpakaiHonor += $nom;
            $pengajuan = $row->pengajuanHonor;

            if (!$pengajuan) {
                $draft += $nom;
                continue;
            }

            $status = $pengajuan->status_approval;
            $isSubmitted = filled($pengajuan->submitted_at);

            if (in_array($status, $rejectedStatuses, true)) {
                $rejected += $nom;
            } elseif (!$isSubmitted) {
                $draft += $nom;
            } elseif ($status === StatusApprovalProposal::DIAPPROVE_FINANCE) {
                $approved += $nom;
            } else {
                $submitted += $nom;
            }
        }

        // Ambil pencairan untuk kategori honor dalam 1 query batch
        $honorAnggaranIds = $event->anggaranProgramKerja()
            ->whereRelation('itemAnggaran', 'kategori_item_anggaran_id', SisaBudgetHelper::kategoriHonorId())
            ->pluck('id');

        $pencairanTotal = 0.0;
        $pencairanDraft = 0.0;
        $pencairanSubmitted = 0.0;
        $pencairanApproved = 0.0;
        $pencairanRejected = 0.0;

        if ($honorAnggaranIds->isNotEmpty()) {
            $pencairanRows = \App\Models\RincianItemPencairanAnggaran::whereIn('id_anggaran', $honorAnggaranIds)
                ->with('pengajuanPencairanAnggaran')
                ->get();

            foreach ($pencairanRows as $p) {
                $nominal = (float) $p->jumlah_pengajuan;
                $status = $p->pengajuanPencairanAnggaran?->status_approval;

                if ($status === StatusApprovalPencairanAnggaran::DIREJECT_FINANCE) {
                    $pencairanRejected += $nominal;
                    continue;
                }

                $pencairanTotal += $nominal;
                if ($status === StatusApprovalPencairanAnggaran::PENDING) {
                    $pencairanDraft += $nominal;
                } elseif ($status === StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE) {
                    $pencairanSubmitted += $nominal;
                } elseif ($status === StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE) {
                    $pencairanApproved += $nominal;
                }
            }
        }

        $sisaBudget = $totalBudget - $terpakaiHonor - $pencairanTotal;

        return static::$honorSummaryCache[$recordId] = [
            'budget_honor' => $totalBudget,
            'draft_honor' => $rejected + $draft,
            'submitted_honor' => $submitted,
            'approved_honor' => $approved,
            'sisa_budget_honor' => $sisaBudget,
            'honor_pencairan_total' => $pencairanTotal,
            'honor_pencairan_draft' => $pencairanDraft,
            'honor_pencairan_submitted' => $pencairanSubmitted,
            'honor_pencairan_approved' => $pencairanApproved,
            'honor_pencairan_rejected' => $pencairanRejected,
        ];
    }

    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

    protected function getAllRelationManagers(): array
    {
        return [
            'honor' => HonorNonEkskurRelationManager::class,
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
                        return url('/admin/honor-event');
                    }
                    return url()->previous();
                }),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make('Budget Honor')
                    ->schema([
                        TextEntry::make('budget_honor')
                            ->label('Budget Honor')
                            ->color('primary')
                            ->state(fn($record) => static::getHonorSummary($record)['budget_honor'])
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('draft_honor')
                            ->label('Draft / Rejected')
                            ->color('gray')
                            ->state(fn($record) => static::getHonorSummary($record)['draft_honor'])
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('submitted_honor')
                            ->label('Submitted / Diapprove KU')
                            ->color('info')
                            ->state(fn($record) => static::getHonorSummary($record)['submitted_honor'])
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('approved_honor')
                            ->label('Approved Finance')
                            ->color('success')
                            ->state(fn($record) => static::getHonorSummary($record)['approved_honor'])
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('sisa_budget_honor')
                            ->label('Sisa Budget')
                            ->color('warning')
                            ->state(fn($record) => static::getHonorSummary($record)['sisa_budget_honor'])
                            ->money('IDR', locale: 'id'),
                    ])
                    ->columnSpanFull()
                    ->columns(5),

                Fieldset::make('Pencairan Honor via Menu Pengajuan Budget Event')
                    ->schema([
                        TextEntry::make('honor_pencairan_total')
                            ->label('Terdata')
                            ->color('primary')
                            ->state(fn($record) => static::getHonorSummary($record)['honor_pencairan_total'])
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('honor_pencairan_draft')
                            ->label('Draft')
                            ->color('gray')
                            ->state(fn($record) => static::getHonorSummary($record)['honor_pencairan_draft'])
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('honor_pencairan_submitted')
                            ->label('Submitted')
                            ->color('info')
                            ->state(fn($record) => static::getHonorSummary($record)['honor_pencairan_submitted'])
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('honor_pencairan_approved')
                            ->label('Approved')
                            ->color('success')
                            ->state(fn($record) => static::getHonorSummary($record)['honor_pencairan_approved'])
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('honor_pencairan_rejected')
                            ->label('Rejected')
                            ->color('danger')
                            ->state(fn($record) => static::getHonorSummary($record)['honor_pencairan_rejected'])
                            ->money('IDR', locale: 'id')
                            ->suffixAction(
                                Action::make('go_to_pencairan')
                                    ->label('Buka Menu Pencairan')
                                    ->tooltip('Buka Menu Pencairan')
                                    ->icon('heroicon-m-arrow-right')
                                    ->color('primary')
                                    ->url(fn($record) => TanggalPelaksanaanKegiatanResource::getUrl('view-pencairan', ['record' => $record]))
                            ),
                    ])
                    ->columnSpanFull()
                    ->columns(['default' => 2, 'sm' => 3, 'lg' => 5]),
            ]);
    }
}
