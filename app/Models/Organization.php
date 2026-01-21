<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Organization extends Model
{
    protected $table = 'organization';

    protected $fillable = [
        'nama_organization',
    ];

    public function bidang()
    {
        return $this->hasMany(Bidang::class, 'id_unit', 'id');
    }

    public function programKerja(): HasMany
    {
        return $this->hasMany(ProgramKerja::class, 'id_organization', 'id');
    }

    public function anggaranUnit()
    {
        return $this->hasManyThrough(
            AnggaranProgramKerja::class,
            ProgramKerja::class,
            'id_organization',
            'id_program_kerja',
            'id',
            'id'
        );
    }

    /**
     * Helper internal untuk menghitung budget secara efisien di level Database
     */
    private function calculateAnggaranUnitByStatus($status = null)
    {
        $query = $this->anggaranUnit();

        // Jika ada status, filter melalui tabel ProgramKerja (tabel perantara)
        if ($status) {
            $query->whereHas('programKerja', function ($q) use ($status) {
                $q->where('status_approval', $status);
            });
        }

        // Eksekusi SUM dan perkalian langsung di SQL (Sangat Cepat)
        return $query->sum(DB::raw('q1_kuantitas * q2_frekuensi * q3_volume * harga_satuan'));
    }

    // Accessor Total Tanpa Filter
    public function getTotalBudgetUnitAttribute()
    {
        return $this->calculateAnggaranUnitByStatus();
    }

    // Accessor Status Diajukan
    public function getTotalAnggaranDiajukanAttribute()
    {
        return $this->calculateAnggaranUnitByStatus(StatusApproval::DIAJUKAN_KE_PLH);
    }

    // Accessor Status Disetujui
    public function getTotalAnggaranDiapproveAttribute()
    {
        return $this->calculateAnggaranUnitByStatus(StatusApproval::DIAPPROVE_PLH);
    }
}
