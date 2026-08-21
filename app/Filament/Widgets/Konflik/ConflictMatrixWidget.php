<?php

namespace App\Filament\Widgets\Konflik;

use App\Models\Organization;
use App\Utils\ScheduleConflict\ConflictMatrixEngine;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Widgets\Widget;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
 
class ConflictMatrixWidget extends Widget
{
    use HasPageShield;
    use InteractsWithPageFilters;
 
    protected static ?string $chartId = 'ConflictMatrixWidget';
 
    protected string $view = 'livewire.conflict-matrix-widget';
 
    protected int|string|array $columnSpan = 'full';
 
    public function __get($property): mixed
    {
        if ($property === 'filters') {
            return $this->pageFilters ?? [];
        }
 
        return parent::__get($property);
    }
 
    public function getMatrixData()
    {
        $engine = app(ConflictMatrixEngine::class);

        $user = auth()->user();
        $orgId = $this->filters['organization_id'] ?? $this->filters['id_organization'] ?? null;
        if ($orgId === '') {
            $orgId = null;
        }

        $tahunPelajaran = $this->filters['tahun_pelajaran'] ?? null;
        if ($tahunPelajaran) {
            $engine->eventQueryModifier = function ($query) use ($tahunPelajaran) {
                $query->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                    ->whereHas('programKerja', function ($q) use ($tahunPelajaran) {
                        $q->withoutGlobalScope(\App\Models\Scopes\ActiveTahunPelajaranScope::class)
                          ->where('id_tahun_pelajaran', $tahunPelajaran);
                    });
            };
        }

        $version = \App\Utils\Cache\CacheStd::getCacheVersion();
        $key = \App\Utils\Cache\CacheStd::key('conflict_matrix_data', $orgId ?? 'all', $tahunPelajaran ?? 'all', $version);

        return \App\Utils\Cache\CacheStd::remember($key, function () use ($engine, $orgId, $user) {
            $allUnits = Organization::yangPerluDitampilkan()->get();

            $rowUnits = $orgId
                ? $allUnits->where('id', $orgId)
                : ($user->organizationId() ? $allUnits->whereIn('id', $user->organizationIds()) : $allUnits);

            $matrix = $engine->buildMatrix($allUnits);

            return [
                'rowUnits' => $rowUnits,
                'colUnits' => $allUnits,
                'matrix'   => $matrix,
            ];
        }, 60);
    }
}
