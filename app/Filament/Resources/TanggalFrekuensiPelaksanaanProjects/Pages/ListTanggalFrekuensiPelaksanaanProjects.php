<?php

namespace App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages;

use App\Enums\StatusPerencanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Database\QueryUtils;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Livewire\Attributes\Url;

class ListTanggalFrekuensiPelaksanaanProjects extends ListRecords
{
    protected static string $resource = TanggalFrekuensiPelaksanaanProjectResource::class;

    public const TAB_BELUM_DIAJUKAN = 'Belum Diajukan';
    public const TAB_SUBMITTED = 'Submitted';
    public const TAB_APPROVED = 'Approved';
    public const TAB_REJECTED = 'Rejected';

    #[Url(as: 'tab')]
    public ?string $activeTab = self::TAB_BELUM_DIAJUKAN;

    protected ?array $cachedTabBadgeCounts = null;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getTabBadgeCounts(): array
    {
        if ($this->cachedTabBadgeCounts !== null) {
            return $this->cachedTabBadgeCounts;
        }

        $baseQuery = TanggalFrekuensiPelaksanaanProject::query()->onlyRecurringPerencanaan();
        $scopedQuery = QueryUtils::applyAccessControl($baseQuery, 'tanggalPelaksanaanKegiatan.programKerja');

        $stats = (clone $scopedQuery)
            ->toBase()
            ->selectRaw('
                COUNT(CASE WHEN tanggal_frekuensi_pelaksanaan_projects.status_perencanaan IS NULL THEN 1 END) as belum_diajukan,
                COUNT(CASE WHEN tanggal_frekuensi_pelaksanaan_projects.status_perencanaan = ? THEN 1 END) as submitted,
                COUNT(CASE WHEN tanggal_frekuensi_pelaksanaan_projects.status_perencanaan = ? THEN 1 END) as approved,
                COUNT(CASE WHEN tanggal_frekuensi_pelaksanaan_projects.status_perencanaan = ? THEN 1 END) as rejected
            ', [
                StatusPerencanaan::SUBMITTED->value,
                StatusPerencanaan::APPROVED->value,
                StatusPerencanaan::REJECTED->value,
            ])
            ->first();

        return $this->cachedTabBadgeCounts = [
            'belum_diajukan' => (int) ($stats->belum_diajukan ?? 0),
            'submitted' => (int) ($stats->submitted ?? 0),
            'approved' => (int) ($stats->approved ?? 0),
            'rejected' => (int) ($stats->rejected ?? 0),
        ];
    }

    public function getTabs(): array
    {
        return [
            self::TAB_BELUM_DIAJUKAN => Tab::make()
                ->label(self::TAB_BELUM_DIAJUKAN)
                ->icon('heroicon-m-clipboard-document-list')
                ->badge(fn (): int => $this->getTabBadgeCounts()['belum_diajukan'])
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNull($query->qualifyColumn('status_perencanaan'))),

            self::TAB_SUBMITTED => Tab::make()
                ->label(StatusPerencanaan::SUBMITTED->getLabel())
                ->icon('heroicon-m-document-text')
                ->badge(fn (): int => $this->getTabBadgeCounts()['submitted'])
                ->badgeColor(StatusPerencanaan::SUBMITTED->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where($query->qualifyColumn('status_perencanaan'), StatusPerencanaan::SUBMITTED)),

            self::TAB_APPROVED => Tab::make()
                ->label(StatusPerencanaan::APPROVED->getLabel())
                ->icon('heroicon-m-clipboard-document-check')
                ->badge(fn (): int => $this->getTabBadgeCounts()['approved'])
                ->badgeColor(StatusPerencanaan::APPROVED->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where($query->qualifyColumn('status_perencanaan'), StatusPerencanaan::APPROVED)),

            self::TAB_REJECTED => Tab::make()
                ->label(StatusPerencanaan::REJECTED->getLabel())
                ->icon('heroicon-m-document-minus')
                ->badge(fn (): int => $this->getTabBadgeCounts()['rejected'])
                ->badgeColor(StatusPerencanaan::REJECTED->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where($query->qualifyColumn('status_perencanaan'), StatusPerencanaan::REJECTED)),
        ];
    }

    public function updatedActiveTab(): void
    {
        $tabs = $this->getCachedTabs();

        if (blank($this->activeTab) || ! array_key_exists($this->activeTab, $tabs)) {
            throw new InvalidArgumentException('Tab status perencanaan tidak valid.');
        }

        if (isset($this->table)) {
            parent::updatedActiveTab();
            $this->deselectAllTableRecords();
            $this->flushCachedTableRecords();
        }
    }

    protected function modifyQueryWithActiveTab(Builder $query): Builder
    {
        $tabs = $this->getCachedTabs();

        if (blank($this->activeTab) || ! array_key_exists($this->activeTab, $tabs)) {
            throw new InvalidArgumentException('Tab status perencanaan tidak valid.');
        }

        return $tabs[$this->activeTab]->modifyQuery($query);
    }
}
