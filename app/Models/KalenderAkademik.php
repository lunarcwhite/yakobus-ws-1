<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KalenderAkademik extends Model
{
    protected $table = 'kalender_akademik';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope(column: 'id_tahun_pelajaran'));
    }

    protected $fillable = [
        'id_organization',
        'id_tahun_pelajaran',
        'nama_sekolah',
        'yayasan',
        'kategori_aktif',
        'show_conflicts',
    ];

    protected $casts = [
        'kategori_aktif' => 'array',
        'show_conflicts' => 'boolean',
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'id_organization');
    }

    public function tahunPelajaran()
    {
        return $this->belongsTo(TahunPelajaran::class, 'id_tahun_pelajaran');
    }

    public function programKerja()
    {
        return $this->belongsToMany(ProgramKerja::class, 'kalender_akademik_program_kerja', 'id_kalender_akademik', 'id_program_kerja')
                    ->withPivot('custom_name', 'hidden_events', 'custom_child_names');
    }
}
