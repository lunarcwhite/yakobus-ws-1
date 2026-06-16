<?php

namespace App\Models;

use App\Enums\StatusPerencanaan;
use Illuminate\Database\Eloquent\Model;

class TanggalFrekuensiPelaksanaanProject extends Model
{
    protected static function booted()
    {
        static::saved(fn () => \App\Utils\Cache\CacheStd::incrementProjectsCacheVersion());
        static::deleted(fn () => \App\Utils\Cache\CacheStd::incrementProjectsCacheVersion());
    }

    protected $casts = [
        'status_perencanaan' => StatusPerencanaan::class,
    ];

    protected $fillable = [
        'id_tanggal_pelaksanaan_kegiatan',
        'tanggal_mulai',
        'tanggal_selesai',
        'jam_mulai',
        'jam_selesai',
        'id_employee',
        'lokasi_kegiatan',
        'status_persiapan',
        'status_perencanaan',
        'nama_sub_kegiatan',
        'submitted_at',
        'is_active',
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function panitiaEvent()
    {
        return $this->hasMany(PanitiaEventFrekuensi::class, 'id_tgl_frekuensi', 'id');
    }

    public function daftarMateri()
    {
        return $this->hasMany(DaftarMateriEventFrekuensi::class, 'id_tgl_frekuensi', 'id');
    }

    public function daftarSdmNonPanitia()
    {
        return $this->hasMany(DaftarSDMEventFrekuensi::class, 'id_tgl_frekuensi', 'id');
    }

    public function kebutuhanEvent()
    {
        return $this->hasMany(KebutuhanEventFrekuensi::class, 'id_tgl_frekuensi');
    }

    public function rundownTanggal()
    {
        return $this->hasMany(RundownTanggalFrekuensi::class, 'id_tgl_frekuensi');
    }

    public function rundownEvent()
    {
        return $this->hasManyThrough(RundownEventFrekuensi::class, RundownTanggalFrekuensi::class, 'id_tgl_frekuensi', 'id_tanggal_rundown');
    }

    public function sasaranPeserta()
    {
        return $this->hasMany(SasaranPesertaEventFrekuensi::class, 'id_tgl_event_frekuensi');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }

    public function linimasaProgramKerja()
    {
        return $this->hasMany(LinimasaEventFrekuensi::class, 'id_tgl_frekuensi', 'id');
    }

    public function getSubmitBlockReason(): ?string
    {
        $linimasa = $this->linimasaProgramKerja()
            ->where('input_phase', 'Preparation')
            ->get();

        if ($linimasa->isEmpty()) {
            return "Perlu membuat linimasa persiapan terlebih dahulu";
        }

        $unfinishedCount = $linimasa->filter(fn($task) => $task->status != 1 || $task->aktual_selesai === null)->count();

        if ($unfinishedCount > 0) {
            return "Masih ada {$unfinishedCount} tugas persiapan yang belum divalidasi.";
        }

        return null;
    }

    public function panitiaEventPersiapan()
    {
        return $this->hasMany(PanitiaEventFrekuensiPersiapan::class, 'id_tgl_frekuensi', 'id');
    }

    public function daftarMateriPersiapan()
    {
        return $this->hasMany(DaftarMateriEventFrekuensiPersiapan::class, 'id_tgl_frekuensi', 'id');
    }

    public function daftarSdmPersiapan()
    {
        return $this->hasMany(DaftarSDMEventFrekuensiPersiapan::class, 'id_tgl_frekuensi', 'id');
    }

    public function kebutuhanEventPersiapan()
    {
        return $this->hasMany(KebutuhanEventFrekuensiPersiapan::class, 'id_tgl_frekuensi', 'id');
    }

    public function rundownPersiapan()
    {
        return $this->hasMany(RundownTanggalFrekuensiPersiapan::class, 'id_tgl_frekuensi', 'id');
    }

    public function rincianPeserta()
    {
        return $this->hasMany(RincianPesertaEventFrekuensi::class, 'id_tgl_frekuensi');
    }

    public function revisiPerencanaan()
    {
        return $this->hasMany(RevisiPerencanaan::class, 'id_tgl_frekuensi');
    }
}
