<?php

namespace App\Filament\Widgets\Konflik;

use App\Models\Organization;
use App\Utils\ScheduleConflict\ConflictMatrixEngine;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Widgets\Widget;

class ConflictMatrixWidget extends Widget
{
    use HasPageShield;

    protected static ?string $chartId = 'ConflictMatrixWidget';

    protected string $view = 'livewire.conflict-matrix-widget';

    protected int|string|array $columnSpan = 'full';

    public function getMatrixData()
    {
        $engine = app(ConflictMatrixEngine::class);

        $userOrgId = auth()->user()->id_organization;

        $allUnits = Organization::yangPerluDitampilkan()->get();

        $rowUnits = $userOrgId
            ? $allUnits->where('id', $userOrgId)
            : $allUnits;

        $matrix = $engine->buildMatrix($allUnits);

        return [
            'rowUnits' => $rowUnits,
            'colUnits' => $allUnits,
            'matrix'   => $matrix,
        ];
    }
}
