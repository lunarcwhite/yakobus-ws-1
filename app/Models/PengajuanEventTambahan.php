<?php

namespace App\Models;

use App\Enums\StatusPengajuanEventTambahan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PengajuanEventTambahan extends Model
{
    use SoftDeletes;

    protected $table = 'pengajuan_event_tambahan';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));
    }

    protected $casts = [
        'data_event' => 'array',
        'status' => StatusPengajuanEventTambahan::class,
        'tanpa_anggaran' => 'boolean',
        'version' => 'integer',
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja')->withTrashed();
    }

    public function pengaju()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function event()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function anggaran()
    {
        return $this->hasMany(PengajuanEventTambahanAnggaran::class, 'pengajuan_event_tambahan_id');
    }

    public function riwayat()
    {
        return $this->hasMany(PengajuanEventTambahanRiwayat::class, 'pengajuan_event_tambahan_id');
    }

    public function latestRejection(): ?PengajuanEventTambahanRiwayat
    {
        if (! in_array($this->status, [StatusPengajuanEventTambahan::DITOLAK_KEPALA_UNIT, StatusPengajuanEventTambahan::DITOLAK_ED], true)) {
            return null;
        }
        $action = $this->status === StatusPengajuanEventTambahan::DITOLAK_ED ? 'tolak_ed' : 'tolak';
        $decision = $this->riwayat()->where('aksi', $action)->where('status_sesudah', $this->status->value)
            ->with('actor')->latest('id')->firstOrFail();
        if (! filled(trim((string) $decision->catatan))) {
            throw new \DomainException('Catatan penolakan Event Tambahan wajib tersedia.');
        }

        return $decision;
    }
}
