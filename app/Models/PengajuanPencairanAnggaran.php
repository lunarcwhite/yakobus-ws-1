<?php

namespace App\Models;

use App\Enums\StatusApprovalPencairanAnggaran;
use Illuminate\Database\Eloquent\Model;

class PengajuanPencairanAnggaran extends Model
{
    protected $table = 'pengajuan_pencairan_anggarans';

    protected $fillable = [
        'id_group_cek',
        'id_tgl_frekuensi',
        'id_tanggal_pelaksanaan_kegiatan',
        'keterangan_kebutuhan_anggaran',
        'tanggal_dibutuhkan',
        'jenis_pencairan_anggaran',
        'total_pencairan',
        'submitted_at',
        'approved_at',
        'rejected_at',
        'status_approval',
    ];

    public ?int $_workingDaysCount = null;

    protected $casts = [
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'status_approval' => StatusApprovalPencairanAnggaran::class,
    ];

    public function groupCek()
    {
        return $this->belongsTo(GroupCek::class, 'id_group_cek');
    }

    public function tanggalFrekuensiPelaksanaanProject()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi');
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    /**
     * Get the user associated with the PengajuanPencairanAnggaran
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function ifJenisPengajuanPencairanAnggaranIsTransfer()
    {
        return $this->hasOne(IfJenisPengajuanPencairanAnggaranIsTransfer::class, 'id_pencairan_anggaran', 'id');
    }

    public function pengajuanAnggaranTambahan()
    {
        return $this->hasOne(PengajuanAnggaranTambahan::class, 'id_pengajuan_pencairan_anggaran', 'id');
    }

    public function rincianItemPencairanAnggaran()
    {
        return $this->hasMany(RincianItemPencairanAnggaran::class, 'id_pencairan_anggaran', 'id');
    }

    public function pengajuanAnggaranDiterima()
    {
        return $this->hasOne(PengajuanAnggaranDiterima::class, 'id_pengajuan_pencairan_anggaran', 'id');
    }

    public function pengajuanAnggaranDiambil()
    {
        return $this->hasMany(PengajuanAnggaranDiambil::class, 'id_pengajuan_pencairan_anggaran', 'id');
    }

    /**
     * CashIn pengembalian sisa pencairan (sumber_pengembalian='pencairan') yang link ke pencairan ini.
     */
    public function pengembalianCashIns()
    {
        return $this->hasMany(CashIn::class, 'id_pengajuan_pencairan_anggaran', 'id')
            ->where('sumber_pengembalian', \App\Utils\Budget\LpjBudgetHelper::SUMBER_PENCAIRAN);
    }

    public function catatanPengajuanPencairanAnggaran()
    {
        return $this->hasMany(CatatanPengajuanPencairanAnggaran::class, 'id_pencairan_anggaran', 'id');
    }

    public function realisasiAnggaran()
    {
        return $this->hasMany(RealisasiAnggaran::class, 'id_pencairan_anggaran', 'id');
    }

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope(customCallback: function ($builder, $currentId) {
            $builder->where(function ($query) use ($currentId) {
                $query->whereHas('tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($currentId) {
                    $q->where('id_tahun_pelajaran', $currentId);
                })->orWhereHas('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja', function ($q) use ($currentId) {
                    $q->where('id_tahun_pelajaran', $currentId);
                });
            });
        }));

        static::saved(function ($model) {
            \App\Utils\Budget\SisaBudgetHelper::clearRuntimeCache();
            $model->clearBudgetCache();
            \App\Utils\Budget\LpjBudgetHelper::syncTransferToRealisasi($model);
            \App\Utils\Cache\CacheStd::updateVersionKey('event_status_notification_revision');
        });

        static::deleted(function ($model) {
            \App\Utils\Budget\SisaBudgetHelper::clearRuntimeCache();
            $model->clearBudgetCache();
            \App\Utils\Budget\LpjBudgetHelper::syncTransferToRealisasi($model);
            \App\Utils\Cache\CacheStd::updateVersionKey('event_status_notification_revision');
        });
    }

    public function clearBudgetCache()
    {
        $this->rincianItemPencairanAnggaran->each(function ($rincian) {
            $anggaran = $rincian->anggaranProgramKerja;
            if ($anggaran && $anggaran->id_program_kerja) {
                $progKerja = $anggaran->programKerja;
                if ($progKerja && $progKerja->id_organization) {
                    \App\Utils\Cache\CacheStd::clearProgramKerjaCache(
                        $progKerja->id_organization,
                        $progKerja->id_tahun_pelajaran
                    );
                }
            }
        });
    }

    public function getOrganization()
    {
        if ($this->id_tgl_frekuensi) {
            return $this->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->organization;
        }
        if ($this->id_tanggal_pelaksanaan_kegiatan) {
            return $this->tanggalPelaksanaanKegiatan?->programKerja?->organization;
        }
        return null;
    }

    public function getTahunPelajaran()
    {
        if ($this->id_tgl_frekuensi) {
            return $this->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->tahunPelajaran;
        }
        if ($this->id_tanggal_pelaksanaan_kegiatan) {
            return $this->tanggalPelaksanaanKegiatan?->programKerja?->tahunPelajaran;
        }
        return null;
    }
}
