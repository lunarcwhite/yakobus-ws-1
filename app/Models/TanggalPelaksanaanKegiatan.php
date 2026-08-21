<?php

namespace App\Models;

use App\Enums\StatusActiveEvent;
use App\Enums\StatusApproval;
use App\Enums\StatusFrekuensi;
use App\Utils\Formater\FormatRangeTanggal;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class TanggalPelaksanaanKegiatan extends Model
{
    use LogsActivity;

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('programKerja'));

        static::saved(function ($model) {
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

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->dontSubmitEmptyLogs()
            ->logOnlyDirty();
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        // 1. Link to Parent
        $activity->subject_id = $this->id_program_kerja;
        $activity->subject_type = ProgramKerja::class;

        // 2. Get properties
        $properties = $activity->properties;
        $attributes = $properties['attributes'] ?? [];
        $old = $properties['old'] ?? [];

        // 3. Define the date columns you want to format
        $dateColumns = ['tanggal_mulai_kegiatan', 'tanggal_selesai_kegiatan'];

        foreach ($dateColumns as $col) {
            // Format New Value (Attributes)
            if (isset($attributes[$col]) && $attributes[$col]) {
                try {
                    $attributes[$col] = Carbon::parse($attributes[$col])->translatedFormat('d F Y H:i');
                } catch (\Exception $e) {
                }
            }

            // Format Old Value
            if (isset($old[$col]) && $old[$col]) {
                try {
                    $old[$col] = Carbon::parse($old[$col])->translatedFormat('d F Y H:i');
                } catch (\Exception $e) {
                }
            }
        }

        // 4. Save back
        $activity->properties = collect([
            'attributes' => $attributes,
            'old' => $old,
            'section' => 'Tanggal pelaksanaan event',
        ]);
    }

    protected $table = 'tanggal_pelaksanaan_kegiatan';

    protected $casts = [
        'frekuensi' => StatusFrekuensi::class,
        'is_active' => StatusActiveEvent::class,
    ];

    protected $fillable = [
        'id_program_kerja',
        'id_employee',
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
    ];

    public function programKerja()
    {
        return $this->belongsTo(ProgramKerja::class, 'id_program_kerja');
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

    public function getUnfinishedPlanningActivities()
    {
        return $this->linimasaProgramKerja
            ->filter(function ($item) {
                return $item->input_phase === 'Planning' && empty($item->aktual_selesai);
            });
    }
    public function pengajuanPencairanAnggaran()
    {
        return $this->hasMany(PengajuanPencairanAnggaran::class, 'id_tanggal_pelaksanaan_kegiatan');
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
