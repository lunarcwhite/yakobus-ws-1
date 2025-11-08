<?php

namespace App\Observers;

use App\Models\AktivitasKunci;

class AktivitasKunciObserver
{
    /**
     * Handle the AktivitasKunci "created" event.
     */
    public function creating(AktivitasKunci $aktivitasKunci): void
    {
        if (empty($aktivitasKunci->kode_aktivitas_kunci)) {
            $aktivitasKunci->kode_aktivitas_kunci = $this->generateRandomCode();
        }
    }

    protected function generateRandomCode(int $length = 8): string
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

        return collect(range(1, $length))
            ->map(fn () => $chars[random_int(0, strlen($chars) - 1)])
            ->implode('');
    }

    public function created(AktivitasKunci $aktivitasKunci): void
    {
        //
    }

    /**
     * Handle the AktivitasKunci "updated" event.
     */
    public function updated(AktivitasKunci $aktivitasKunci): void
    {
        //
    }

    /**
     * Handle the AktivitasKunci "deleted" event.
     */
    public function deleted(AktivitasKunci $aktivitasKunci): void
    {
        //
    }

    /**
     * Handle the AktivitasKunci "restored" event.
     */
    public function restored(AktivitasKunci $aktivitasKunci): void
    {
        //
    }

    /**
     * Handle the AktivitasKunci "force deleted" event.
     */
    public function forceDeleted(AktivitasKunci $aktivitasKunci): void
    {
        //
    }
}
