<?php

namespace App\Models;

use App\Enums\StatusActiveEvent;
use App\Enums\StatusApproval;
use App\Enums\StatusFrekuensi;
use App\Utils\Formater\FormatRangeTanggal;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class TanggalPelaksanaanKegiatan extends Model
{
    protected static function booted()
    {
        static::replicating(fn ($model) => $model->offsetUnset('is_event_tambahan'));
        static::updating(function ($model) {
            if ($model->isDirty('is_event_tambahan')) {
                throw \Illuminate\Validation\ValidationException::withMessages(['event' => 'Asal Event Tambahan tidak dapat diubah setelah event dibuat.']);
            }
        });
        static::deleting(function ($model) {
            if ($model->is_event_tambahan && ! \App\Services\Event\PengajuanEventTambahanService::isDeletingFromService($model)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['event' => 'Hapus Event Tambahan melalui detail pengajuannya agar dependensi dan riwayat diperiksa.']);
            }
        });
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));

        static::updated(function (self $event) {
            if ($event->wasChanged('is_active')) {
                \App\Utils\Cache\CacheStd::updateVersionKey('event_status_notification_revision');
            }
        });

        static::saved(function ($model) {
            $model->unfinishedPlanningActivitiesCache = null;
            \App\Utils\Cache\CacheStd::incrementProjectsCacheVersion();
            if ($model->id_program_kerja) {
                \App\Utils\Cache\CacheStd::forgetById('program_kerja', $model->id_program_kerja, 'schedule_conflicts');
                \App\Utils\Cache\CacheStd::forgetById('program_kerja', $model->id_program_kerja, 'overlap_date');
                $pk = \App\Models\ProgramKerja::withoutGlobalScopes()->find($model->id_program_kerja);
                if ($pk && $pk->id_organization) {
                    \App\Utils\Cache\CacheStd::clearProgramKerjaCache((int) $pk->id_organization);
                    \App\Models\Organization::recalculateAnggaranEventPesertaDidikFor((int) $pk->id_organization);
                }
            }
        });

        static::deleted(function ($model) {
            $model->unfinishedPlanningActivitiesCache = null;
            \App\Utils\Cache\CacheStd::incrementProjectsCacheVersion();
            if ($model->id_program_kerja) {
                \App\Utils\Cache\CacheStd::forgetById('program_kerja', $model->id_program_kerja, 'schedule_conflicts');
                \App\Utils\Cache\CacheStd::forgetById('program_kerja', $model->id_program_kerja, 'overlap_date');
                $pk = \App\Models\ProgramKerja::withoutGlobalScopes()->find($model->id_program_kerja);
                if ($pk && $pk->id_organization) {
                    \App\Utils\Cache\CacheStd::clearProgramKerjaCache((int) $pk->id_organization);
                    \App\Models\Organization::recalculateAnggaranEventPesertaDidikFor((int) $pk->id_organization);
                }
            }
        });
    }

    protected $table = 'tanggal_pelaksanaan_kegiatan';

    protected $casts = [
        'frekuensi' => StatusFrekuensi::class,
        'is_active' => StatusActiveEvent::class,
        'is_event_tambahan' => 'boolean',
    ];

    protected $fillable = [
        'id_program_kerja',
        'id_employee',
        'id_status_warna_kegiatan',
        'nama_kegiatan',
        'tanggal_mulai_kegiatan',
        'tanggal_selesai_kegiatan',
        'jam_mulai',
        'jam_selesai',
        'frekuensi',
        'pelaksanaan_termasuk_hari_weekend',
        'lokasi_kegiatan',
        'nama_sub_kegiatan',
        'is_active',
        'is_event_tambahan',
    ];

    public function statusWarnaKegiatan()
    {
        return $this->belongsTo(StatusWarnaKegiatan::class, 'id_status_warna_kegiatan', 'id');
    }

    /** Only classified blocking/routine events may be published to the authenticated calendar API. */
    public function scopeForSchedulingApi(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereHas('statusWarnaKegiatan', function ($statusQuery) {
            $statusQuery->whereIn('status', [
                'MERAH - Blocking',
                'BIRU - Routine / Embedded / Academic Replacement',
            ]);
        });
    }

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
    }

    /** Origin survives request archival and is independent of proposal status. */
    public function pengajuanEventTambahan()
    {
        return $this->hasOne(PengajuanEventTambahan::class, 'id_tanggal_pelaksanaan_kegiatan')->withTrashed();
    }

    public function anggaranProgramKerja()
    {
        return $this->hasMany(AnggaranProgramKerja::class, foreignKey: 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function updateAnggaranProgramKerja()
    {
        return $this->hasMany(UpdateAnggaranProgramKerja::class, foreignKey: 'id_tgl_event');
    }

    public function sasaranPeserta()
    {
        return $this->hasMany(SasaranPesertaProgramKerja::class, 'id_tgl_event');
    }

    protected $appends = ['nama_event_dengan_tanggal'];

    protected function namaEventDenganTanggal(): Attribute
    {
        $formatedTanggal = FormatRangeTanggal::format($this->tanggal_mulai_kegiatan, $this->tanggal_selesai_kegiatan, false);
        // $formatedTanggal = $this->tangga_mulai_kegiatan . $this->tanggal_selesai_kegiatan;

        $namaKegiatan = $this->nama_kegiatan ?? 'Belum di isi';

        return Attribute::get(fn() => "{$namaKegiatan} dari {$formatedTanggal}");
    }

    public function tanggalFrekuensiPelaksanaanProject()
    {
        return $this->hasMany(TanggalFrekuensiPelaksanaanProject::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function biWeeklyDates()
    {
        return $this->hasOne(BiWeeklyDates::class, 'id_tgl_event');
    }

    public function panitiaEvent()
    {
        return $this->hasMany(PanitiaProgramKerja::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }

    public function daftarMateri()
    {
        return $this->hasMany(DaftarMateri::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }

    public function eventSatuJoin()
    {
        return $this->hasOne(JoinTanggalPelaksanaanKegiatan::class, 'id_event_1', 'id');
    }

    // Relasi jika data ini bertindak sebagai event 2
    public function eventDuaJoin()
    {
        return $this->hasOne(JoinTanggalPelaksanaanKegiatan::class, 'id_event_2', 'id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }

    public function tanggalPelaksanaanKegiatanDesain()
    {
        return $this->hasOne(TanggalPelaksanaanKegiatanDesain::class, 'id_tgl_event', 'id');
    }

    public function kegiatanOutputKunci()
    {
        return $this->hasMany(KegiatanOutputKunci::class, 'id_tgl_event', 'id');
    }

    public function tujuanEvent()
    {
        return $this->hasMany(TujuanEvent::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }

    public function karakterSpiritualEvent()
    {
        return $this->hasMany(KarakterSpiritualEvent::class, 'id_tgl_event', 'id');
    }

    public function daftarSdmNonPanitia()
    {
        return $this->hasMany(DaftarSDMBukanPanitia::class, 'id_tgl_event', 'id');
    }

    public function pesertaEvent()
    {
        return $this->hasMany(PesertaEvent::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }

    public function catatanEvent()
    {
        return $this->hasMany(CatatanEvent::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }

    public function rundownTanggal()
    {
        return $this->hasMany(RundownTanggal::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function kebutuhanEvent()
    {
        return $this->hasMany(KebutuhanEvent::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function linimasaProgramKerja()
    {
        return $this->hasMany(LinimasaProgramKerja::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }

    public function approvalProposal()
    {
        return $this->hasOne(ApprovalProposal::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }

    public function getSubmitBlockReason(): ?string
    {
        $linimasa = $this->linimasaProgramKerja;

        if ($linimasa->isEmpty()) {
            return "Perlu membuat linimasa terlebih dahulu";
        }

        // Cek Rule 1: Tanggal rencana dan PIC (id_employee) belum lengkap
        $isIncompleteData = $linimasa->contains(function ($item) {
            return empty($item->rencana_mulai) ||
                empty($item->rencana_selesai) ||
                empty($item->id_employee);
        });

        if ($isIncompleteData) {
            return 'Tidak bisa submit: Rencana mulai, rencana selesai, dan PIC di linimasa event perlu dilengkapi.';
        }

        // Cek Rule 2: Ada fase Planning yang belum diselesaikan
        $hasUnfinishedPlanning = $linimasa->contains(function ($item) {
            return $item->input_phase === 'Planning' && empty($item->aktual_selesai);
        });

        if ($hasUnfinishedPlanning) {
            return 'Tidak bisa submit: Terdapat fase Planning yang belum diselesaikan.';
        }

        // Jika aman, kembalikan null
        return null;
    }

    public function hasFrekuensi(): bool
    {
        return $this->relationLoaded('tanggalFrekuensiPelaksanaanProject')
            ? $this->tanggalFrekuensiPelaksanaanProject->isNotEmpty()
            : $this->tanggalFrekuensiPelaksanaanProject()->exists();
    }

    public ?\Illuminate\Support\Collection $unfinishedPlanningActivitiesCache = null;
    public mixed $cachedQuartal = null;
    public ?bool $isPlanningSelesaiCache = null;
    public mixed $_memoizedTanggalTerdekat = null;

    public function getUnfinishedPlanningActivities(bool $forceRefresh = false): \Illuminate\Support\Collection
    {
        if ($this->programKerja?->isManajemenProject()) {
            return collect();
        }

        if ($this->unfinishedPlanningActivitiesCache !== null && ! $forceRefresh) {
            return $this->unfinishedPlanningActivitiesCache;
        }

        $linimasa = $this->relationLoaded('linimasaProgramKerja')
            ? $this->linimasaProgramKerja
            : $this->linimasaProgramKerja()->get();

        return $this->unfinishedPlanningActivitiesCache = $linimasa
            ->filter(function ($item) {
                return $item->input_phase === 'Planning' && empty($item->aktual_selesai);
            });
    }
    public function pengajuanPencairanAnggaran()
    {
        return $this->hasMany(PengajuanPencairanAnggaran::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function pengajuanAnggaranTambahan()
    {
        return $this->hasMany(PengajuanAnggaranTambahan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function rincianHonor()
    {
        return $this->hasMany(HonorNonEkskur::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function excludeFromCalculateJp()
    {
        return $this->hasOne(ExcludeProjectFromCalculateJp::class, 'id_tanggal_pelaksanaan_kegiatan', 'id');
    }

    public function catatanNonaktifEvents()
    {
        return $this->hasMany(CatatanNonaktifEvent::class, 'id_tanggal_pelaksanaan_kegiatan');
    }
}
