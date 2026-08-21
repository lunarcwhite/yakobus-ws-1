<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Siswa extends Model
{
    protected $fillable = [
        'nama_lengkap',
        'nis',
        'jenis_kelamin',
        'nama_rombongan_belajar',
        'id_organization',
        'id_kelas',
        'id_employee',
        'id_tahun_pelajaran',
        'id_branch_kelas',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope(column: 'id_tahun_pelajaran'));
    }

    public const GENDER_LAKI_LAKI = 'L';
    public const GENDER_PEREMPUAN = 'P';

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'id_organization');
    }

    /**
     * Represents "Tingkat" from Excel
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'id_kelas');
    }

    /**
     * Represents "Wali Kelas" from Excel
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_employee');
    }

    public function tahunPelajaran(): BelongsTo
    {
        return $this->belongsTo(TahunPelajaran::class, 'id_tahun_pelajaran');
    }

    public function branchKelas(): BelongsTo
    {
        return $this->belongsTo(BranchKelas::class, 'id_branch_kelas');
    }
}
