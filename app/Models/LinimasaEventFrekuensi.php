<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class LinimasaEventFrekuensi extends Model
{
    protected $fillable = [
        'id_aktivitas_kunci',
        'id_employee',
        'rencana_mulai',
        'rencana_selesai',
        'kegiatan',
        'output',
        'aktual_selesai',
        'url_file',
        'status',
        'id_tgl_frekuensi',
        'input_phase',
        'slug'
    ];

    public ?int $_daysLeft = null;

    protected static function booted(): void
    {
        // 0. Auto-complete status dan aktual_selesai jika ada url_file terlampir
        static::saving(function ($record) {
            if (!empty($record->url_file)) {
                $record->status = 1;
                if (empty($record->aktual_selesai)) {
                    $record->aktual_selesai = now()->toDateString();
                }
            } elseif ($record->exists && empty($record->url_file) && !empty($record->getOriginal('url_file'))) {
                $record->status = 0;
                $record->aktual_selesai = null;
            }
        });

        // 1. Hapus file lama jika user mengupload file baru (Edit/Replace)
        // atau jika user menghapus file dari form (menekan tanda X)
        static::updating(function ($record) {
            // Cek apakah kolom 'url_file' mengalami perubahan
            if ($record->isDirty('url_file')) {
                // Ambil nama file yang lama
                $oldFile = $record->getOriginal('url_file');

                // Jika file lama ada, hapus dari storage 'public'
                if ($oldFile && Storage::disk('public')->exists($oldFile)) {
                    Storage::disk('public')->delete($oldFile);
                }
            }
        });

        // 2. Hapus file jika baris data dihapus (Delete Record)
        static::deleted(function ($record) {
            // Jika ada file terlampir, hapus dari storage
            if ($record->url_file && Storage::disk('public')->exists($record->url_file)) {
                Storage::disk('public')->delete($record->url_file);
            }

            // Sync parent submitted_at
            $record->checkAndUpdateParentSubmission();
            $record->checkAndUpdateParentExecution();
        });

        // 3. Sync parent submitted_at ketika data disimpan (created/updated)
        static::saved(function ($record) {
            $record->checkAndUpdateParentSubmission();
            $record->checkAndUpdateParentExecution();
        });
    }

    /**
     * Get the user that owns the LinimasaProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }

    /**
     * Get the aktivitasKunci that owns the LinimasaProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function aktivitasKunci(): BelongsTo
    {
        return $this->belongsTo(AktivitasKunci::class, 'id_aktivitas_kunci', 'id');
    }

    public function tanggalFrekuensi(): BelongsTo
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi', 'id');
    }

    /**
     * Check if all preparation tasks for the parent are completed, and update submitted_at.
     */
    public function checkAndUpdateParentSubmission(): void
    {
        // Fetch parent freshly from database to avoid stale cached properties
        $parent = $this->tanggalFrekuensi()->first();
        if (!$parent) {
            return;
        }

        // Ambil semua linimasa event fase persiapan (Preparation) untuk parent ini
        $linimasa = $parent->linimasaProgramKerja()
            ->where('input_phase', 'Preparation')
            ->get();

        if ($linimasa->isEmpty()) {
            if ($parent->status_persiapan !== null) {
                $parent->update(['status_persiapan' => null]);
            }
            return;
        }

        // Cek apakah semua statusnya bernilai 1
        $allFinished = $linimasa->every(fn($task) => (int)$task->status === 1);

        if ($allFinished) {
            if ($parent->status_persiapan === null) {
                $parent->update(['status_persiapan' => 1]);
            }
        } else {
            if ($parent->status_persiapan !== null) {
                $parent->update(['status_persiapan' => null]);
            }
        }
    }

    /**
     * Check if any task in Implementation and Monitoring is unfinished, and reset pelaksanaan_submitted_at if so.
     */
    public function checkAndUpdateParentExecution(): void
    {
        $parent = $this->tanggalFrekuensi()->first();
        if (!$parent || $parent->pelaksanaan_submitted_at === null) {
            return;
        }

        $linimasa = $parent->linimasaProgramKerja()
            ->where('input_phase', 'Implementation and Monitoring')
            ->get();

        $hasUnfinished = $linimasa->isEmpty() || $linimasa->contains(fn($task) => (int)$task->status !== 1 || $task->aktual_selesai === null);

        if ($hasUnfinished) {
            $parent->update(['pelaksanaan_submitted_at' => null]);
        }
    }
}
