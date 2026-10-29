<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Database\QueryUtils;
use App\Filament\Pages\ProgramKerja\InputProjectManajemen;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTanggalPelaksanaanKegiatans extends ListRecords
{
    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \App\Utils\Help\ContextualHelpAction::forPage(static::class),
            Action::make('create_project_manajemen')
                ->label('Input Project')
                ->icon('heroicon-m-plus-circle')
                ->color('primary')
                ->url(fn(): string => InputProjectManajemen::getUrl())
                ->visible(fn(): bool => auth()->user()?->hasRole(['MANAJEMEN', 'SUPER_ADMIN']) ?? false),
        ];
    }

    protected ?array $cachedTabBadgeCounts = null;

    protected function getTabBadgeCounts(): array
    {
        if ($this->cachedTabBadgeCounts !== null) {
            return $this->cachedTabBadgeCounts;
        }

        $baseQuery = TanggalPelaksanaanKegiatan::query()
            ->whereHas('programKerja', function ($q) {
                $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
            });

        $scopedQuery = QueryUtils::applyAccessControl($baseQuery, 'programKerja');

        $pendingFinanceValues = implode(',', StatusApprovalProposal::values(StatusApprovalProposal::pendingFinance()));
        $readyPersiapanValues = implode(',', StatusApprovalProposal::values(StatusApprovalProposal::readyForPersiapan()));
        $rejectedValues = implode(',', StatusApprovalProposal::values(StatusApprovalProposal::rejected()));
        $diajukanVal = StatusApprovalProposal::DIAJUKAN->value;

        $stats = (clone $scopedQuery)
            ->leftJoin('approval_proposal', 'approval_proposal.id_tanggal_pelaksanaan_kegiatan', '=', 'tanggal_pelaksanaan_kegiatan.id')
            ->selectRaw("
                COUNT(CASE WHEN approval_proposal.id IS NULL THEN 1 END) as belum_diajukan,
                COUNT(CASE WHEN approval_proposal.status_approved = {$diajukanVal} THEN 1 END) as head_division,
                COUNT(CASE WHEN approval_proposal.status_approved IN ({$pendingFinanceValues}) THEN 1 END) as finance,
                COUNT(CASE WHEN approval_proposal.status_approved IN ({$readyPersiapanValues}) THEN 1 END) as diapprove,
                COUNT(CASE WHEN approval_proposal.status_approved IN ({$rejectedValues}) THEN 1 END) as direject
            ")
            ->first();

        return $this->cachedTabBadgeCounts = [
            'belum_diajukan' => (int) ($stats->belum_diajukan ?? 0),
            'head_division' => (int) ($stats->head_division ?? 0),
            'finance' => (int) ($stats->finance ?? 0),
            'diapprove' => (int) ($stats->diapprove ?? 0),
            'direject' => (int) ($stats->direject ?? 0),
        ];
    }

    public function getTabs(): array
    {
        return [
            'Belum Diajukan' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(fn() => $this->getTabBadgeCounts()['belum_diajukan'])
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereHas('programKerja', function ($q) {
                        $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
                    })
                        ->whereDoesntHave('approvalProposal');
                }),
            'Diajukan ke Head division' => Tab::make()
                ->icon('heroicon-m-clipboard-document')
                ->hidden(auth()->user()->hasRole('MANAJEMEN'))
                ->badge(fn() => $this->getTabBadgeCounts()['head_division'])
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereHas('programKerja', function ($q) {
                        $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
                    })
                        ->whereHas('approvalProposal', function ($q) {
                            $q->where('status_approved', StatusApprovalProposal::DIAJUKAN);
                        });
                }),
            'Diajukan ke Finance' => Tab::make()
                ->icon('heroicon-m-document-arrow-up')
                ->badge(fn() => $this->getTabBadgeCounts()['finance'])
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereHas('programKerja', function ($q) {
                        $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
                    })
                        ->whereHas('approvalProposal', function ($q) {
                            $q->whereIn('status_approved', StatusApprovalProposal::pendingFinance());
                        });
                }),
            'Diapprove' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(fn() => $this->getTabBadgeCounts()['diapprove'])
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereHas('programKerja', function ($q) {
                        $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
                    })
                        ->whereHas('approvalProposal', function ($q) {
                            $q->whereIn('status_approved', StatusApprovalProposal::readyForPersiapan());
                        });
                }),
            'Direject' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(fn() => $this->getTabBadgeCounts()['direject'])
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereHas('programKerja', function ($q) {
                        $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
                    })
                        ->whereHas('approvalProposal', function ($q) {
                            $q->whereIn('status_approved', StatusApprovalProposal::rejected());
                        });
                }),
        ];
    }
}
