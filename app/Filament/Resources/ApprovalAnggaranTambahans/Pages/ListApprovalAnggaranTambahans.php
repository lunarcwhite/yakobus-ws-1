<?php

namespace App\Filament\Resources\ApprovalAnggaranTambahans\Pages;

use App\Enums\StatusApprovalAnggaranTambahan;
use App\Filament\Resources\ApprovalAnggaranTambahans\ApprovalAnggaranTambahanResource;
use App\Models\PengajuanAnggaranTambahan;
use App\Utils\Database\QueryUtils;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListApprovalAnggaranTambahans extends ListRecords
{
    protected static string $resource = ApprovalAnggaranTambahanResource::class;

    public ?string $activeTab = 'Review KU';

    public function mount(): void
    {
        parent::mount();

        $user = auth()->user();
        if ($user?->hasRole('PLH') && !$user->hasRole('SUPER_ADMIN')) {
            $this->activeTab = 'Review ED';
        }
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getTabs(): array
    {
        return [
            'Review KU' => Tab::make()
                ->label('Review Kepala Unit')
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(function () {
                    $query = PengajuanAnggaranTambahan::query()
                        ->where('status_approval', StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT);
                    return QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja')->count() ?: null;
                })
                ->badgeColor('warning')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status_approval', StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT)),

            'Review ED' => Tab::make()
                ->label('Review ED')
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(function () {
                    $query = PengajuanAnggaranTambahan::query()
                        ->where('status_approval', StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR);
                    return QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja')->count() ?: null;
                })
                ->badgeColor('danger')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status_approval', StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR)),

            'Disetujui' => Tab::make()
                ->label('Disetujui')
                ->icon('heroicon-m-check-badge')
                ->badge(function () {
                    $query = PengajuanAnggaranTambahan::query()
                        ->where('status_approval', StatusApprovalAnggaranTambahan::DIAPPROVE_EXECUTIVE_DIRECTOR);
                    return QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja')->count() ?: null;
                })
                ->badgeColor('success')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status_approval', StatusApprovalAnggaranTambahan::DIAPPROVE_EXECUTIVE_DIRECTOR)),

            'Ditolak' => Tab::make()
                ->label('Ditolak')
                ->icon('heroicon-m-x-circle')
                ->badge(function () {
                    $query = PengajuanAnggaranTambahan::query()
                        ->whereIn('status_approval', [
                            StatusApprovalAnggaranTambahan::DIREJECT_KEPALA_UNIT,
                            StatusApprovalAnggaranTambahan::DIREJECT_EXECUTIVE_DIRECTOR,
                        ]);
                    return QueryUtils::applyAccessControl($query, 'tanggalPelaksanaanKegiatan.programKerja')->count() ?: null;
                })
                ->badgeColor('gray')
                ->modifyQueryUsing(fn(Builder $query) => $query->whereIn('status_approval', [
                    StatusApprovalAnggaranTambahan::DIREJECT_KEPALA_UNIT,
                    StatusApprovalAnggaranTambahan::DIREJECT_EXECUTIVE_DIRECTOR,
                ])),

            'Semua' => Tab::make()
                ->label('Semua')
                ->icon('heroicon-m-rectangle-stack'),
        ];
    }
}
