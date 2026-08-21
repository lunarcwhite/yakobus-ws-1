<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeedbackRefleksiProgramKerja extends Model
{
    protected $fillable = [
        'id_program_kerja',
        'feedback',
        'created_by',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));
    }

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
