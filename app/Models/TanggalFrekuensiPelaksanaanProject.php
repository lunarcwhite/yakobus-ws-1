<?php

namespace App\Models;

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use App\Enums\StatusPerencanaan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TanggalFrekuensiPelaksanaanProject extends Model
{
    public const EVENT_DATA_PLANNING_TASK = 'Melengkapi data event (lokasi, output kunci, dll)';

    public const PLANNING_TASK_RELATIONS = [
        'Membuat daftar panitia' => 'panitiaEvent',
        'Membuat daftar materi event' => 'daftarMateri',
        'Membuat daftar SDM non panitia' => 'daftarSdmNonPanitia',
        'Membuat daftar kebutuhan' => 'kebutuhanEvent',
        'Membuat daftar rundown' => 'rundownTanggal',
    ];
    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\ActiveTahunPelajaranScope('tanggalPelaksanaanKegiatan.programKerja'));

        static::saved(fn() => \App\Utils\Cache\CacheStd::incrementProjectsCacheVersion());
        static::deleted(fn() => \App\Utils\Cache\CacheStd::incrementProjectsCacheVersion());

        static::updating(function ($record) {
            if ($record->isDirty('bukti_kehadiran')) {
                $oldFile = $record->getOriginal('bukti_kehadiran');
                if ($oldFile && \Illuminate\Support\Facades\Storage::disk('public')->exists($oldFile)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($oldFile);
                }
            }
        });

        static::deleted(function ($record) {
            if ($record->bukti_kehadiran && \Illuminate\Support\Facades\Storage::disk('public')->exists($record->bukti_kehadiran)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($record->bukti_kehadiran);
            }
        });
    }

    protected $casts = [
        'status_perencanaan' => StatusPerencanaan::class,
    ];

    protected $fillable = [
        'id_tanggal_pelaksanaan_kegiatan',
        'tanggal_mulai',
        'tanggal_selesai',
        'jam_mulai',
        'jam_selesai',
        'id_employee',
        'lokasi_kegiatan',
        'status_persiapan',
        'status_perencanaan',
        'nama_sub_kegiatan',
        'submitted_at',
        'pelaksanaan_submitted_at',
        'lpj_submitted_at',
        'is_active',
        'bukti_kehadiran',
    ];

    public function tanggalPelaksanaanKegiatan()
    {
        return $this->belongsTo(TanggalPelaksanaanKegiatan::class, 'id_tanggal_pelaksanaan_kegiatan');
    }

    public function panitiaEvent()
    {
        return $this->hasMany(PanitiaEventFrekuensi::class, 'id_tgl_frekuensi', 'id');
    }

    public function outputKunciFrekuensiKegiatan()
    {
        return $this->hasMany(OutputKunciFrekuensiKegiatan::class, 'id_tgl_frekuensi');
    }

    public function tujuanEventFrekuensi()
    {
        return $this->hasMany(TujuanEventFrekuensi::class, 'id_tgl_event_frekuensi');
    }

    public function daftarMateri()
    {
        return $this->hasMany(DaftarMateriEventFrekuensi::class, 'id_tgl_frekuensi', 'id');
    }

    public function daftarSdmNonPanitia()
    {
        return $this->hasMany(DaftarSDMEventFrekuensi::class, 'id_tgl_frekuensi', 'id');
    }

    public function kebutuhanEvent()
    {
        return $this->hasMany(KebutuhanEventFrekuensi::class, 'id_tgl_frekuensi');
    }

    public function rundownTanggal()
    {
        return $this->hasMany(RundownTanggalFrekuensi::class, 'id_tgl_frekuensi');
    }

    public function rundownEvent()
    {
        return $this->hasManyThrough(RundownEventFrekuensi::class, RundownTanggalFrekuensi::class, 'id_tgl_frekuensi', 'id_tanggal_rundown');
    }

    public function sasaranPeserta()
    {
        return $this->hasMany(SasaranPesertaEventFrekuensi::class, 'id_tgl_event_frekuensi');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'id_employee', 'id');
    }

    public function linimasaProgramKerja()
    {
        return $this->hasMany(LinimasaEventFrekuensi::class, 'id_tgl_frekuensi', 'id');
    }

    public function getSubmitBlockReason(): ?string
    {
        $linimasa = $this->linimasaProgramKerja()
            ->where('input_phase', 'Preparation')
            ->get();

        if ($linimasa->isEmpty()) {
            return "Perlu membuat linimasa persiapan terlebih dahulu";
        }

        $unfinishedCount = $linimasa->filter(fn($task) => $task->status != 1 || $task->aktual_selesai === null)->count();

        if ($unfinishedCount > 0) {
            return "Masih ada {$unfinishedCount} tugas persiapan yang belum divalidasi.";
        }

        return null;
    }

    public static function isFrequencyEditablePlanningTask(?string $kegiatan): bool
    {
        return $kegiatan === self::EVENT_DATA_PLANNING_TASK
            || array_key_exists($kegiatan ?? '', self::PLANNING_TASK_RELATIONS);
    }

    public function hasPlanningTaskData(string $kegiatan): bool
    {
        if ($kegiatan === self::EVENT_DATA_PLANNING_TASK) {
            return ! empty($this->lokasi_kegiatan)
                || $this->sasaranPeserta()->exists()
                || ! empty($this->tanggal_mulai);
        }

        if (array_key_exists($kegiatan, self::PLANNING_TASK_RELATIONS)) {
            $relation = self::PLANNING_TASK_RELATIONS[$kegiatan];

            return $this->{$relation}()->exists();
        }

        return true;
    }

    public function syncPlanningTaskCompletion(string $kegiatan, ?string $completedDate = null): int
    {
        $isComplete = $this->hasPlanningTaskData($kegiatan);

        if ($isComplete) {
            return $this->linimasaProgramKerja()
                ->where('kegiatan', $kegiatan)
                ->where(function ($query) {
                    $query->whereNull('status')
                        ->orWhere('status', '!=', 1)
                        ->orWhereNull('aktual_selesai');
                })
                ->update([
                    'status' => 1,
                    'aktual_selesai' => $completedDate ?? now()->toDateString(),
                ]);
        }

        return $this->linimasaProgramKerja()
            ->where('kegiatan', $kegiatan)
            ->where(function ($query) {
                $query->where('status', 1)
                    ->orWhereNotNull('aktual_selesai');
            })
            ->update([
                'status' => 0,
                'aktual_selesai' => null,
            ]);
    }

    public function syncAllPlanningTasksFromCurrentData(): int
    {
        $planningTasks = $this->linimasaProgramKerja()
            ->where('input_phase', 'Planning')
            ->get();

        if ($planningTasks->isEmpty()) {
            return 0;
        }

        $parentTasks = $this->tanggalPelaksanaanKegiatan
            ? $this->tanggalPelaksanaanKegiatan->linimasaProgramKerja()->get()
            : collect();

        $updated = 0;

        foreach ($planningTasks as $task) {
            $normalizedSlug = \App\Utils\Event\EventDataSyncHelper::normalizeSlugForFrequency(
                $task->kegiatan,
                $task->input_phase,
                $task->slug,
                $this
            );
            if ($task->slug !== $normalizedSlug) {
                $task->updateQuietly(['slug' => $normalizedSlug]);
                $updated++;
            }

            if ($task->kegiatan === self::EVENT_DATA_PLANNING_TASK || array_key_exists($task->kegiatan ?? '', self::PLANNING_TASK_RELATIONS)) {
                $updated += $this->syncPlanningTaskCompletion($task->kegiatan);
                continue;
            }

            // Proposal-level Planning task: automatically mark completed on frequency.
            $parentMatch = $task->id_aktivitas_kunci
                ? $parentTasks->firstWhere('id_aktivitas_kunci', $task->id_aktivitas_kunci)
                : $parentTasks->firstWhere('kegiatan', $task->kegiatan);
            $completedDate = $parentMatch?->aktual_selesai ?? $task->aktual_selesai ?? now()->toDateString();

            if ((int) $task->status !== 1 || $task->aktual_selesai === null) {
                $task->updateQuietly([
                    'status' => 1,
                    'aktual_selesai' => $completedDate,
                ]);
                $updated++;
            }
        }

        return $updated;
    }

    public function getPerencanaanSubmitBlockReason(): ?string
    {
        $proposal = $this->tanggalPelaksanaanKegiatan?->approvalProposal;
        if (! $proposal) {
            return 'Proposal event belum dibuat / diajukan.';
        }

        if (! $proposal->status_approved?->isReadyForPersiapan()) {
            return 'Proposal event belum disetujui (Status: ' . ($proposal->status_approved?->getLabel() ?? 'Belum Diajukan') . ').';
        }

        if ($this->linimasaProgramKerja()->doesntExist()) {
            return 'Linimasa event belum dibuat / disalin.';
        }

        $unfinishedCount = $this->linimasaProgramKerja()
            ->where('input_phase', 'Planning')
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhere('status', '!=', 1)
                    ->orWhereNull('aktual_selesai');
            })
            ->count();

        if ($unfinishedCount > 0) {
            return "Masih ada {$unfinishedCount} tugas Planning pada linimasa yang belum selesai.";
        }

        return null;
    }

    public function canSubmitLpj(): bool
    {
        $validation = $this->getLpjSubmitValidationDetails();
        return $validation['can_submit'];
    }

    public function getLpjSubmitBlockReasonSummary(): ?string
    {
        $details = $this->getLpjSubmitValidationDetails();
        if ($details['can_submit']) {
            return null;
        }

        $failed = array_filter($details['reasons'], fn($r) => !$r['status']);
        $messages = array_map(fn($r) => '• ' . $r['message'], $failed);

        return "LPJ belum dapat disubmit:\n" . implode("\n", $messages);
    }

    public function getLpjSubmitValidationDetails(): array
    {
        $reasons = [];

        $isManajemen = false;
        try {
            if ($this->relationLoaded('tanggalPelaksanaanKegiatan')) {
                $isManajemen = (bool) $this->tanggalPelaksanaanKegiatan?->programKerja?->isManajemenProject();
            } elseif ($this->id_tanggal_pelaksanaan_kegiatan && \Illuminate\Support\Facades\Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
                $isManajemen = (bool) $this->tanggalPelaksanaanKegiatan?->programKerja?->isManajemenProject();
            }

            if (! $isManajemen && auth()->check() && auth()->user()->hasRole('MANAJEMEN')) {
                $isManajemen = true;
            }
        } catch (\Throwable $e) {
            $isManajemen = auth()->check() && auth()->user()->hasRole('MANAJEMEN');
        }

        if ($isManajemen) {
            $reasons[] = [
                'key' => 'pelaksanaan',
                'label' => 'Submit Pelaksanaan Event',
                'status' => true,
                'message' => 'Fase Pelaksanaan dilewati untuk alur Manajemen.',
                'action_label' => null,
                'action_url' => null,
            ];

            $reasons[] = [
                'key' => 'output_kunci',
                'label' => 'Kegiatan Output Kunci Event',
                'status' => true,
                'message' => 'Output Kunci tidak disyaratkan untuk alur Manajemen.',
            ];
        } else {
            // 1. Check Pelaksanaan Submitted
            $isPelaksanaanSubmitted = $this->pelaksanaan_submitted_at !== null;
            $reasons[] = [
                'key' => 'pelaksanaan',
                'label' => 'Submit Pelaksanaan Event',
                'status' => $isPelaksanaanSubmitted,
                'message' => $isPelaksanaanSubmitted
                    ? 'Fase Pelaksanaan Event sudah disubmit.'
                    : 'Fase Pelaksanaan Event belum disubmit.',
                'action_label' => 'Menuju Pelaksanaan Event',
                'action_url' => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-pelaksanaan', ['record' => $this->id]),
            ];

            // 2. Check Kegiatan Linimasa 'Update Output Kunci' & Data Output Kunci
            $targetOutputsCount = \App\Models\KegiatanOutputKunci::where('id_tgl_event', $this->id_tanggal_pelaksanaan_kegiatan)->count();
            $outputTask = $this->linimasaProgramKerja()
                ->where('kegiatan', 'Update Output Kunci')
                ->first();

            $actualOutputs = $this->outputKunciFrekuensiKegiatan;

            if ($targetOutputsCount === 0 && $actualOutputs->isEmpty()) {
                $reasons[] = [
                    'key' => 'output_kunci',
                    'label' => 'Kegiatan Output Kunci Event',
                    'status' => true,
                    'message' => 'Event tidak memiliki Output Kunci yang disyaratkan.',
                ];
            } elseif (!$outputTask) {
                $reasons[] = [
                    'key' => 'output_kunci',
                    'label' => 'Kegiatan Output Kunci Event',
                    'status' => false,
                    'message' => 'Kegiatan linimasa "Update Output Kunci" belum dibuat / disinkronkan.',
                    'action_label' => 'Isi Output Kunci di Pelaksanaan',
                    'action_url' => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-pelaksanaan', ['record' => $this->id]) . '?relation=output_kunci',
                ];
            } elseif ((int)$outputTask->status !== 1 || $outputTask->aktual_selesai === null) {
                $unfinishedCount = $actualOutputs->filter(fn($item) => empty($item->aktual))->count();
                $message = 'Kegiatan linimasa "Update Output Kunci" belum aktual selesai';
                if ($unfinishedCount > 0) {
                    $message .= " (terdapat {$unfinishedCount} item Output Kunci yang belum diisi nilai aktualnya)";
                }
                $message .= '.';

                $reasons[] = [
                    'key' => 'output_kunci',
                    'label' => 'Kegiatan Output Kunci Event',
                    'status' => false,
                    'message' => $message,
                    'action_label' => 'Isi Output Kunci di Pelaksanaan',
                    'action_url' => \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-pelaksanaan', ['record' => $this->id]) . '?relation=output_kunci',
                ];
            } else {
                $reasons[] = [
                    'key' => 'output_kunci',
                    'label' => 'Kegiatan Output Kunci Event',
                    'status' => true,
                    'message' => 'Kegiatan linimasa "Update Output Kunci" telah aktual selesai.',
                ];
            }
        }

        $canSubmit = collect($reasons)->every(fn($r) => $r['status'] === true);

        return [
            'can_submit' => $canSubmit,
            'reasons' => $reasons,
        ];
    }

    public function panitiaEventPersiapan()
    {
        return $this->hasMany(PanitiaEventFrekuensiPersiapan::class, 'id_tgl_frekuensi', 'id');
    }

    public function daftarMateriPersiapan()
    {
        return $this->hasMany(DaftarMateriEventFrekuensiPersiapan::class, 'id_tgl_frekuensi', 'id');
    }

    public function daftarSdmPersiapan()
    {
        return $this->hasMany(DaftarSDMEventFrekuensiPersiapan::class, 'id_tgl_frekuensi', 'id');
    }

    public function kebutuhanEventPersiapan()
    {
        return $this->hasMany(KebutuhanEventFrekuensiPersiapan::class, 'id_tgl_frekuensi', 'id');
    }

    public function rincianKebutuhanEventPersiapan()
    {
        return $this->hasManyThrough(
            RincianKebutuhanEventFrekuensiPersiapan::class,
            KebutuhanEventFrekuensiPersiapan::class,
            'id_tgl_frekuensi',
            'id_kebutuhan_event_persiapan',
            'id',
            'id'
        );
    }

    public function rundownPersiapan()
    {
        return $this->hasMany(RundownTanggalFrekuensiPersiapan::class, 'id_tgl_frekuensi', 'id');
    }

    public function rundownEventPersiapan()
    {
        return $this->hasManyThrough(
            RundownEventFrekuensiPersiapan::class,
            RundownTanggalFrekuensiPersiapan::class,
            'id_tgl_frekuensi',
            'id_tanggal_rundown_persiapan',
            'id',
            'id'
        );
    }

    public function rincianPeserta()
    {
        return $this->hasMany(RincianPesertaEventFrekuensi::class, 'id_tgl_frekuensi');
    }

    public function aktorPanitia()
    {
        return $this->hasManyThrough(
            AktorPanitiaFrekuensiPersiapan::class,
            PanitiaEventFrekuensiPersiapan::class,
            'id_tgl_frekuensi',
            'id_panitia_frekuensi_persiapan',
            'id',
            'id'
        );
    }

    public function aktorSdm()
    {
        return $this->hasManyThrough(
            AktorSdmEventFrekuensiPersiapan::class,
            DaftarSDMEventFrekuensiPersiapan::class,
            'id_tgl_frekuensi',
            'id_daftar_sdm_frekuensi_persiapan',
            'id',
            'id'
        );
    }

    public function revisiPerencanaan()
    {
        return $this->hasMany(RevisiPerencanaan::class, 'id_tgl_frekuensi');
    }

    public function realisasiAnggaran()
    {
        return $this->hasMany(RealisasiAnggaran::class, 'id_tgl_frekuensi', 'id');
    }

    public function approvalLpj()
    {
        return $this->hasOne(ApprovalLpj::class, 'id_tgl_frekuensi');
    }

    public function isLpjSubmittedOrApproved(): bool
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')
            || ! \Illuminate\Support\Facades\Schema::hasColumn('tanggal_frekuensi_pelaksanaan_projects', 'lpj_submitted_at')) {
            return false;
        }

        $hasApprovalLpjTable = \Illuminate\Support\Facades\Schema::hasTable('approval_lpj');

        $parent = $this->relationLoaded('tanggalPelaksanaanKegiatan') ? $this->tanggalPelaksanaanKegiatan : $this->tanggalPelaksanaanKegiatan()->first();
        $frekuensi = StatusFrekuensi::fromValue($parent?->frekuensi);
        if ($frekuensi?->isSingleTanggal() && $parent?->id) {
            $submittedSibling = $parent->relationLoaded('tanggalFrekuensiPelaksanaanProject')
                ? $parent->tanggalFrekuensiPelaksanaanProject->first(fn($f) => $f->lpj_submitted_at !== null)
                : TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $parent->id)
                ->whereNotNull('lpj_submitted_at')
                ->first();

            if ($submittedSibling) {
                if (!$hasApprovalLpjTable) {
                    return true;
                }
                $approval = $submittedSibling->relationLoaded('approvalLpj') ? $submittedSibling->approvalLpj : $submittedSibling->approvalLpj()->first();
                if ($approval && $approval->status_approved?->isRejected()) {
                    return false;
                }
                return true;
            }

            return false;
        }

        if ($this->lpj_submitted_at === null) {
            return false;
        }

        if (!$hasApprovalLpjTable) {
            return true;
        }

        $approval = $this->relationLoaded('approvalLpj') ? $this->approvalLpj : $this->approvalLpj()->first();
        if ($approval && $approval->status_approved?->isRejected()) {
            return false;
        }

        return true;
    }

    public function penggunaanAnggaran()
    {
        return $this->hasMany(PenggunaanAnggaran::class, 'id_tanggal_frekuensi_pelaksanaan_project', 'id');
    }

    public function pengajuanPencairanAnggaran()
    {
        return $this->hasMany(PengajuanPencairanAnggaran::class, 'id_tgl_frekuensi', 'id');
    }

    public function notaPenggunaanAnggaran()
    {
        return $this->hasMany(NotaPenggunaanAnggaran::class, 'id_tanggal_frekuensi_pelaksanaan_project', 'id');
    }

    public function notaRealisasiAnggaran()
    {
        return $this->hasMany(NotaRealisasiAnggaran::class, 'id_tanggal_frekuensi_pelaksanaan_project', 'id');
    }

    public function cashIns()
    {
        return $this->hasMany(CashIn::class, 'id_tanggal_frekuensi_pelaksanaan_project', 'id');
    }

    public function defisits()
    {
        return $this->hasMany(Defisit::class, 'id_tanggal_frekuensi_pelaksanaan_project', 'id');
    }

    /**
     * Scope query hanya untuk frekuensi berulang (Multi-Tanggal frekuensi ke-2, ke-3, dst)
     * yang proposal induknya sudah siap untuk fase persiapan.
     */
    public function scopeOnlyRecurringPerencanaan(Builder $query): Builder
    {
        $multiTanggalStatuses = [
            StatusFrekuensi::Bulanan,
            StatusFrekuensi::Bulan2,
            StatusFrekuensi::Kuartal,
        ];

        return $query
            ->whereHas('tanggalPelaksanaanKegiatan', function (Builder $q) use ($multiTanggalStatuses) {
                $q->whereIn('frekuensi', $multiTanggalStatuses)
                    ->whereHas('approvalProposal', function (Builder $aq) {
                        $aq->whereIn('status_approved', StatusApprovalProposal::values(StatusApprovalProposal::readyForPersiapan()));
                    });
            })
            ->whereRaw('tanggal_frekuensi_pelaksanaan_projects.id != (
                SELECT MIN(sub.id) 
                FROM tanggal_frekuensi_pelaksanaan_projects AS sub 
                WHERE sub.id_tanggal_pelaksanaan_kegiatan = tanggal_frekuensi_pelaksanaan_projects.id_tanggal_pelaksanaan_kegiatan
            )');
    }

    /**
     * Cek apakah record frekuensi ini adalah frekuensi pertama dari event terkait.
     */
    public function isFirstFrequency(): bool
    {
        if (!$this->id_tanggal_pelaksanaan_kegiatan) {
            return false;
        }

        $minId = static::withoutGlobalScopes()
            ->where('id_tanggal_pelaksanaan_kegiatan', $this->id_tanggal_pelaksanaan_kegiatan)
            ->min('id');

        return (int) $this->id === (int) $minId;
    }

    /**
     * Cek apakah frekuensi ini memenuhi syarat untuk siklus submit/approval Perencanaan Berulang.
     * Hanya berlaku untuk event Multi-Tanggal dan bukan frekuensi pertama.
     */
    public function isRecurringPerencanaanEligible(): bool
    {
        $kegiatan = $this->tanggalPelaksanaanKegiatan;
        if (!$kegiatan || !$kegiatan->frekuensi?->isMultiTanggal()) {
            return false;
        }

        return !$this->isFirstFrequency();
    }
}
