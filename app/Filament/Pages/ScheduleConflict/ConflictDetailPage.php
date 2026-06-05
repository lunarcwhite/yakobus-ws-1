<?php

namespace App\Filament\Pages\ScheduleConflict;

use App\Models\Organization;
use App\Utils\ScheduleConflict\ConflictMatrixEngine;
use Filament\Pages\Page;

class ConflictDetailPage extends Page
{
    protected string $view = 'filament.pages.schedule-conflict.conflict-detail-page';

    protected static ?string $slug = 'conflict-detail/{unitA}/{unitB}';

    protected static bool $shouldRegisterNavigation = false;

    public Organization $unitA;
    public Organization $unitB;

    // 1. Tambahkan type-hint Organization pada parameter mount
    public function mount(Organization $unitA, Organization $unitB)
    {
        // 2. Livewire sudah otomatis melakukan findOrFail berdasarkan ID di URL.
        // Anda tinggal langsung men-assign datanya ke dalam properti.
        $this->unitA = $unitA;
        $this->unitB = $unitB;
    }

    public function getConflicts()
    {
        return app(ConflictMatrixEngine::class)
            ->buildConflictsBetween(
                $this->unitA->id,
                $this->unitB->id
            );
    }
}
