<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class KegiatanOutputKunci extends Model
{
    protected $fillable = [
        'id_tgl_event',
        'id_output_outcome',
        'target',
        'output_kunci',
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tgl_event', 'id');
    }

    public function outputOutcome()
    {
        return $this->belongsTo(OutputOutcome::class, 'id_output_outcome', 'id')->withoutGlobalScopes();
    }

    protected function outputKunciLabel(): Attribute
    {
        return Attribute::get(function () {
            if ($this->outputOutcome) {
                return $this->outputOutcome->output_kunci;
            }
            $target = !empty($this->target) ? "{$this->target} - " : '';
            return "{$target}{$this->output_kunci}";
        });
    }
}
