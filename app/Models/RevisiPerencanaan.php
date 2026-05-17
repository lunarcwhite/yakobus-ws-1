<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevisiPerencanaan extends Model
{
    protected $table = 'revisi_perencanaan';

    protected $fillable = [
        'id_tgl_frekuensi',
        'keterangan_revisi',
        'id_user'
    ];

    public function tanggalFrekuensi()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }
}
