<?php

namespace App\Models;

use App\Enums\StatusRevisi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevisiProgramKerja extends Model
{
    protected $table = 'revisi_program_kerja';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));
    }

    protected $fillable = [
        'id_program_kerja',
        'bagian_yang_perlu_direvisi',
        'keterangan_revisi',
        'status_revisi',
        'id_user'
    ];

    protected $casts = [
        'status_revisi' => StatusRevisi::class,
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    /**
     * Get the user that owns the RevisiProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    public function balasanRevisiProgramKerja()
    {
        return $this->hasMany(BalasanRevisiProgramKerja::class, 'id_revisi_program_kerja', 'id');
    }
}
