<?php

namespace App\Models;

use App\Enums\StatusFrekuensi;
use App\Utils\Formater\FormatRangeTanggal;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class TanggalPelaksanaanKegiatanDesain extends Model
{
    protected $casts = [
        'frekuensi' => StatusFrekuensi::class,
    ];

    protected $fillable = [
        'id_program_kerja',
        'nama_kegiatan',
        'tanggal_mulai_kegiatan',
        'tanggal_selesai_kegiatan',
        'jam_mulai',
        'jam_selesai',
        'frekuensi',
        'pelaksanaan_termasuk_hari_weekend',
        'id_tgl_event'
    ];

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));
    }

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    public function anggaranProgramKerja()
    {
        return $this->hasMany(AnggaranProgramKerja::class, foreignKey: 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function sasaranPeserta()
    {
        return $this->hasMany(SasaranPesertaProgramKerjaDesain::class, 'id_tgl_event');
    }

    protected $appends = ['nama_event_dengan_tanggal'];

    protected function namaEventDenganTanggal(): Attribute
    {
        $formatedTanggal = FormatRangeTanggal::format($this->tanggal_mulai_kegiatan, $this->tanggal_selesai_kegiatan, false);
        // $formatedTanggal = $this->tangga_mulai_kegiatan . $this->tanggal_selesai_kegiatan;

        $namaKegiatan = $this->nama_kegiatan ?? 'Belum di isi';

        return Attribute::get(fn() => "{$namaKegiatan} dari {$formatedTanggal}");
    }

    public function biWeeklyDates()
    {
        return $this->hasOne(BiWeeklyDatesDesain::class, 'id_tgl_event');
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tgl_event', 'id');
    }
}
