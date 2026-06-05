<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BranchKelas extends Model
{
    protected $table = 'branch_kelas';

    protected $fillable = [
        'nama_branch',
        'id_employee',
        'id_kelas',
    ];

    /**
     * Get the employee associated with this BranchKelas.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_employee');
    }

    /**
     * Get the kelas associated with this BranchKelas.
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'id_kelas');
    }

    /**
     * Get the siswa for this BranchKelas.
     */
    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class, 'id_branch_kelas');
    }
}
