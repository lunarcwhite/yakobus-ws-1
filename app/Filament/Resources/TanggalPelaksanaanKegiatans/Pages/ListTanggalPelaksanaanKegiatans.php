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
            Action::make('create_project_manajemen')
                ->label('Input Project')
                ->icon('heroicon-m-plus-circle')
                ->color('primary')
                ->url(fn(): string => InputProjectManajemen::getUrl())
                ->visible(fn(): bool => auth()->user()?->hasRole(['MANAJEMEN', 'SUPER_ADMIN']) ?? false),
        ];
    }

    public function getTabs(): array
    {
        return [
            'Belum Diajukan' => Tab::make()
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
            'Diajukan ke Head division' => Tab::make()
                ->icon('heroicon-m-clipboard-document')
                ->hidden(auth()->user()->hasRole('MANAJEMEN'))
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
            'Diajukan ke Finance' => Tab::make()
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
            'Diapprove' => Tab::make()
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
            'Direject' => Tab::make()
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
