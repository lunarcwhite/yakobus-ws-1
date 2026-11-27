<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\Models\Activity;
use App\Enums\StatusApproval;
use App\Enums\StatusInputProject;
use App\Filament\Resources\AnggaranProgramKerjas\AnggaranProgramKerjaResource;
use App\Filament\Resources\ProgramKerjas\ProgramKerjaResource;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use App\Utils\Formater\ProgramKerjaPicPicker;
use App\Utils\ScheduleConflict\ScheduleConflictChecker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProgramKerja extends Model
{
    public function pengajuanEventTambahan()
    {
        return $this->hasMany(PengajuanEventTambahan::class, 'id_program_kerja');
    }
    use SoftDeletes;
    use \App\Traits\HasReviewNotes;

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope(column: 'id_tahun_pelajaran'));

        static::creating(function ($model) {
            $user = auth()->user();
            if ($user) {
                if ($user->hasRole('PLH')) {
                    $model->status_input_project = StatusInputProject::DiInputExecutiveDirector;
                } else {
                    $orgId = $model->id_organization;
                    $org = $orgId ? Organization::find($orgId) : null;

                    if ($org && $org->tanggal_kunci_design_phase) {
                        if (now()->greaterThan($org->tanggal_kunci_design_phase)) {
                            $model->status_input_project = StatusInputProject::Tambahan;
                        } else {
                            $model->status_input_project = StatusInputProject::Utama;
                        }
                    } else {
                        $model->status_input_project = StatusInputProject::Utama;
                    }
                }
            } else {
                $model->status_input_project = StatusInputProject::Utama;
            }
        });

        static::saved(function ($model) {
            $model->incompleteFieldsCache = null;
            \App\Utils\Cache\CacheStd::incrementProjectsCacheVersion();
            \App\Utils\Cache\CacheStd::forgetById('program_kerja', $model->id, 'schedule_conflicts');
            \App\Utils\Cache\CacheStd::forgetById('program_kerja', $model->id, 'overlap_date');
        });

        static::deleted(function ($model) {
            $model->incompleteFieldsCache = null;
            \App\Utils\Cache\CacheStd::incrementProjectsCacheVersion();
            \App\Utils\Cache\CacheStd::forgetById('program_kerja', $model->id, 'schedule_conflicts');
            \App\Utils\Cache\CacheStd::forgetById('program_kerja', $model->id, 'overlap_date');
        });
    }

    protected $table = 'program_kerja';

    protected $casts = [
        'status_approval' => StatusApproval::class,
        'status_input_project' => StatusInputProject::class,
    ];

    protected $fillable = [
        'id_tahun_pelajaran',
        'id_bidang',
        'id_organization',
        'kode_program_kerja',
        'nama_program_kerja',
        'latar_belakang_kebutuhan_isu',
        'latar_belakang_konteks',
        'tanggal_mulai_rentang_program',
        'tanggal_selesai_rentang_program',
        'kriteria_sasaran_peserta',
        'keterangan',
        'status_approval',
        'status_changed_by',
        'status_phase',
        'id_tujuan_strategis',

        // tambahan
        'stamps_diajukan',
        'stamps_diapprove_kepala_unit',
        'stamps_diajukan_ke_plh',
        'stamps_diapprove_plh',
        'batas_waktu_diapprove',
        'id_kategori_outcome',
        'max_anggaran',
        'id_kategori_program_kerja',
        'status_input_project',
    ];

    protected ?array $incompleteFieldsCache = null;
    protected static ?\Illuminate\Support\Collection $cachedFaseAktifitas = null;

    public static function getCachedFaseAktifitas(): \Illuminate\Support\Collection
    {
        return static::$cachedFaseAktifitas ??= FaseAktifitas::all();
    }

    public function getIncompleteFields(bool $forceRefresh = false): array
    {
        if ($this->incompleteFieldsCache !== null && ! $forceRefresh) {
            return $this->incompleteFieldsCache;
        }

        $missing = [];

        // 1. Field wajib utama
        if (is_null($this->nama_program_kerja)) {
            $missing[] = 'Nama Project';
        }

        if (is_null($this->id_tahun_pelajaran)) {
            $missing[] = 'Tahun Ajaran';
        }

        // if (is_null($this->id_bidang)) {
        //     $missing[] = 'Sector';
        // }

        if (is_null($this->latar_belakang_kebutuhan_isu)) {
            $missing[] = 'Latar Belakang Kebutuhan Isu';
        }

        if (is_null($this->latar_belakang_konteks)) {
            $missing[] = 'Latar Belakang Konteks';
        }

        if (
            is_null($this->tanggal_mulai_rentang_program) ||
            is_null($this->tanggal_selesai_rentang_program)
        ) {
            $missing[] = 'Tanggal Mulai dan Tanggal Selesai Project';
        }

        if (is_null($this->kriteria_sasaran_peserta)) {
            $missing[] = 'Kriteria Sasaran Peserta';
        }

        if (is_null($this->id_tujuan_strategis)) {
            $missing[] = 'Strategic Objectives';
        }

        if (is_null($this->id_kategori_outcome)) {
            $missing[] = 'Kategori outcome';
        }

        // Outcome wajib ada
        $outcomes = $this->relationLoaded('outcome')
            ? $this->outcome
            : $this->outcome()->with(['indikatorOutcome', 'outputOutcome'])->get();

        $validOutcomes = $outcomes->filter(fn($o) => !is_null($o->outcome) && trim((string) $o->outcome) !== '');
        if ($validOutcomes->isEmpty()) {
            $missing[] = 'Outcome';
        }

        foreach ($outcomes as $outcome) {
            $indikators = $outcome->relationLoaded('indikatorOutcome')
                ? $outcome->indikatorOutcome
                : $outcome->indikatorOutcome()->get();

            if ($indikators->contains(fn($i) => is_null($i->indikator_outcome) || trim((string) $i->indikator_outcome) === '')) {
                $missing[] = "Indikator Outcome '{$outcome->outcome}' Belum Terisi";
            }

            $outputs = $outcome->relationLoaded('outputOutcome')
                ? $outcome->outputOutcome
                : $outcome->outputOutcome()->get();

            if ($outputs->contains(fn($o) => is_null($o->output_outcome) || trim((string) $o->output_outcome) === '')) {
                $missing[] = "Output Kunci '{$outcome->outcome}' Belum Terisi";
            }
        }

        $events = $this->relationLoaded('tanggalPelaksanaanKegiatan')
            ? $this->tanggalPelaksanaanKegiatan
            : $this->tanggalPelaksanaanKegiatan()->with('sasaranPeserta')->get();

        $validEvents = $events->filter(fn($e) => !is_null($e->tanggal_mulai_kegiatan));
        if ($validEvents->isEmpty()) {
            $missing[] = 'Tanggal Pelaksanaan Event';
        }

        foreach ($events as $event) {
            $sasarans = $event->relationLoaded('sasaranPeserta')
                ? $event->sasaranPeserta
                : $event->sasaranPeserta()->get();

            if ($sasarans->isEmpty() || $sasarans->contains(fn($s) => is_null($s->jumlah_peserta))) {
                $missing[] = "Peserta '{$event->nama_kegiatan}' Belum Terisi";
            }
        }

        if (!ProgramKerjaPicPicker::get($this)) {
            $missing[] = 'Tidak Ada RACI (Aktor) Dengan Peran PIC Project';
        }

        // Gunakan collection jika faseProgramKerja sudah di-eager-load
        $faseCollection = $this->relationLoaded('faseProgramKerja')
            ? $this->faseProgramKerja
            : $this->faseProgramKerja()->with('aktivitasKunci')->get();

        $faseProgramKerja = $faseCollection->groupBy('id_fase_aktifitas');

        // Loop semua fase (menggunakan static cache agar tidak query DB berulang)
        foreach (static::getCachedFaseAktifitas() as $fase) {

            // Ambil data faseProgramKerja untuk fase ini
            $faseItems = $faseProgramKerja->get($fase->id);

            // 1. Tidak punya faseProgramKerja
            if (empty($faseItems) || $faseItems->isEmpty()) {
                $missing[] = "Project tidak memiliki {$fase->fase} phase";
                continue;
            }

            // 2. Punya faseProgramKerja tapi tidak punya aktivitasKunci
            $hasNoAktivitasKunci = $faseItems->filter(function ($item) {
                $ak = $item->relationLoaded('aktivitasKunci') ? $item->aktivitasKunci : $item->aktivitasKunci()->get();
                return $ak->isEmpty();
            });

            if ($hasNoAktivitasKunci->isNotEmpty()) {
                $missing[] = "Tidak ada aktivitas kunci di {$fase->fase} phase";
                continue;
            }

            // 3. Ada aktivitasKunci tapi kolom 'aktivitas_kunci' NULL
            $hasNullField = $faseItems->filter(function ($item) {
                $ak = $item->relationLoaded('aktivitasKunci') ? $item->aktivitasKunci : $item->aktivitasKunci()->get();
                return $ak->contains(function ($row) {
                    return empty($row->aktivitas_kunci);
                });
            });

            if ($hasNullField->isNotEmpty()) {
                $missing[] = "Ada aktivitas kunci yang kosong (NULL) di {$fase->fase} phase";
                continue;
            }
        }

        if ($this->max_anggaran != 0) {
            $totalBudgetLine = $this->relationLoaded('anggaranProgramKerja')
                ? (float) $this->anggaranProgramKerja->sum('total_budget_line')
                : (float) $this->anggaranProgramKerja()->sum('total_budget_line');

            if ($totalBudgetLine > $this->max_anggaran) {
                $missing[] = "Budget project melebihi budget maximum yang ditentukan " . FormatAngkaJadiMataUang::rupiah($this->max_anggaran);
            }
        }

        return $this->incompleteFieldsCache = $missing;
    }

    public function isComplete(): bool
    {
        return empty($this->getIncompleteFields());
    }

    public function getIncompleteTooltip(): ?string
    {
        $missing = $this->getIncompleteFields();

        if (empty($missing)) {
            return '✓ Data sudah lengkap';
        }

        $header = '⚠ Data belum terisi (' . count($missing) . ' item):';
        $divider = str_repeat('─', 34);
        $list = collect($missing)->map(fn($item) => "• {$item}")->implode("\n");

        return "{$header}\n{$divider}\n{$list}";
    }

    // Relationships
    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject');
    }

    public function tahunPelajaran()
    {
        return $this->belongsTo(TahunPelajaran::class, 'id_tahun_pelajaran');
    }

    public function bidang()
    {
        return $this->belongsTo(Bidang::class, 'id_bidang');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'id_organization');
    }

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->hasMany(TanggalPelaksanaanKegiatan::class, 'id_program_kerja');
    }

    public function getDesignTanggalPelaksanaanKegiatanAttribute()
    {
        $events = $this->tanggalPelaksanaanKegiatan()
            ->with([
                'sasaranPeserta',
                'biWeeklyDates',
                'tanggalPelaksanaanKegiatanDesain.sasaranPeserta',
                'tanggalPelaksanaanKegiatanDesain.biWeeklyDates',
            ])
            ->get();

        return $events->map(function ($event) {
            return $event->tanggalPelaksanaanKegiatanDesain ?? $event;
        });
    }

    public function getTotalDesignBudgetAttribute(): string
    {
        if (array_key_exists('total_design_budget', $this->attributes)) {
            return $this->attributes['total_design_budget'];
        }

        if (! $this->id) {
            return 'Rp 0';
        }

        return \App\Utils\Budget\BudgetItemCounter::count($this->id, true)['total_budget'] ?? 'Rp 0';
    }

    public function getDesignBudgetGroupedTanggalPelaksanaanKegiatanAttribute(): array
    {
        if (array_key_exists('designBudgetGroupedTanggalPelaksanaanKegiatan', $this->attributes)) {
            return $this->attributes['designBudgetGroupedTanggalPelaksanaanKegiatan'];
        }

        if (! $this->id) {
            return [];
        }

        return \App\Utils\Budget\BudgetItemCounter::count($this->id, true)['tanggalPelaksanaanGrouped'] ?? [];
    }

    public function getTotalBudgetAttribute(): string
    {
        if (array_key_exists('total_budget', $this->attributes)) {
            return $this->attributes['total_budget'];
        }

        if (! $this->id) {
            return 'Rp 0';
        }

        return \App\Utils\Budget\BudgetItemCounter::count($this->id, false)['total_budget'] ?? 'Rp 0';
    }

    public function getBudgetGroupedTanggalPelaksanaanKegiatanAttribute(): array
    {
        if (array_key_exists('budgetGroupedTanggalPelaksanaanKegiatan', $this->attributes)) {
            return $this->attributes['budgetGroupedTanggalPelaksanaanKegiatan'];
        }

        if (! $this->id) {
            return [];
        }

        return \App\Utils\Budget\BudgetItemCounter::count($this->id, false)['tanggalPelaksanaanGrouped'] ?? [];
    }

    public function tanggalFrekuensiPelaksanaanProject()
    {
        return $this->hasManyThrough(
            TanggalFrekuensiPelaksanaanProject::class,
            TanggalPelaksanaanKegiatan::class,
            'id_program_kerja',
            'id_tanggal_pelaksanaan_kegiatan',
            'id',
            'id'
        );
    }

    public function outcome()
    {
        return $this->hasMany(Outcome::class, 'id_program_kerja');
    }

    public function indikatorOutcome()
    {
        return $this->hasManyThrough(IndikatorOutcome::class, Outcome::class, 'id_program_kerja', 'id_outcome');
    }

    public function getCapaianOutcomePctAttribute(): ?float
    {
        $indikators = $this->indikatorOutcome;
        $total = $indikators->count();
        if ($total === 0) {
            return null;
        }

        $totalScore = $indikators->sum(fn($i) => $i->capaian_score);
        return round($totalScore / $total, 1);
    }

    public function faseProgramKerja()
    {
        return $this->hasMany(FaseProgramKerja::class, 'id_program_kerja');
    }

    public function aktor()
    {
        return $this->hasMany(Aktor::class, 'id_program_kerja');
    }

    public function firstAktor()
    {
        return $this->hasOne(Aktor::class, 'id_program_kerja');
    }


    public function revisiProgramKerja()
    {
        return $this->hasMany(RevisiProgramKerja::class, 'id_program_kerja');
    }

    public function anggaranProgramKerja()
    {
        return $this->hasMany(AnggaranProgramKerja::class, 'id_program_kerja');
    }

    public function updateAnggaranProgramKerja()
    {
        return $this->hasMany(UpdateAnggaranProgramKerja::class, 'id_program_kerja');
    }

    public function approvalProjectReport()
    {
        return $this->hasOne(ApprovalProjectReport::class, 'id_program_kerja');
    }

    public function feedbackRefleksiProgramKerja()
    {
        return $this->hasMany(FeedbackRefleksiProgramKerja::class, 'id_program_kerja');
    }


    /**
     * Get all of the realisasiAnggaran for the ProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function realisasiAnggaran()
    {
        return $this->hasMany(RealisasiAnggaran::class, 'id_program_kerja', 'id');
    }

    /**
     * Get all of the realisasiAnggaran for the ProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function pengajuanPencairanAnggaran()
    {
        return $this->hasMany(PengajuanPencairanAnggaran::class, 'id_program_kerja', 'id');
    }

    public function approvalProposal()
    {
        return $this->hasOne(ApprovalProposal::class, 'id_program_kerja', 'id');
    }

    /**
     * Get the prokerIsEkskur for the ProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function prokerIsEkskur()
    {
        return $this->hasOne(ProkerIsEkskur::class, 'id_program_kerja', 'id');
    }

    /**
     * Get the prokerIsBinaPrestasi for the ProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function prokerIsBinaPrestasi()
    {
        return $this->hasOne(ProkerIsBinaPrestasi::class, 'id_program_kerja', 'id');
    }

    /**
     * Get the prokerIsPendalamanMateri for the ProgramKerja
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function prokerIsPendalamanMateri()
    {
        return $this->hasOne(ProkerIsPendalamanMateri::class, 'id_program_kerja', 'id');
    }

    public function panitiaProgramKerja()
    {
        return $this->hasMany(PanitiaProgramKerja::class, 'id_program_kerja', 'id');
    }

    /**
     * Get all of the daftarMateri for the ProgramKerja
     */
    public function daftarMateri(): HasMany
    {
        return $this->hasMany(DaftarMateri::class, 'id_program_kerja', 'id');
    }

    /**
     * Get all of the daftarSDMBukanPanitia for the ProgramKerja
     */
    public function daftarSDMBukanPanitia(): HasMany
    {
        return $this->hasMany(DaftarSDMBukanPanitia::class, 'id_program_kerja', 'id');
    }

    public function tujuanStrategis()
    {
        return $this->belongsTo(TujuanStrategis::class, 'id_tujuan_strategis', 'id');
    }

    public function programOrganization()
    {
        return $this->belongsToMany(Organization::class, 'program_organization', 'id_program_kerja', 'id_organization')->using(ProgramOrganization::class);
    }

    public function prokerPengembanganPembinaanHR(): HasOne
    {
        return $this->hasOne(ProkerIsPembinaanPengembanganHR::class, 'id_program_kerja', 'id');
    }

    public function penjadwalanAktivitas()
    {
        return $this->hasMany(PenjadwalanAktivitas::class, 'id_program_kerja', 'id');
    }

    public function catatanProgramKerja()
    {
        return $this->hasMany(CatatanProgramKerja::class, 'id_program_kerja', 'id');
    }

    public function getAnggaranUrl($isEdit = false): string
    {
        $anggaranId = $this->relationLoaded('anggaranProgramKerja')
            ? $this->anggaranProgramKerja->first()?->id
            : $this->anggaranProgramKerja()->value('id');

        if ($anggaranId) {
            if ($isEdit == true) {
                return AnggaranProgramKerjaResource::getUrl('edit', ['record' => $anggaranId]);
            }
            return ProgramKerjaResource::getUrl('view', ['record' => $this->id, 'tab' => "Budget"]);
        }

        return AnggaranProgramKerjaResource::getUrl('create', ['record' => $this->id]);
    }

    public function canInputBudget(): bool
    {
        $user = auth()->user();
        return $user &&
            $user->hasRole(['PIC', 'UNIT']) &&
            !$this->anggaranProgramKerja;
    }

    /**
     * Mendapatkan hasil pengecekan bentrok jadwal dalam bentuk HTML atau RAW data
     */
    public function getScheduleConflictAlert(bool $global = false, bool $asHtml = true)
    {
        // Tidak ada tanggal pelaksanaan → tidak ada bentrok
        if ($this->tanggalPelaksanaanKegiatan()->doesntExist()) {
            return $asHtml ? '' : [];
        }

        $checker = (new ScheduleConflictChecker())
            ->setActivities($this->tanggalPelaksanaanKegiatan)
            ->ignoreRecordId($this->id);

        // Mode global / non-global
        if ($global) {
            $checker->checkProgramsGlobally();
        } else {
            $checker->setOrganizationId($this->id_organization);
        }

        // Return raw data
        if (! $asHtml) {
            return $checker->check(); // raw array
        }

        // Return HTML
        return $checker->getFormattedHtmlResult();
    }


    public function kategoriOutcome()
    {
        return $this->belongsTo(KategoriOutcome::class, 'id_kategori_outcome', 'id');
    }


    public function toScheduleConflictState(): array
    {
        // eager-load biar tidak N+1
        $events = $this->tanggalPelaksanaanKegiatan()
            ->with(['sasaranPeserta', 'biWeeklyDates'])
            ->get();

        // Bentuk seperti raw state form
        $tanggalPelaksanaan = [];

        foreach ($events as $event) {
            // sasaran_Peserta di form berbentuk array keyed UUID,
            // di sini cukup array list, service kamu hanya butuh pluck('id_jenjang')
            $sasaran = $event->sasaranPeserta
                ->map(function ($sp) {
                    return [
                        'id_jenjang' => $sp->id_jenjang,
                        // field lain boleh ada/tidak, tidak dipakai oleh service
                        'jumlah_peserta' => $sp->jumlah_peserta ?? null,
                        'id_satuan_peserta' => $sp->id_satuan_peserta ?? null,
                    ];
                })
                ->values()
                ->all();

            $biWeeklyDates = null;
            if ($event->biWeeklyDates && $event->frekuensi->value == 4) {
                $biWeeklyDates = [
                    'hari1' => $event->biWeeklyDates->hari1,
                    'hari2' => $event->biWeeklyDates->hari2,
                ];
            }

            // Penting: key numeric = id event -> service bisa exclude dirinya sendiri (edit-safe)
            $tanggalPelaksanaan[(string) $event->id] = [
                'id' => $event->id,
                'nama_kegiatan' => $event->nama_kegiatan,
                'tanggal_mulai_kegiatan' => $event->tanggal_mulai_kegiatan,
                'tanggal_selesai_kegiatan' => $event->tanggal_selesai_kegiatan,
                'jam_mulai' => $event->jam_mulai,
                'jam_selesai' => $event->jam_selesai,
                'frekuensi' => (int) $event->frekuensi->value,
                'pelaksanaan_termasuk_hari_weekend' => (bool) $event->pelaksanaan_termasuk_hari_weekend,
                'sasaran_Peserta' => $sasaran,
                'biWeeklyDates' => $biWeeklyDates,
            ];
        }

        return [
            'id_kategori_outcome' => $this->id_kategori_outcome,
            'nama_program_kerja' => $this->nama_program_kerja,
            'tanggal_pelaksanaan_kegiatan' => $tanggalPelaksanaan,
        ];
    }

    public function scopeIncomplete(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('nama_program_kerja')
                ->orWhereNull('id_tahun_pelajaran')
                ->orWhereNull('latar_belakang_kebutuhan_isu')
                ->orWhereNull('latar_belakang_konteks')
                ->orWhereNull('tanggal_mulai_rentang_program')
                ->orWhereNull('tanggal_selesai_rentang_program')
                ->orWhereNull('kriteria_sasaran_peserta')
                ->orWhereNull('id_tujuan_strategis')
                ->orWhereNull('id_kategori_outcome');

            // Outcome wajib ada
            $q->orWhereDoesntHave('outcome', function (Builder $oq) {
                $oq->whereNotNull('outcome');
            });

            // Ada indikator outcome null
            $q->orWhereHas('outcome.indikatorOutcome', function (Builder $iq) {
                $iq->whereNull('indikator_outcome');
            });

            // Ada output outcome null
            $q->orWhereHas('outcome.outputOutcome', function (Builder $oq) {
                $oq->whereNull('output_outcome');
            });

            // Tidak ada tanggal pelaksanaan kegiatan yang valid
            $q->orWhereDoesntHave('tanggalPelaksanaanKegiatan', function (Builder $eq) {
                $eq->whereNotNull('tanggal_mulai_kegiatan');
            });

            // Ada event yang belum punya peserta / jumlah peserta null
            $q->orWhereHas('tanggalPelaksanaanKegiatan', function (Builder $eq) {
                $eq->where(function (Builder $sub) {
                    $sub->whereDoesntHave('sasaranPeserta')
                        ->orWhereHas('sasaranPeserta', function (Builder $sp) {
                            $sp->whereNull('jumlah_peserta');
                        });
                });
            });

            // Tidak ada PIC Project
            $q->orWhereDoesntHave('aktor', function (Builder $aq) {
                $aq->whereHas('peran', function (Builder $pq) {
                    $pq->where('peran', 'PIC Project');
                });
            });

            // Fase & aktivitas kunci
            foreach (FaseAktifitas::query()->select('id')->get() as $fase) {
                $q->orWhereDoesntHave('faseProgramKerja', function (Builder $fq) use ($fase) {
                    $fq->where('id_fase_aktifitas', $fase->id);
                });

                $q->orWhereHas('faseProgramKerja', function (Builder $fq) use ($fase) {
                    $fq->where('id_fase_aktifitas', $fase->id)
                        ->whereDoesntHave('aktivitasKunci');
                });

                $q->orWhereHas('faseProgramKerja', function (Builder $fq) use ($fase) {
                    $fq->where('id_fase_aktifitas', $fase->id)
                        ->whereHas('aktivitasKunci', function (Builder $ak) {
                            $ak->whereNull('aktivitas_kunci')
                                ->orWhere('aktivitas_kunci', '');
                        });
                });
            }
        });
    }

    public function scopeComplete(Builder $query): Builder
    {
        $model = $query->getModel();
        $table = $model->getTable();

        return $query->whereNotIn(
            "{$table}.id",
            static::query()
                ->select("{$table}.id")
                ->incomplete()
        );
    }

    public function kategoriProgramKerja()
    {
        return $this->belongsTo(KategoriProgramKerja::class, 'id_kategori_program_kerja', 'id');
    }

    public function programKerjaInvestasi()
    {
        return $this->hasOne(ProgramKerjaInvestasi::class, 'id_program_kerja', 'id');
    }

    public function isManajemenProject(): bool
    {
        if ($this->latar_belakang_kebutuhan_isu === 'Input dari Manajemen') {
            return true;
        }

        try {
            if ($this->relationLoaded('organization')) {
                $orgName = $this->organization?->nama_organization;
            } elseif ($this->id_organization && \Illuminate\Support\Facades\Schema::hasTable('organization')) {
                $orgName = optional($this->organization)->nama_organization;
            } else {
                $orgName = null;
            }

            if ($orgName && in_array(trim($orgName), ['GA1', 'GA2'])) {
                return true;
            }
        } catch (\Throwable $e) {
            // Safe fallback if table doesn't exist or DB exception in isolated tests
        }

        return false;
    }
}
