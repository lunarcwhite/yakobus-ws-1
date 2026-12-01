<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RincianItemPencairanAnggaran extends Model
{
    protected $table = 'rincian_item_pencairan_anggarans';

    protected $fillable = [
        'id_pencairan_anggaran',
        'id_anggaran',
        'keterangan',
        'jumlah_pengajuan',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('pengajuanPencairanAnggaran'));

        static::saved(function ($model) {
            \App\Utils\Budget\SisaBudgetHelper::clearRuntimeCache();
            $model->updateParentTotal();
            $model->clearBudgetCache();

            // If id_pencairan_anggaran was changed, update the old parent too
            if ($model->wasChanged('id_pencairan_anggaran')) {
                $oldParentId = $model->getOriginal('id_pencairan_anggaran');
                if ($oldParentId) {
                    $oldParent = PengajuanPencairanAnggaran::withoutGlobalScopes()->find($oldParentId);
                    if ($oldParent) {
                        $oldTotal = (float) $oldParent->rincianItemPencairanAnggaran()->sum('jumlah_pengajuan');
                        if ((float) $oldParent->total_pencairan !== $oldTotal) {
                            $oldParent->update(['total_pencairan' => $oldTotal]);
                        }
                    }
                }
            }
        });

        static::deleted(function ($model) {
            \App\Utils\Budget\SisaBudgetHelper::clearRuntimeCache();
            $model->updateParentTotal();
            $model->clearBudgetCache();
        });
    }

    public function updateParentTotal()
    {
        $parent = $this->pengajuanPencairanAnggaran;
        if ($parent) {
            $total = (float) $parent->rincianItemPencairanAnggaran()->sum('jumlah_pengajuan');
            if ((float) $parent->total_pencairan !== $total) {
                $parent->update(['total_pencairan' => $total]);
            }
            \App\Utils\Budget\LpjBudgetHelper::syncTransferToRealisasi($parent);
        }
    }

    /**
     * Kecualikan rincian dari pengajuan pencairan yang berstatus rejected oleh Finance.
     */
    public function scopeExcludeRejectedPencairan($query)
    {
        return $query->whereDoesntHave('pengajuanPencairanAnggaran', function ($q) {
            $q->where('status_approval', \App\Enums\StatusApprovalPencairanAnggaran::DIREJECT_FINANCE);
        });
    }

    /**
     * Get the pengajuanPencairanAnggaran that owns the RincianItemPencairanAnggaran
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function pengajuanPencairanAnggaran()
    {
        return $this->belongsTo(PengajuanPencairanAnggaran::class, 'id_pencairan_anggaran', 'id');
    }

    /**
     * Get the anggaranProgramKerja that owns the RincianItemPencairanAnggaran
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function anggaranProgramKerja()
    {
        return $this->belongsTo(AnggaranProgramKerja::class, 'id_anggaran', 'id');
    }

    public function clearBudgetCache()
    {
        $anggaran = $this->anggaranProgramKerja;
        if ($anggaran && $anggaran->id_program_kerja) {
            $progKerja = $anggaran->programKerja;
            if ($progKerja && $progKerja->id_organization) {
                \App\Utils\Cache\CacheStd::clearProgramKerjaCache(
                    $progKerja->id_organization,
                    $progKerja->id_tahun_pelajaran
                );
            }
        }
    }
}
