<?php

namespace App\Observers;

use App\Models\Outcome;

class OutcomeObserver
{
    /**
     * Handle the Outcome "created" event.
     */
    public function created(Outcome $outcome): void
    {
        //
    }

    public function creating(Outcome $outcome): void
    {
        if (empty($outcome->kode_outcome)) {
            $outcome->kode_outcome = $this->generateRandomCode();
        }
    }

    protected function generateRandomCode(int $length = 8): string
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

        return collect(range(1, $length))
            ->map(fn () => $chars[random_int(0, strlen($chars) - 1)])
            ->implode('');
    }

    /**
     * Handle the Outcome "updated" event.
     */
    public function updated(Outcome $outcome): void
    {
        //
    }

    /**
     * Handle the Outcome "deleted" event.
     */
    public function deleted(Outcome $outcome): void
    {
        //
    }

    /**
     * Handle the Outcome "restored" event.
     */
    public function restored(Outcome $outcome): void
    {
        //
    }

    /**
     * Handle the Outcome "force deleted" event.
     */
    public function forceDeleted(Outcome $outcome): void
    {
        //
    }
}
