<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OutputOutcome extends Model
{
    protected $table = 'output_outcome';

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('outcome.programKerja'));
    }

    protected $fillable = ['id_outcome', 'output_outcome', 'target', 'keterangan'];

    protected function outputKunci(): Attribute
    {
        return Attribute::get(fn() => "{$this->target} - {$this->output_outcome}");
    }

    public function outcome()
    {
        return $this->belongsTo(Outcome::class, 'id_outcome');
    }

    /**
     * Get all of the comments for the OutputOutcome
     */
    public function daftarMateri(): HasMany
    {
        return $this->hasMany(DaftarMateri::class, 'id_output_outcome', 'id');
    }
}
