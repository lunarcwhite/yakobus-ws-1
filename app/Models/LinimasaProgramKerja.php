<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LinimasaProgramKerja extends Model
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
        'id_tanggal_pelaksanaan_kegiatan',
        'input_phase'
    ];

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

    public function tanggalPelaksanaanKegiatan(): BelongsTo
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }
}
