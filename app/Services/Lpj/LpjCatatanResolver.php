<?php

namespace App\Services\Lpj;

use App\Enums\ReviewNoteStatus;
use App\Models\ApprovalLpj;
use App\Models\ReviewNote;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\User;
use App\Services\ReviewNotes\ReviewNoteService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class LpjCatatanResolver
{
    /**
     * PIC/PIC_EVENT yang ditugaskan boleh menandai catatan LPJ selesai.
     * Fail-closed: user/record/assignment/status tak sesuai -> false.
     */
    public function canResolve(?User $user, ?Model $record): bool
    {
        if (! $user || ! $record instanceof TanggalFrekuensiPelaksanaanProject) {
            return false;
        }

        if (! $user->hasRole(['PIC', 'PIC_EVENT'])) {
            return false;
        }

        $employeeId = $user->employee?->id;
        if ($employeeId === null) {
            return false;
        }

        $freqEmployeeId = $record->id_employee;
        $kegiatanEmployeeId = $record->tanggalPelaksanaanKegiatan?->id_employee;

        $assigned = ($freqEmployeeId !== null && (int) $freqEmployeeId === (int) $employeeId)
            || ($kegiatanEmployeeId !== null && (int) $kegiatanEmployeeId === (int) $employeeId);

        if (! $assigned) {
            return false;
        }

        return $this->openNotes($record)->isNotEmpty();
    }

    /**
     * Catatan umum LPJ (section lpj) yang masih OPEN pada satu frekuensi.
     */
    public function openNotes(TanggalFrekuensiPelaksanaanProject $frekuensi): Collection
    {
        $approval = $frekuensi->approvalLpj;

        if (! $approval) {
            return collect();
        }

        return $approval->morphMany(ReviewNote::class, 'notable')
            ->whereNull('parent_id')
            ->where('status', ReviewNoteStatus::OPEN)
            ->where('section', 'lpj')
            ->get();
    }

    /**
     * Riwayat seluruh catatan root pada satu ApprovalLpj (terbaru dulu),
     * untuk modal aksi dan section detail. Record null/bukan LPJ -> kosong.
     */
    public function history(?Model $record): Collection
    {
        if (! $record instanceof ApprovalLpj) {
            return collect();
        }

        return $record->morphMany(ReviewNote::class, 'notable')
            ->whereNull('parent_id')
            ->with(['user', 'replies.user'])
            ->latest()
            ->get();
    }

    /**
     * Tandai seluruh catatan LPJ selesai. Kembalikan jumlah note yang di-resolve.
     * Status LPJ dan catatan reject tidak tersentuh.
     */
    public function resolve(?User $user, ?Model $record): int
    {
        if (! $this->canResolve($user, $record)) {
            return 0;
        }

        $count = 0;

        foreach ($this->openNotes($record) as $note) {
            app(ReviewNoteService::class)->resolveNote($note);
            $count++;
        }

        return $count;
    }
}
