<?php

namespace App\Livewire;

use App\Models\Organization;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\ScheduleConflict\ConflictMatrixEngine;
use Filament\Widgets\Widget;

class ConflictMatrixWidget extends Widget
{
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

    protected function calculateConflictCount($unitA, $unitB, $checker)
    {
        /**
         * Ambil semua event milik Unit A
         */
        $eventsA = TanggalPelaksanaanKegiatan::query()
            ->whereHas('programKerja', function ($q) use ($unitA) {
                $q->where('id_organization', $unitA->id);
            })
            ->with([
                'programKerja.organization',
                'sasaranPeserta.jenjang',
            ])
            ->get();

        $totalConflicts = 0;

        foreach ($eventsA as $event) {

            $result = $checker->check(
                event: $event,
                bufferMinutes: 0
            );

            $conflicts = $result['conflicts'] ?? [];

            foreach ($conflicts as $conflict) {

                /**
                 * Ambil event lawan konflik
                 */
                if (($conflict['source_type'] ?? null) !== 'event') {
                    continue;
                }

                $opponentEventId = $conflict['source_id'] ?? null;

                if (!$opponentEventId) {
                    continue;
                }

                /**
                 * Ambil organization dari event lawan
                 */
                $opponentEvent = TanggalPelaksanaanKegiatan::query()
                    ->with('programKerja')
                    ->find($opponentEventId);

                $opponentOrgId = $opponentEvent?->programKerja?->id_organization;

                if ($opponentOrgId == $unitB->id) {
                    $totalConflicts++;
                }
            }
        }

        return $totalConflicts;
    }
}
