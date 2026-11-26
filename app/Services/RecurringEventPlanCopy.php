<?php

namespace App\Services;

use App\Enums\StatusPerencanaan;
use App\Models\TanggalFrekuensiPelaksanaanProject as Frequency;
use App\Utils\Database\QueryUtils;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecurringEventPlanCopy
{
    public const DATE_MODE_PERIOD = 'period';

    public const DATE_MODE_SHIFT = 'shift';

    // Explicit planning fields only: no actuals, files, approvals, attendance or financial records.
    private const PLAN_RELATIONS = [
        'daftarMateri' => [
            'label' => 'Materi',
            'planRelation' => 'daftarMateri',
            'planFields' => ['materi', 'deskripsi', 'keterangan', 'id_output_outcome'],
            'prepRelation' => 'daftarMateriPersiapan',
            'prepFields' => ['materi', 'deskripsi', 'keterangan', 'id_output_outcome'],
        ],
        'panitiaEvent' => [
            'label' => 'Panitia',
            'planRelation' => 'panitiaEvent',
            'planFields' => ['id_peran_panitia', 'tugas'],
            'planChild' => 'aktorPanitiaProgramKerja',
            'planChildFields' => ['id_employee', 'sumber'],
            'prepRelation' => 'panitiaEventPersiapan',
            'prepFields' => ['id_peran_panitia', 'tugas'],
            'prepChild' => 'aktorPanitiaPersiapan',
            'prepChildFields' => ['id_employee', 'sumber'],
        ],
        'kebutuhanEvent' => [
            'label' => 'Kebutuhan',
            'planRelation' => 'kebutuhanEvent',
            'planFields' => ['penyedia_kebutuhan', 'tanggal_mulai_dibutuhkan'],
            'planChild' => 'rincianKebutuhanEvent',
            'planChildFields' => ['item_kebutuhan', 'jumlah', 'durasi'],
            'prepRelation' => 'kebutuhanEventPersiapan',
            'prepFields' => ['penyedia_kebutuhan', 'tanggal_mulai_dibutuhkan'],
            'prepChild' => 'rincianKebutuhanEventPersiapan',
            'prepChildFields' => ['item_kebutuhan', 'jumlah', 'durasi'],
        ],
        'rundownTanggal' => [
            'label' => 'Tanggal rundown',
            'planRelation' => 'rundownTanggal',
            'planFields' => ['tanggal', 'keterangan'],
            'planChild' => 'rundownEvent',
            'planChildFields' => ['jam_mulai', 'jam_selesai', 'aktivitas', 'id_daftar_materi', 'PIC', 'lokasi'],
            'planMaterialFk' => 'id_daftar_materi',
            'prepRelation' => 'rundownPersiapan',
            'prepFields' => ['tanggal', 'keterangan'],
            'prepChild' => 'rundownEventPersiapan',
            'prepChildFields' => ['jam_mulai', 'jam_selesai', 'aktivitas', 'id_daftar_materi_persiapan', 'PIC', 'lokasi'],
            'prepMaterialFk' => 'id_daftar_materi_persiapan',
        ],
        'daftarSdmNonPanitia' => [
            'label' => 'SDM non-panitia',
            'planRelation' => 'daftarSdmNonPanitia',
            'planFields' => ['peran', 'tugas'],
            'planChild' => 'aktorSdmBukanPanitia',
            'planChildFields' => ['nama', 'sumber'],
            'prepRelation' => 'daftarSdmPersiapan',
            'prepFields' => ['peran', 'tugas'],
            'prepChild' => 'aktorSdmPersiapan',
            'prepChildFields' => ['nama', 'sumber'],
        ],
    ];

    private const PARTICIPANT_RELATIONS = [
        'sasaranPeserta' => [
            'label' => 'Sasaran peserta',
            'fields' => ['id_jenjang', 'id_satuan_peserta', 'jumlah_peserta'],
            'defaults' => [],
        ],
        'rincianPeserta' => [
            'label' => 'Rincian peserta',
            'fields' => ['id_kategori_aktor', 'jenjang', 'nama_peserta', 'unit'],
            'defaults' => ['kehadiran' => false],
        ],
    ];

    private function accessible(): Builder
    {
        abort_unless(auth()->user()?->hasRole(['PIC', 'PIC_EVENT']), 403);

        return QueryUtils::applyAccessControl(Frequency::query()->where('is_active', true), 'tanggalPelaksanaanKegiatan.programKerja');
    }

    private function target(Frequency $target, bool $lock = false): Frequency
    {
        $query = $this->accessible()->whereKey($target->getKey());
        $fresh = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($fresh, 403);
        if (! $fresh->isRecurringPerencanaanEligible() || ! in_array($fresh->status_perencanaan, [null, StatusPerencanaan::REJECTED], true)) {
            $this->invalid('Tujuan harus berupa perencanaan berulang yang masih draft atau ditolak.');
        }
        if (! $fresh->tanggal_mulai || ! $fresh->tanggalPelaksanaanKegiatan?->id_program_kerja) {
            $this->invalid('Tanggal atau program kerja tujuan belum lengkap.');
        }

        return $fresh;
    }

    private function sources(Frequency $target): Builder
    {
        return $this->accessible()
            ->whereKeyNot($target->id)
            ->where('status_perencanaan', StatusPerencanaan::APPROVED)
            ->where('tanggal_mulai', '<', $target->tanggal_mulai)
            ->whereHas('tanggalPelaksanaanKegiatan', fn (Builder $q) => $q->where('id_program_kerja', $target->tanggalPelaksanaanKegiatan->id_program_kerja));
    }

    public function options(Frequency $target): array
    {
        $target = $this->target($target);

        return $this->sources($target)->with('tanggalPelaksanaanKegiatan')->orderByDesc('tanggal_mulai')->get()
            ->mapWithKeys(fn (Frequency $source) => [$source->id => $this->label($source)])->all();
    }

    public function latestOptionId(Frequency $target): ?int
    {
        $first = array_key_first($this->options($target));

        return $first === null ? null : (int) $first;
    }

    private function label(Frequency $record): string
    {
        return $this->schedule($record).' — '.$record->tanggalPelaksanaanKegiatan->nama_kegiatan.' (#'.$record->id.')';
    }

    private function schedule(Frequency $record): string
    {
        return Carbon::executeWithLocale('id', fn () => \App\Utils\Event\DisplayJadwalPelaksanaan::getDetailState($record));
    }

    private function source(Frequency $target, int $sourceId): Frequency
    {
        $source = $this->sources($target)->whereKey($sourceId)->first();
        if (! $source) {
            $this->invalid('Pilih frekuensi sebelumnya yang aktif, sudah disetujui, dan berada dalam program kerja serta akses Anda.');
        }
        $relations = ['linimasaProgramKerja', 'tanggalPelaksanaanKegiatan.linimasaProgramKerja'];
        foreach (self::PLAN_RELATIONS as $config) {
            $relations[] = isset($config['planChild']) ? $config['planRelation'].'.'.$config['planChild'] : $config['planRelation'];
            $relations[] = isset($config['prepChild']) ? $config['prepRelation'].'.'.$config['prepChild'] : $config['prepRelation'];
        }
        foreach (array_keys(self::PARTICIPANT_RELATIONS) as $relation) {
            $relations[] = $relation;
        }
        $source->load($relations);
        if ($this->timeline($source)->isEmpty()) {
            $this->invalid('Frekuensi sumber belum memiliki linimasa rencana selain Desain. Tidak ada penggantian data.');
        }

        return $source;
    }

    private function usesPreparationSource(Frequency $source): bool
    {
        foreach (self::PLAN_RELATIONS as $config) {
            if ($source->{$config['prepRelation']}->isNotEmpty()) {
                return true;
            }
        }

        return false;
    }

    private function timeline(Frequency $source)
    {
        return $source->linimasaProgramKerja->reject(fn ($item) => $item->input_phase === 'Design');
    }

    public function summary(Frequency $target, int $sourceId, string $dateMode = self::DATE_MODE_PERIOD): array
    {
        $this->validateDateMode($dateMode);
        $target = $this->target($target);
        $source = $this->source($target, $sourceId);
        $usePreparation = $this->usesPreparationSource($source);
        $days = (int) Carbon::parse($source->tanggal_mulai)->diffInDays(Carbon::parse($target->tanggal_mulai), false);
        $rows = [];
        foreach (self::PLAN_RELATIONS as $relation => $config) {
            $sourceRelation = $usePreparation ? $config['prepRelation'] : $config['planRelation'];
            $rows[] = ['label' => $config['label'], 'source' => $source->$sourceRelation->count(), 'target' => $target->$relation()->count()];
        }
        foreach (self::PARTICIPANT_RELATIONS as $relation => $config) {
            $rows[] = ['label' => $config['label'], 'source' => $source->$relation->count(), 'target' => $target->$relation()->count()];
        }
        $rows[] = ['label' => 'Linimasa selain Desain', 'source' => $this->timeline($source)->count(), 'target' => $target->linimasaProgramKerja->reject(fn ($item) => $item->input_phase === 'Design')->count()];

        $rundownSourceRel = $usePreparation ? self::PLAN_RELATIONS['rundownTanggal']['prepRelation'] : self::PLAN_RELATIONS['rundownTanggal']['planRelation'];
        $targetEnd = $target->tanggal_selesai ?? $target->tanggal_mulai;
        $hasRundownOverflow = $source->$rundownSourceRel->contains(function ($item) use ($days, $targetEnd) {
            return $item->tanggal && Carbon::parse($item->tanggal)->addDays($days)->gt(Carbon::parse($targetEnd));
        });

        return [
            'source' => [
                'name' => $source->tanggalPelaksanaanKegiatan->nama_kegiatan,
                'schedule' => $this->schedule($source),
                'stage' => $usePreparation ? 'Persiapan (data terbaru)' : 'Perencanaan',
            ],
            'target' => ['name' => $target->tanggalPelaksanaanKegiatan->nama_kegiatan, 'schedule' => $this->schedule($target)],
            'date_mode_label' => $dateMode === self::DATE_MODE_PERIOD
                ? 'Sesuaikan ke periode event tujuan (otomatis per fase)'
                : 'Geser sesuai selisih hari dari jadwal sumber',
            'rundown_overflow_warning' => $hasRundownOverflow
                ? 'Sebagian tanggal rundown sumber melewati tanggal selesai event tujuan setelah digeser; periksa kembali tab Rundown setelah menyalin.'
                : null,
            'rows' => $rows,
        ];
    }

    public function execute(Frequency $target, int $sourceId, string $dateMode = self::DATE_MODE_PERIOD): void
    {
        $this->validateDateMode($dateMode);
        DB::transaction(function () use ($target, $sourceId, $dateMode) {
            $target = $this->target($target, lock: true);
            $source = $this->source($target, $sourceId);
            $usePreparation = $this->usesPreparationSource($source);
            $days = (int) Carbon::parse($source->tanggal_mulai)->diffInDays(Carbon::parse($target->tanggal_mulai), false);
            $materials = [];
            // Delete children explicitly as well: do not depend on database cascade configuration.
            foreach (array_reverse(self::PLAN_RELATIONS, true) as $relation => $config) {
                foreach ($target->$relation()->get() as $old) {
                    if (isset($config['planChild'])) {
                        $old->{$config['planChild']}()->delete();
                    }
                    $old->delete();
                }
            }
            foreach (self::PLAN_RELATIONS as $relation => $config) {
                $sourceRelation = $usePreparation ? $config['prepRelation'] : $config['planRelation'];
                $sourceFields = $usePreparation ? $config['prepFields'] : $config['planFields'];
                $sourceChild = $usePreparation ? ($config['prepChild'] ?? null) : ($config['planChild'] ?? null);
                $sourceChildFields = $usePreparation ? ($config['prepChildFields'] ?? []) : ($config['planChildFields'] ?? []);
                $sourceMaterialFk = $usePreparation ? ($config['prepMaterialFk'] ?? null) : ($config['planMaterialFk'] ?? null);
                $targetChild = $config['planChild'] ?? null;

                foreach ($source->$sourceRelation as $item) {
                    $data = $item->only($sourceFields);
                    foreach (['tanggal', 'tanggal_mulai_dibutuhkan'] as $date) {
                        if (isset($data[$date])) {
                            $data[$date] = Carbon::parse($data[$date])->addDays($days)->toDateString();
                        }
                    }
                    $new = $target->$relation()->create($data);
                    if ($relation === 'daftarMateri') {
                        $materials[$item->id] = $new->id;
                    }
                    if ($sourceChild !== null && $targetChild !== null) {
                        foreach ($item->{$sourceChild} as $child) {
                            $childData = $child->only($sourceChildFields);
                            if ($sourceMaterialFk !== null && array_key_exists($sourceMaterialFk, $childData)) {
                                $oldId = $childData[$sourceMaterialFk];
                                unset($childData[$sourceMaterialFk]);
                                if ($oldId !== null) {
                                    if (! isset($materials[$oldId])) {
                                        $this->invalid('Materi rundown sumber tidak berada dalam frekuensi sumber. Salinan dibatalkan.');
                                    }
                                    $childData['id_daftar_materi'] = $materials[$oldId];
                                } else {
                                    $childData['id_daftar_materi'] = null;
                                }
                            }
                            $new->{$targetChild}()->create($childData);
                        }
                    }
                }
            }
            foreach (self::PARTICIPANT_RELATIONS as $relation => $config) {
                $target->$relation()->delete();
                foreach ($source->$relation as $item) {
                    $target->$relation()->create([...$item->only($config['fields']), ...$config['defaults']]);
                }
            }
            // Bulk deletion avoids completion hooks submitting an incomplete copy midway.
            $target->linimasaProgramKerja()->where(fn (Builder $q) => $q->whereNull('input_phase')->orWhere('input_phase', '!=', 'Design'))->delete();
            $parentTasks = $source->tanggalPelaksanaanKegiatan?->linimasaProgramKerja ?? collect();
            foreach ($this->timeline($source) as $item) {
                $data = $item->only(['id_aktivitas_kunci', 'id_employee', 'kegiatan', 'output', 'input_phase', 'slug']);
                $dates = $this->resolveTimelineDates($target, $item, $days, $dateMode);
                $data['slug'] = \App\Utils\Event\EventDataSyncHelper::normalizeSlugForFrequency(
                    $item->kegiatan,
                    $item->input_phase,
                    $item->slug,
                    $target
                );
                $completion = $this->resolveCopiedTimelineCompletion($target, $item, $parentTasks);
                $target->linimasaProgramKerja()->create([...$data, ...$dates, ...$completion]);
            }
        });
    }

    private function resolveCopiedTimelineCompletion(Frequency $target, mixed $item, \Illuminate\Support\Collection $parentTasks): array
    {
        if ($item->input_phase !== 'Planning') {
            return ['status' => 0, 'aktual_selesai' => null, 'url_file' => null];
        }

        if ($item->kegiatan === Frequency::EVENT_DATA_PLANNING_TASK) {
            return ['status' => 1, 'aktual_selesai' => now()->toDateString(), 'url_file' => null];
        }

        if (array_key_exists($item->kegiatan ?? '', Frequency::PLANNING_TASK_RELATIONS)) {
            $relation = Frequency::PLANNING_TASK_RELATIONS[$item->kegiatan];
            if ($target->$relation()->exists()) {
                return ['status' => 1, 'aktual_selesai' => now()->toDateString(), 'url_file' => null];
            }

            return ['status' => 0, 'aktual_selesai' => null, 'url_file' => null];
        }

        $parentMatch = $item->id_aktivitas_kunci
            ? $parentTasks->firstWhere('id_aktivitas_kunci', $item->id_aktivitas_kunci)
            : $parentTasks->firstWhere('kegiatan', $item->kegiatan);

        return [
            'status' => 1,
            'aktual_selesai' => $parentMatch?->aktual_selesai ?? $item->aktual_selesai ?? now()->toDateString(),
            'url_file' => null,
        ];
    }

    private function validateDateMode(string $dateMode): void
    {
        if (! in_array($dateMode, [self::DATE_MODE_PERIOD, self::DATE_MODE_SHIFT], true)) {
            $this->invalid('Mode penyesuaian tanggal linimasa tidak valid.');
        }
    }

    private function resolveTimelineDates(Frequency $target, mixed $item, int $days, string $dateMode): array
    {
        if ($dateMode === self::DATE_MODE_SHIFT) {
            return [
                'rencana_mulai' => $item->rencana_mulai === null ? null : Carbon::parse($item->rencana_mulai)->addDays($days)->toDateString(),
                'rencana_selesai' => $item->rencana_selesai === null ? null : Carbon::parse($item->rencana_selesai)->addDays($days)->toDateString(),
            ];
        }

        $targetStart = Carbon::parse($target->tanggal_mulai);
        $targetEnd = Carbon::parse($target->tanggal_selesai ?? $target->tanggal_mulai);

        [$phaseStart, $phaseEnd] = match ($item->input_phase) {
            'Implementation and Monitoring' => [
                $targetStart->toDateString(),
                $targetEnd->toDateString(),
            ],
            'Reporting and Evaluation' => [
                $targetEnd->copy()->addDay()->toDateString(),
                $targetEnd->copy()->addWeeks(2)->toDateString(),
            ],
            default => (function () use ($targetStart, $targetEnd) {
                $start = $targetStart->copy()->subMonth();
                $end = $targetEnd->copy()->subWeek();
                if ($end->lt($start)) {
                    $end = $targetStart->copy()->subWeek();
                }

                return [$start->toDateString(), $end->toDateString()];
            })(),
        };

        return [
            'rencana_mulai' => $item->rencana_mulai === null ? null : $phaseStart,
            'rencana_selesai' => $item->rencana_selesai === null ? null : $phaseEnd,
        ];
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['source_event' => $message]);
    }
}
