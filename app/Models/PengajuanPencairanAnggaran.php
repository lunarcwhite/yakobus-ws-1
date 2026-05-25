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

    public function catatanPengajuanPencairanAnggaran()
    {
        return $this->hasMany(CatatanPengajuanPencairanAnggaran::class, 'id_pencairan_anggaran', 'id');
    }
}
