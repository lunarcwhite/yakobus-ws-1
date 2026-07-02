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

        static::updating(function ($record) {
            if ($record->isDirty('bukti_kehadiran')) {
                $oldFile = $record->getOriginal('bukti_kehadiran');
                if ($oldFile && \Illuminate\Support\Facades\Storage::disk('public')->exists($oldFile)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($oldFile);
                }
            }
        });

        static::deleted(function ($record) {
            if ($record->bukti_kehadiran && \Illuminate\Support\Facades\Storage::disk('public')->exists($record->bukti_kehadiran)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($record->bukti_kehadiran);
            }
        });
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
        'pelaksanaan_submitted_at',
        'lpj_submitted_at',
        'is_active',
        'bukti_kehadiran',
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function panitiaEvent()
    {
        return $this->hasMany(PanitiaEventFrekuensi::class, 'id_tgl_frekuensi', 'id');
    }

    public function outputKunciFrekuensiKegiatan()
    {
        return $this->hasMany(OutputKunciFrekuensiKegiatan::class, 'id_tgl_frekuensi');
    }

    public function tujuanEventFrekuensi()
    {
        return $this->hasMany(TujuanEventFrekuensi::class, 'id_tgl_event_frekuensi');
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

    public function rincianKebutuhanEventPersiapan()
    {
        return $this->hasManyThrough(
            RincianKebutuhanEventFrekuensiPersiapan::class,
            KebutuhanEventFrekuensiPersiapan::class,
            'id_tgl_frekuensi',
            'id_kebutuhan_event_persiapan',
            'id',
            'id'
        );
    }

    public function rundownPersiapan()
    {
        return $this->hasMany(RundownTanggalFrekuensiPersiapan::class, 'id_tgl_frekuensi', 'id');
    }

    public function rundownEventPersiapan()
    {
        return $this->hasManyThrough(
            RundownEventFrekuensiPersiapan::class,
            RundownTanggalFrekuensiPersiapan::class,
            'id_tgl_frekuensi',
            'id_tanggal_rundown_persiapan',
            'id',
            'id'
        );
    }

    public function rincianPeserta()
    {
        return $this->hasMany(RincianPesertaEventFrekuensi::class, 'id_tgl_frekuensi');
    }

    public function aktorPanitia()
    {
        return $this->hasManyThrough(
            AktorPanitiaFrekuensiPersiapan::class,
            PanitiaEventFrekuensiPersiapan::class,
            'id_tgl_frekuensi',
            'id_panitia_frekuensi_persiapan',
            'id',
            'id'
        );
    }

    public function aktorSdm()
    {
        return $this->hasManyThrough(
            AktorSdmEventFrekuensiPersiapan::class,
            DaftarSDMEventFrekuensiPersiapan::class,
            'id_tgl_frekuensi',
            'id_daftar_sdm_frekuensi_persiapan',
            'id',
            'id'
        );
    }

    public function revisiPerencanaan()
    {
        return $this->hasMany(RevisiPerencanaan::class, 'id_tgl_frekuensi');
    }

    public function realisasiAnggaran()
    {
        return $this->hasMany(RealisasiAnggaran::class, 'id_tgl_frekuensi', 'id');
    }

    public function approvalLpj()
    {
        return $this->hasOne(ApprovalLpj::class, 'id_tgl_frekuensi');
    }

    public function penggunaanAnggaran()
    {
        return $this->hasMany(PenggunaanAnggaran::class, 'id_tanggal_frekuensi_pelaksanaan_project', 'id');
    }

    public function pengajuanPencairanAnggaran()
    {
        return $this->hasMany(PengajuanPencairanAnggaran::class, 'id_tgl_frekuensi', 'id');
    }

    public function notaPenggunaanAnggaran()
    {
        return $this->hasMany(NotaPenggunaanAnggaran::class, 'id_tanggal_frekuensi_pelaksanaan_project', 'id');
    }

    public function notaRealisasiAnggaran()
    {
        return $this->hasMany(NotaRealisasiAnggaran::class, 'id_tanggal_frekuensi_pelaksanaan_project', 'id');
    }

    public function cashIns()
    {
        return $this->hasMany(CashIn::class, 'id_tanggal_frekuensi_pelaksanaan_project', 'id');
    }
}
