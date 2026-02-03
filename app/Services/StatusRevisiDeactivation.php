<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Throwable;

class StatusRevisiDeactivation
{
    /**
     * Update status revisi dengan perlindungan database transaction.
     * * @param mixed $record
     * @throws Throwable
     */
    public function update($record): void
    {
        DB::transaction(function () use ($record) {
            // Menggunakan null-safe operator agar tidak error jika relasi null
            $record->revisiProgramKerja?->update([
                'status_revisi' => 0
            ]);
        });
    }
}
