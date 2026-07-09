<?php

namespace App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages;

use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Database\QueryUtils;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTanggalPelaksanaanKegiatans extends ListRecords
{
    protected static string $resource = TanggalPelaksanaanKegiatanResource::class;

    public function getTabs(): array
    {
        return [
            'Not Submitted' => Tab::make()
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(function () {
                    $query = TanggalPelaksanaanKegiatan::query()->whereHas('programKerja', function ($q) {
                        $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
                    })->whereDoesntHave('approvalProposal');

                    return QueryUtils::applyAccessControl($query, 'programKerja')->count();
                })
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereHas('programKerja', function ($q) {
                        $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
                    })
                        ->whereDoesntHave('approvalProposal');
                }),
            'Submitted to Head Division' => Tab::make()
                ->icon('heroicon-m-clipboard-document')
                ->badge(function () {
                    $query = TanggalPelaksanaanKegiatan::query()->whereHas('programKerja', function ($q) {
                        $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
                    })
                        ->whereHas('approvalProposal', function ($q) {
                            $q->where('status_approved', StatusApprovalProposal::DIAJUKAN);
                        });

                    return QueryUtils::applyAccessControl($query, 'programKerja')->count();
                })
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereHas('programKerja', function ($q) {
                        $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
                    })
                        ->whereHas('approvalProposal', function ($q) {
                            $q->where('status_approved', StatusApprovalProposal::DIAJUKAN);
                        });
                }),
            'Submitted to Finance' => Tab::make()
                ->icon('heroicon-m-document-arrow-up')
                ->badge(function () {
                    $query = TanggalPelaksanaanKegiatan::query()->whereHas('programKerja', function ($q) {
                        $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
                    })
                        ->whereHas('approvalProposal', function ($q) {
                            $q->whereIn('status_approved', StatusApprovalProposal::pendingFinance());
                        });

                    return QueryUtils::applyAccessControl($query, 'programKerja')->count();
                })
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereHas('programKerja', function ($q) {
                        $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
                    })
                        ->whereHas('approvalProposal', function ($q) {
                            $q->whereIn('status_approved', StatusApprovalProposal::pendingFinance());
                        });
                }),
            'Approved' => Tab::make()
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(function () {
                    $query = TanggalPelaksanaanKegiatan::query()->whereHas('programKerja', function ($q) {
                        $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
                    })
                        ->whereHas('approvalProposal', function ($q) {
                            $q->whereIn('status_approved', StatusApprovalProposal::readyForPersiapan());
                        });

                    return QueryUtils::applyAccessControl($query, 'programKerja')->count();
                })
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereHas('programKerja', function ($q) {
                        $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
                    })
                        ->whereHas('approvalProposal', function ($q) {
                            $q->whereIn('status_approved', StatusApprovalProposal::readyForPersiapan());
                        });
                }),
            'Rejected' => Tab::make()
                ->icon('heroicon-m-document-minus')
                ->badge(function () {
                    $query = TanggalPelaksanaanKegiatan::query()->whereHas('programKerja', function ($q) {
                        $q->where('status_approval', StatusApproval::DIAPPROVE_PLH);
                    })
                        ->whereHas('approvalProposal', function ($q) {
                            $q->whereIn('status_approved', StatusApprovalProposal::rejected());
                        });

                    return QueryUtils::applyAccessControl($query, 'programKerja')->count();
                })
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
