<?php

namespace App\Models;

use App\Enums\StatusApprovalAnggaranTambahan;
use App\Models\Scopes\ActiveTahunPelajaranScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PengajuanAnggaranTambahan extends Model
{
    protected $table = 'pengajuan_anggaran_tambahans';

    protected $fillable = [
        'id_tanggal_pelaksanaan_kegiatan',
        'id_tgl_frekuensi',
        'keterangan_kebutuhan',
        'tanggal_dibutuhkan',
        'jenis_pencairan_anggaran',
        'total_nominal',
        'status_approval',
        'submitted_at',
        'approved_kepala_unit_at',
        'approved_ed_at',
        'rejected_at',
        'alasan_reject',
        'id_pengajuan_pencairan_anggaran',
        'created_by',
    ];

    protected $casts = [
        'status_approval' => StatusApprovalAnggaranTambahan::class,
        'tanggal_dibutuhkan' => 'date',
        'submitted_at' => 'datetime',
        'approved_kepala_unit_at' => 'datetime',
        'approved_ed_at' => 'datetime',
        'rejected_at' => 'datetime',
        'total_nominal' => 'decimal:5',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new ActiveTahunPelajaranScope('tanggalPelaksanaanKegiatan.programKerja'));

        static::creating(function ($model) {
            if (!$model->created_by && auth()->check()) {
                $model->created_by = auth()->id();
            }
        });
    }

    public function tanggalPelaksanaanKegiatan(): BelongsTo
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function tanggalFrekuensiPelaksanaanProject(): BelongsTo
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tgl_frekuensi');
    }

    public function pengajuanPencairanAnggaran(): BelongsTo
    {
        return $this->belongsTo(PengajuanPencairanAnggaran::class, 'id_pengajuan_pencairan_anggaran');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rincianItems(): HasMany
    {
        return $this->hasMany(RincianPengajuanAnggaranTambahan::class, 'id_pengajuan_anggaran_tambahan', 'id');
    }

    public function transferInfo(): HasOne
    {
        return $this->hasOne(PengajuanAnggaranTambahanTransfer::class, 'id_pengajuan_anggaran_tambahan', 'id');
    }

    public function recalculateTotal(): void
    {
        $total = (float) $this->rincianItems()->sum('jumlah_pengajuan');
        $this->updateQuietly(['total_nominal' => $total]);
    }
}
