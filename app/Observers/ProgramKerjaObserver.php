<?php

namespace App\Observers;

use App\Models\Organization;
use App\Models\ProgramKerja;
use Illuminate\Support\Carbon;

class ProgramKerjaObserver
{
    public function creating(ProgramKerja $programKerja): void
    {
        // === Generate kode_program_kerja ===
        if ($programKerja->tanggal_mulai_rentang_program) {
            $date = Carbon::parse($programKerja->tanggal_mulai_rentang_program);
            $year = $date->format('y');
            $month = $date->format('m');
        } else {
            $year = now()->format('y');
            $month = now()->format('m');
        }

        $bidang = $programKerja->bidang()->first();
        $kodeBidang = $bidang?->kode_bidang ?? 'XX';

        $count = ProgramKerja::count() + 1;

        $programKerja->kode_program_kerja = "{$year}/{$month}/{$kodeBidang}.{$count}";
    }

    /**
     * Handle the ProgramKerja "created" event.
     */
    public function created(ProgramKerja $programKerja): void
    {


        // Handle outcome after ProgramKerja exists
        foreach ($programKerja->outcome as $outcome) {
            if (empty($outcome->kode_outcome)) {
                $outcome->updateQuietly([
                    'kode_outcome' => $this->generateRandomCode(),
                ]);
            }
        }
    }

    public function updating(ProgramKerja $programKerja): void
    {
        // Check if either date or bidang changed
        if ($programKerja->isDirty(['tanggal_mulai_rentang_program', 'id_bidang'])) {
            $date = Carbon::parse($programKerja->tanggal_mulai_rentang_program);
            $year = $date->format('y');
            $month = $date->format('m');

            $bidang = $programKerja->bidang()->first();
            $kodeBidang = $bidang?->kode_bidang ?? 'XX';

            $count = ProgramKerja::where('id_bidang', $programKerja->id_bidang)->count();

            // overwrite the old code with the updated pattern
            $programKerja->kode_program_kerja = "{$year}/{$month}/{$kodeBidang}.{$count}";
        }
    }

    /**
     * Handle the ProgramKerja "updated" event.
     */
    public function updated(ProgramKerja $programKerja): void
    {
        if ($programKerja->isDirty('status_approval') || $programKerja->isDirty('id_organization')) {
            $oldOrgId = $programKerja->getOriginal('id_organization');
            $newOrgId = $programKerja->id_organization;

            $year = null;
            if ($programKerja->tanggal_mulai_rentang_program) {
                $year = Carbon::parse($programKerja->tanggal_mulai_rentang_program)->year;
            }

            if ($oldOrgId) {
                \App\Utils\Cache\CacheStd::clearProgramKerjaCache((int) $oldOrgId, $year);
            }
            if ($newOrgId && $newOrgId != $oldOrgId) {
                \App\Utils\Cache\CacheStd::clearProgramKerjaCache((int) $newOrgId, $year);
            }
        }
    }

    /**
     * Handle the ProgramKerja "deleted" event.
     */
    public function deleted(ProgramKerja $programKerja): void
    {
        $orgId = $programKerja->id_organization;
        $year = null;
        if ($programKerja->tanggal_mulai_rentang_program) {
            $year = Carbon::parse($programKerja->tanggal_mulai_rentang_program)->year;
        }

        if ($orgId) {
            \App\Utils\Cache\CacheStd::clearProgramKerjaCache((int) $orgId, $year);
        }
    }

    /**
     * Handle the ProgramKerja "restored" event.
     */
    public function restored(ProgramKerja $programKerja): void
    {
        //
    }

    /**
     * Handle the ProgramKerja "force deleted" event.
     */
    public function forceDeleted(ProgramKerja $programKerja): void
    {
        //
    }

    protected function generateRandomCode(int $length = 8): string
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

        return collect(range(1, $length))
            ->map(fn() => $chars[random_int(0, strlen($chars) - 1)])
            ->implode('');
    }
}
