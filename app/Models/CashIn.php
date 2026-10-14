<?php

namespace App\Models;

use App\Enums\JenisPengembalian;
use Illuminate\Database\Eloquent\Model;

class CashIn extends Model
{
    protected $fillable = [
        'id_tanggal_frekuensi_pelaksanaan_project',
        'id_pengajuan_pencairan_anggaran',
        'jumlah_yang_dikembalikan',
        'jenis_pengembalian',
        'tanggal_pengembalian',
        'id_bukti_penerimaan',
        'sumber_pengembalian',
        'no_lpj',
    ];

    protected $casts = [
        'jenis_pengembalian' => JenisPengembalian::class,
    ];

    public function tanggalFrekuensiPelaksanaanProject()
    {
        return $this->belongsTo(TanggalFrekuensiPelaksanaanProject::class, 'id_tanggal_frekuensi_pelaksanaan_project');
    }

    public function pengajuanPencairanAnggaran()
    {
        return $this->belongsTo(PengajuanPencairanAnggaran::class, 'id_pengajuan_pencairan_anggaran');
    }

    public function buktiPenerimaan()
    {
        return $this->belongsTo(BuktiPenerimaan::class, 'id_bukti_penerimaan');
    }

    public function transferCashIn()
    {
        return $this->hasOne(TransferCashIn::class, 'id_cash_in');
    }

    protected static function booted(): void
    {
        parent::booted();

        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja'));

        static::saving(function ($model) {
            // Auto generate BuktiPenerimaan if > 500,000 (baik CASH maupun TRANSFER)
            $jenisPengembalian = JenisPengembalian::fromValue($model->jenis_pengembalian);
            if ($jenisPengembalian !== null && (float) $model->jumlah_yang_dikembalikan > 500000) {
                if (empty($model->id_bukti_penerimaan)) {
                    $bukti = BuktiPenerimaan::create([
                        'tanggal' => $model->tanggal_pengembalian ?: now(),
                        'keterangan' => 'Otomatis dibuat untuk CashIn event dengan pengembalian > Rp 500.000',
                    ]);
                    $model->id_bukti_penerimaan = $bukti->id;
                }
            }

            // Auto generate No. LPJ (kwitansi receipt)
            if (empty($model->no_lpj)) {
                $model->no_lpj = \App\Utils\Kwitansi\KwitansiGenerator::generateForCashIn($model);
            }
        });

        static::saved(function ($model) {
            \App\Utils\Budget\SisaBudgetHelper::clearRuntimeCache();
        });

        static::deleted(function ($model) {
            \App\Utils\Budget\SisaBudgetHelper::clearRuntimeCache();
        });
    }
}
