<?php

namespace App\Models;

use App\Enums\JenisPengembalian;
use Illuminate\Database\Eloquent\Model;

class Defisit extends Model
{
    protected $fillable = [
        'id_tanggal_frekuensi_pelaksanaan_project',
        'id_pengajuan_pencairan_anggaran',
        'jumlah_defisit',
        'jenis_pembayaran',
        'tanggal_pembayaran',
        'id_bukti_pengeluaran',
        'sumber_defisit',
        'no_lpj',
    ];

    protected $casts = [
        'jenis_pembayaran' => JenisPengembalian::class,
    ];

    public function tanggalFrekuensiPelaksanaanProject()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tanggal_frekuensi_pelaksanaan_project');
    }

    public function pengajuanPencairanAnggaran()
    {
        return $this->belongsTo(PengajuanPencairanAnggaran::class, 'id_pengajuan_pencairan_anggaran');
    }

    public function buktiPengeluaran()
    {
        return $this->belongsTo(BuktiPengeluaran::class, 'id_bukti_pengeluaran');
    }

    public function transferDefisit()
    {
        return $this->hasOne(TransferDefisit::class, 'id_defisit');
    }

    protected static function booted(): void
    {
        parent::booted();

        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja'));

        static::saving(function ($model) {
            // Auto generate BuktiPengeluaran if cash and > 500,000
            if ($model->jenis_pembayaran === JenisPengembalian::CASH && (float) $model->jumlah_defisit > 500000) {
                if (empty($model->id_bukti_pengeluaran)) {
                    $bukti = BuktiPengeluaran::create([
                        'tanggal' => $model->tanggal_pembayaran ?: now(),
                        'keterangan' => 'Otomatis dibuat untuk Defisit event dengan pengeluaran > Rp 500.000',
                    ]);
                    $model->id_bukti_pengeluaran = $bukti->id;
                }
            }

            // Auto generate No. LPJ / Kwitansi Defisit
            if (empty($model->no_lpj)) {
                $model->no_lpj = \App\Utils\Kwitansi\KwitansiGenerator::generateForDefisit($model);
            }
        });
    }
}
