<?php

namespace App\Utils\Event;

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Enums\StatusFrekuensi;
use App\Models\BiWeeklyDates;
use App\Models\LinimasaEventFrekuensi;
use App\Models\LinimasaProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EventDataSyncHelper
{
    public static function normalizeSlugForFrequency(
        ?string $kegiatan,
        ?string $inputPhase,
        ?string $rawSlug,
        TanggalFrekuensiPelaksanaanProject $frekuensi
    ): ?string {
        if ($inputPhase === 'Planning') {
            $planningSlugs = [
                TanggalFrekuensiPelaksanaanProject::EVENT_DATA_PLANNING_TASK => "{$frekuensi->id}/edit",
                'Membuat daftar panitia' => "{$frekuensi->id}/edit/panitia",
                'Membuat daftar materi event' => "{$frekuensi->id}/edit/materi",
                'Membuat daftar SDM non panitia' => "{$frekuensi->id}/edit/sdm",
                'Membuat daftar kebutuhan' => "{$frekuensi->id}/edit/kebutuhan",
                'Membuat daftar rundown' => "{$frekuensi->id}/edit/rundown",
            ];

            if (array_key_exists($kegiatan ?? '', $planningSlugs)) {
                return $planningSlugs[$kegiatan];
            }

            if ($rawSlug !== null && preg_match('/^\d+\/(persiapan|pelaksanaan|lpj)(\?.*)?$/', $rawSlug, $matches)) {
                return $frekuensi->id . '/' . $matches[1] . ($matches[2] ?? '');
            }

            return null;
        }

        if ($rawSlug === null || $rawSlug === '') {
            return null;
        }

        if (str_contains($rawSlug, 'edit/tujuan') || str_contains($rawSlug, 'relation=budget')) {
            return null;
        }

        $normalized = str_replace('/edit/sdmNonPanitia', '/edit/sdm', $rawSlug);

        return preg_replace('/^\d+(?=\/|\?|$)/', (string) $frekuensi->id, $normalized);
    }

    /**
     * Definisi relasi perencanaan yang disalin dari event induk ke frekuensi pertama.
     */
    private static function planningRelationsConfig(): array
    {
        return [
            'daftarMateri' => [
                'materi',
                'deskripsi',
            ],
            'panitiaEvent' => [
                'fields' => ['id_peran_panitia', 'tugas'],
                'children' => [
                    'aktorPanitiaProgramKerja' => ['id_employee'],
                ],
            ],
            'kebutuhanEvent' => [
                'fields' => ['penyedia_kebutuhan', 'tanggal_mulai_dibutuhkan'],
                'children' => [
                    'rincianKebutuhanEvent' => ['item_kebutuhan', 'jumlah', 'durasi'],
                ],
            ],
            'rundownTanggal' => [
                'fields' => ['tanggal', 'keterangan'],
                'children' => [
                    'rundownEvent' => ['jam_mulai', 'jam_selesai', 'aktivitas', 'id_daftar_materi', 'PIC', 'lokasi'],
                ],
            ],
            'daftarSdmNonPanitia' => [
                'fields' => ['peran', 'tugas', 'id_program_kerja'],
                'children' => [
                    'aktorSdmBukanPanitia' => ['nama'],
                ],
            ],
        ];
    }

    /**
     * Copy data from TanggalPelaksanaanKegiatan to its first TanggalFrekuensiPelaksanaanProject.
     */
    public static function copyDataToFirstFrekuensi(TanggalPelaksanaanKegiatan $event): void
    {
        $firstFrekuensi = $event->tanggalFrekuensiPelaksanaanProject()->orderBy('id')->first();
        if (!$firstFrekuensi) {
            return;
        }

        DB::transaction(function () use ($event, $firstFrekuensi) {
            $firstFrekuensi->update([
                'id_employee' => $event->id_employee ?? null,
                'lokasi_kegiatan' => $event->lokasi_kegiatan ?? null,
                'nama_sub_kegiatan' => $event->nama_sub_kegiatan ?? null,
                'status_perencanaan' => StatusPerencanaan::APPROVED
            ]);

            self::copyEventRelationsToFrequency($event, $firstFrekuensi, onlyWhenTargetEmpty: false);
            self::copyLinimasaFromBlueprint($event, $firstFrekuensi, onlyMissing: false);
            self::copyPlanningToPreparation($firstFrekuensi);
        });
    }

    /**
     * Sinkronisasi aman untuk frekuensi pertama event yang proposalnya sudah DIAPPROVE_FINANCE
     * tanpa menghapus atau mereset progres linimasa maupun pelaksanaan yang sudah berjalan.
     */
    public static function syncApprovedFirstFrequency(TanggalPelaksanaanKegiatan $event): bool
    {
        if (! Schema::hasTable('approval_proposal') || ! Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
            return false;
        }

        $isApproved = $event->approvalProposal()
            ->withoutGlobalScopes()
            ->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE->value)
            ->exists();

        if (! $isApproved) {
            return false;
        }

        $firstFrekuensi = $event->tanggalFrekuensiPelaksanaanProject()
            ->withoutGlobalScopes()
            ->orderBy('id')
            ->first();

        if (! $firstFrekuensi) {
            return false;
        }

        $changed = false;

        DB::transaction(function () use ($event, $firstFrekuensi, &$changed) {
            $updates = [];

            if ($firstFrekuensi->status_perencanaan !== StatusPerencanaan::APPROVED) {
                $updates['status_perencanaan'] = StatusPerencanaan::APPROVED;
            }
            if ($firstFrekuensi->id_employee === null && $event->id_employee !== null) {
                $updates['id_employee'] = $event->id_employee;
            }
            if ($firstFrekuensi->lokasi_kegiatan === null && $event->lokasi_kegiatan !== null) {
                $updates['lokasi_kegiatan'] = $event->lokasi_kegiatan;
            }
            if ($firstFrekuensi->nama_sub_kegiatan === null && $event->nama_sub_kegiatan !== null) {
                $updates['nama_sub_kegiatan'] = $event->nama_sub_kegiatan;
            }

            if ($updates !== []) {
                $firstFrekuensi->update($updates);
                $changed = true;
            }

            if (self::copyEventRelationsToFrequency($event, $firstFrekuensi, onlyWhenTargetEmpty: true)) {
                $changed = true;
            }

            if (! self::hasAnyPreparationData($firstFrekuensi) && self::hasAnyPlanningData($firstFrekuensi)) {
                self::copyPlanningToPreparation($firstFrekuensi, preserveExistingTimeline: true);
                $changed = true;
            }

            // Jangan sisipkan task status=0 baru jika pelaksanaan/LPJ sudah disubmit,
            // agar hook LinimasaEventFrekuensi tidak mereset pelaksanaan_submitted_at.
            if ($firstFrekuensi->pelaksanaan_submitted_at === null && $firstFrekuensi->lpj_submitted_at === null) {
                if (self::copyLinimasaFromBlueprint($event, $firstFrekuensi, onlyMissing: true)) {
                    $changed = true;
                }

                if (self::seedPreparationTasks($firstFrekuensi, $firstFrekuensi->id_employee, overwriteExisting: false) > 0) {
                    $changed = true;
                }

                if (self::seedPelaksanaanTasks($firstFrekuensi, $firstFrekuensi->id_employee) > 0) {
                    $changed = true;
                }
            }
        });

        return $changed;
    }

    /**
     * Sinkronkan seluruh event yang proposalnya DIAPPROVE_FINANCE namun frekuensi pertamanya belum APPROVED.
     */
    public static function syncAllApprovedFirstFrequencies(): int
    {
        if (
            ! Schema::hasTable('approval_proposal')
            || ! Schema::hasTable('tanggal_pelaksanaan_kegiatan')
            || ! Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')
        ) {
            return 0;
        }

        $events = TanggalPelaksanaanKegiatan::withoutGlobalScopes()
            ->whereHas('approvalProposal', function ($q) {
                $q->withoutGlobalScopes()
                    ->where('status_approved', StatusApprovalProposal::DIAPPROVE_FINANCE->value);
            })
            ->whereHas('tanggalFrekuensiPelaksanaanProject', function ($q) {
                $q->withoutGlobalScopes()
                    ->whereRaw('tanggal_frekuensi_pelaksanaan_projects.id = (SELECT MIN(tf2.id) FROM tanggal_frekuensi_pelaksanaan_projects tf2 WHERE tf2.id_tanggal_pelaksanaan_kegiatan = tanggal_frekuensi_pelaksanaan_projects.id_tanggal_pelaksanaan_kegiatan)')
                    ->where(function ($sq) {
                        $sq->whereNull('status_perencanaan')
                            ->orWhere('status_perencanaan', '!=', StatusPerencanaan::APPROVED->value);
                    });
            })
            ->get();

        $syncedCount = 0;
        foreach ($events as $event) {
            if (self::syncApprovedFirstFrequency($event)) {
                $syncedCount++;
            }
        }

        return $syncedCount;
    }

    private static function copyEventRelationsToFrequency(
        TanggalPelaksanaanKegiatan $event,
        TanggalFrekuensiPelaksanaanProject $firstFrekuensi,
        bool $onlyWhenTargetEmpty = false
    ): bool {
        $relationsConfig = self::planningRelationsConfig();
        $foreignKeyMappings = [
            'id_daftar_materi' => 'daftarMateri',
        ];

        $idMapping = [];
        $copiedAny = false;

        if ($onlyWhenTargetEmpty && $firstFrekuensi->daftarMateri()->exists()) {
            $existingMaterialsByName = $firstFrekuensi->daftarMateri()
                ->get()
                ->keyBy('materi');

            foreach ($event->daftarMateri as $sourceMaterial) {
                if (isset($existingMaterialsByName[$sourceMaterial->materi])) {
                    $idMapping['daftarMateri'][$sourceMaterial->id] = $existingMaterialsByName[$sourceMaterial->materi]->id;
                }
            }
        }

        foreach ($relationsConfig as $relation => $config) {
            if ($event->{$relation}->isEmpty()) {
                continue;
            }

            if ($onlyWhenTargetEmpty && $firstFrekuensi->{$relation}()->exists()) {
                continue;
            }

            if (! $onlyWhenTargetEmpty) {
                $firstFrekuensi->{$relation}()->delete();
            }

            $isNested = isset($config['fields']) || isset($config['children']);

            if (! $isNested) {
                $fields = $config;
                foreach ($event->{$relation} as $item) {
                    $dataInsert = collect($item->toArray())->only($fields)->toArray();

                    foreach ($foreignKeyMappings as $fkCol => $sourceRel) {
                        if (array_key_exists($fkCol, $dataInsert) && $dataInsert[$fkCol] !== null) {
                            $oldId = $dataInsert[$fkCol];
                            $dataInsert[$fkCol] = $idMapping[$sourceRel][$oldId] ?? null;
                        }
                    }

                    $newChild = $firstFrekuensi->{$relation}()->create($dataInsert);
                    $idMapping[$relation][$item->id] = $newChild->id;
                    $copiedAny = true;
                }
            } else {
                $fields = $config['fields'] ?? [];
                $children = $config['children'] ?? [];

                foreach ($event->{$relation} as $item) {
                    $parentData = collect($item->toArray())->only($fields)->toArray();

                    foreach ($foreignKeyMappings as $fkCol => $sourceRel) {
                        if (array_key_exists($fkCol, $parentData) && $parentData[$fkCol] !== null) {
                            $oldId = $parentData[$fkCol];
                            $parentData[$fkCol] = $idMapping[$sourceRel][$oldId] ?? null;
                        }
                    }

                    $parent = $firstFrekuensi->{$relation}()->create($parentData);
                    $idMapping[$relation][$item->id] = $parent->id;
                    $copiedAny = true;

                    foreach ($children as $childRelation => $childFields) {
                        if (! $item->{$childRelation} || $item->{$childRelation}->isEmpty()) {
                            continue;
                        }

                        foreach ($item->{$childRelation} as $childItem) {
                            $childData = collect($childItem->toArray())->only($childFields)->toArray();

                            foreach ($foreignKeyMappings as $fkCol => $sourceRel) {
                                if (array_key_exists($fkCol, $childData) && $childData[$fkCol] !== null) {
                                    $oldId = $childData[$fkCol];
                                    $childData[$fkCol] = $idMapping[$sourceRel][$oldId] ?? null;
                                }
                            }

                            $newNestedChild = $parent->{$childRelation}()->create($childData);
                            $idMapping[$childRelation][$childItem->id] = $newNestedChild->id;
                        }
                    }
                }
            }
        }

        return $copiedAny;
    }

    private static function copyLinimasaFromBlueprint(
        TanggalPelaksanaanKegiatan $event,
        TanggalFrekuensiPelaksanaanProject $firstFrekuensi,
        bool $onlyMissing = false
    ): bool {
        if ($event->linimasaProgramKerja->isEmpty()) {
            return false;
        }

        if (! $onlyMissing) {
            $firstFrekuensi->linimasaProgramKerja()->delete();
        }

        $existingKegiatan = $onlyMissing
            ? $firstFrekuensi->linimasaProgramKerja()->pluck('kegiatan')->all()
            : [];

        $fields = [
            'id_aktivitas_kunci',
            'id_employee',
            'rencana_mulai',
            'rencana_selesai',
            'kegiatan',
            'output',
            'aktual_selesai',
            'url_file',
            'status',
            'input_phase',
            'slug',
        ];

        $copiedAny = false;

        foreach ($event->linimasaProgramKerja as $item) {
            if ($onlyMissing && in_array($item->kegiatan, $existingKegiatan, true)) {
                continue;
            }

            $dataInsert = collect($item->toArray())->only($fields)->toArray();
            $dataInsert['slug'] = self::normalizeSlugForFrequency(
                $item->kegiatan,
                $item->input_phase,
                $item->slug,
                $firstFrekuensi
            );

            $firstFrekuensi->linimasaProgramKerja()->create($dataInsert);
            $existingKegiatan[] = $item->kegiatan;
            $copiedAny = true;
        }

        return $copiedAny;
    }

    private static function hasAnyPlanningData(TanggalFrekuensiPelaksanaanProject $frekuensi): bool
    {
        return $frekuensi->panitiaEvent()->exists()
            || $frekuensi->daftarMateri()->exists()
            || $frekuensi->daftarSdmNonPanitia()->exists()
            || $frekuensi->kebutuhanEvent()->exists()
            || $frekuensi->rundownTanggal()->exists();
    }

    private static function hasAnyPreparationData(TanggalFrekuensiPelaksanaanProject $frekuensi): bool
    {
        return $frekuensi->panitiaEventPersiapan()->exists()
            || $frekuensi->daftarMateriPersiapan()->exists()
            || $frekuensi->daftarSdmPersiapan()->exists()
            || $frekuensi->kebutuhanEventPersiapan()->exists()
            || $frekuensi->rundownPersiapan()->exists();
    }

    public static function copyPesertaToDateFrekuensi(TanggalPelaksanaanKegiatan $event): void
    {
        // Ambil peserta, tapi buang attribute yang tidak boleh di-copy (id, foreign key parent, timestamps)
        $pesertas = $event->sasaranPeserta->map(function ($peserta) {
            return Arr::except($peserta->toArray(), ['id', 'id_tgl_event', 'created_at', 'updated_at']);
        })->toArray();

        // Jika tidak ada peserta, tidak perlu menjalankan transaksi
        if (empty($pesertas)) {
            return;
        }

        DB::transaction(function () use ($event, $pesertas) {
            $isPeriodic = in_array($event->frekuensi, [
                StatusFrekuensi::Bulanan,
                StatusFrekuensi::Bulan2,
                StatusFrekuensi::Kuartal,
            ]);

            if ($isPeriodic) {
                $fullFrekuensiDate = $event->tanggalFrekuensiPelaksanaanProject()->orderBy('id')->get();

                foreach ($fullFrekuensiDate as $index => $singleDate) {
                    $singleDate->update([
                        'id_employee' => $event->id_employee
                    ]);

                    if ($index === 0) {
                        // Logika untuk Frekuensi Pertama: Selalu Reset & Timpa (Sync)
                        $singleDate->sasaranPeserta()->delete();
                        $singleDate->sasaranPeserta()->createMany($pesertas);
                    } else {
                        // Logika untuk Frekuensi Berikutnya: Insert hanya jika kosong
                        if (!$singleDate->sasaranPeserta()->exists()) {
                            $singleDate->sasaranPeserta()->createMany($pesertas);
                        }
                    }
                }
            } else {
                $firstFrekuensi = $event->tanggalFrekuensiPelaksanaanProject()
                    ->orderBy('id')
                    ->first();

                $firstFrekuensi->update([
                    'id_employee' => $event->id_employee
                ]);

                if ($firstFrekuensi) {
                    $firstFrekuensi->sasaranPeserta()->delete();
                    $firstFrekuensi->sasaranPeserta()->createMany($pesertas);
                }
            }
        });
    }

    /**
     * Copy data from Planning to Preparation phase for a specific frequency record.
     */
    public static function copyPlanningToPreparation(TanggalFrekuensiPelaksanaanProject $record, bool $preserveExistingTimeline = false): void
    {
        $planningRelations = [
            'panitiaEvent' => [
                'target' => 'panitiaEventPersiapan',
                'fields' => ['id_peran_panitia', 'tugas'],
                'children' => [
                    'aktorPanitiaProgramKerja' => [
                        'target' => 'aktorPanitiaPersiapan',
                        'fields' => ['id_employee'],
                    ],
                ],
            ],
            'daftarMateri' => [
                'target' => 'daftarMateriPersiapan',
                'fields' => ['materi', 'deskripsi'],
            ],
            'daftarSdmNonPanitia' => [
                'target' => 'daftarSdmPersiapan',
                'fields' => ['peran', 'tugas'],
                'children' => [
                    'aktorSdmBukanPanitia' => [
                        'target' => 'aktorSdmPersiapan',
                        'fields' => ['nama'],
                    ],
                ],
            ],
            'kebutuhanEvent' => [
                'target' => 'kebutuhanEventPersiapan',
                'fields' => ['penyedia_kebutuhan', 'tanggal_mulai_dibutuhkan'],
                'children' => [
                    'rincianKebutuhanEvent' => [
                        'target' => 'rincianKebutuhanEventPersiapan',
                        'fields' => ['item_kebutuhan', 'jumlah', 'durasi'],
                    ],
                ],
            ],
            'rundownTanggal' => [
                'target' => 'rundownPersiapan',
                'fields' => ['tanggal', 'keterangan'],
                'children' => [
                    'rundownEvent' => [
                        'target' => 'rundownEventPersiapan',
                        'fields' => ['jam_mulai', 'jam_selesai', 'aktivitas', 'id_daftar_materi', 'PIC', 'lokasi']
                    ],
                ],
            ],
        ];

        DB::transaction(function () use ($record, $planningRelations, $preserveExistingTimeline) {
            $materialIds = [];
            foreach ($planningRelations as $sourceRel => $config) {
                $targetRel = $config['target'];

                // Hapus data lama di persiapan
                $record->{$targetRel}()->delete();

                foreach ($record->{$sourceRel} as $sourceItem) {
                    $data = collect($sourceItem->toArray())->only($config['fields'])->toArray();
                    $data['id_original'] = $sourceItem->id;

                    $targetItem = $record->{$targetRel}()->create($data);

                    if ($sourceRel === 'daftarMateri') {
                        $materialIds[$sourceItem->id] = $targetItem->id;
                    }

                    if (isset($config['children'])) {
                        foreach ($config['children'] as $childSourceRel => $childConfig) {
                            $childTargetRel = $childConfig['target'];
                            $childFields = $childConfig['fields'];

                            foreach ($sourceItem->{$childSourceRel} as $childSourceItem) {
                                $childData = collect($childSourceItem->toArray())->only($childFields)->toArray();
                                if ($preserveExistingTimeline && $sourceRel === 'rundownTanggal') {
                                    $materialId = $childData['id_daftar_materi'];
                                    unset($childData['id_daftar_materi']);
                                    if ($materialId !== null && ! isset($materialIds[$materialId])) {
                                        throw \Illuminate\Validation\ValidationException::withMessages(['rundown' => 'Materi rundown tidak ditemukan dalam perencanaan frekuensi ini.']);
                                    }
                                    $childData['id_daftar_materi_persiapan'] = $materialId === null ? null : $materialIds[$materialId];
                                }
                                $targetItem->{$childTargetRel}()->create($childData);
                            }
                        }
                    }
                }
            }

            // Recurring planning already has its own curated timeline. Do not reintroduce blueprint tasks.
            if ($preserveExistingTimeline) {
                return;
            }

            // Sync linimasa preparation
            $employeeId = $record->id_employee
                ?? $record->tanggalPelaksanaanKegiatan?->id_employee
                ?? auth()->user()?->employee?->id;

            self::seedPreparationTasks($record, $employeeId, overwriteExisting: true);

            // Sync task default fase Pelaksanaan (Implementation and Monitoring)
            self::seedPelaksanaanTasks($record, $employeeId);
        });
    }

    /**
     * Seed preparation tasks (default + blueprint Preparation tasks) onto a frequency record.
     */
    public static function seedPreparationTasks(
        TanggalFrekuensiPelaksanaanProject $record,
        ?int $employeeId = null,
        bool $overwriteExisting = true
    ): int {
        $tanggalId = $record->id;
        $employeeId = $employeeId
            ?? $record->id_employee
            ?? $record->tanggalPelaksanaanKegiatan?->id_employee
            ?? auth()->user()?->employee?->id;

        if ($employeeId) {
            app(\App\Services\CreateUserForEmployee::class)->execute($employeeId, picLinimasa: true);

            if (! $record->id_employee) {
                $record->updateQuietly(['id_employee' => $employeeId]);
            }
        }

        $tanggalMulai = $record->tanggal_mulai;
        $tanggalSelesai = $record->tanggal_selesai;

        $minTanggal = $tanggalMulai ? Carbon::parse($tanggalMulai)->subMonth() : null;
        $maxTanggal = $tanggalSelesai ? Carbon::parse($tanggalSelesai)->subWeek() : null;

        $tasks = [
            [
                'kegiatan' => 'Membuat rincian daftar peserta',
                'output' => 'Daftar peserta event',
                'slug' => "{$tanggalId}/persiapan?relation=peserta",
                'id_aktivitas_kunci' => null,
            ],
            [
                'kegiatan' => 'Validasi daftar panitia',
                'output' => 'Daftar panitia event',
                'slug' => "{$tanggalId}/persiapan?relation=panitia",
                'id_aktivitas_kunci' => null,
            ],
            [
                'kegiatan' => 'Validasi daftar materi event',
                'output' => 'Materi event',
                'slug' => "{$tanggalId}/persiapan?relation=materi",
                'id_aktivitas_kunci' => null,
            ],
            [
                'kegiatan' => 'Validasi daftar SDM non panitia',
                'output' => 'Daftar SDM non panitia event',
                'slug' => "{$tanggalId}/persiapan?relation=sdm",
                'id_aktivitas_kunci' => null,
            ],
            [
                'kegiatan' => 'Validasi daftar kebutuhan',
                'output' => 'Daftar kebutuhan event',
                'slug' => "{$tanggalId}/persiapan?relation=kebutuhan",
                'id_aktivitas_kunci' => null,
            ],
            [
                'kegiatan' => 'Validasi daftar rundown',
                'output' => 'Daftar rundown event',
                'slug' => "{$tanggalId}/persiapan?relation=rundown",
                'id_aktivitas_kunci' => null,
            ],
        ];

        $linimasaList = LinimasaProgramKerja::query()
            ->where('id_tanggal_pelaksanaan_kegiatan', $record->id_tanggal_pelaksanaan_kegiatan)
            ->where('input_phase', 'Preparation')
            ->get();

        foreach ($linimasaList as $linimasa) {
            $tasks[] = [
                'kegiatan' => $linimasa->kegiatan,
                'output' => $linimasa->output ?? null,
                'slug' => $linimasa->slug ?? null,
                'id_aktivitas_kunci' => $linimasa->id_aktivitas_kunci ?? null,
            ];
        }

        $existingKegiatan = $overwriteExisting
            ? []
            : LinimasaEventFrekuensi::where('id_tgl_frekuensi', $tanggalId)
                ->pluck('kegiatan')
                ->all();

        $createdCount = 0;

        foreach ($tasks as $task) {
            if (! $overwriteExisting && in_array($task['kegiatan'], $existingKegiatan, true)) {
                continue;
            }

            $payload = [
                'id_aktivitas_kunci' => $task['id_aktivitas_kunci'],
                'id_employee' => $employeeId,
                'rencana_mulai' => $minTanggal,
                'rencana_selesai' => $maxTanggal,
                'output' => $task['output'],
                'status' => 0,
                'input_phase' => 'Preparation',
                'slug' => $task['slug'],
            ];

            if ($overwriteExisting) {
                LinimasaEventFrekuensi::updateOrCreate(
                    [
                        'kegiatan' => $task['kegiatan'],
                        'id_tgl_frekuensi' => $tanggalId,
                    ],
                    $payload
                );
                $createdCount++;
            } else {
                LinimasaEventFrekuensi::create(array_merge(
                    [
                        'kegiatan' => $task['kegiatan'],
                        'id_tgl_frekuensi' => $tanggalId,
                    ],
                    $payload
                ));
                $existingKegiatan[] = $task['kegiatan'];
                $createdCount++;
            }
        }

        return $createdCount;
    }

    /**
     * Get default implementation tasks definition.
     */
    public static function getDefaultPelaksanaanTasks(int $tanggalId, ?TanggalFrekuensiPelaksanaanProject $record = null): array
    {
        $tasks = [
            [
                'kegiatan' => 'Update Output Kunci',
                'output' => 'Output kunci terupdate',
                'input_phase' => 'Implementation and Monitoring',
                'slug' => "{$tanggalId}/pelaksanaan?relation=output_kunci",
            ],
            [
                'kegiatan' => 'Update Hasil Tujuan Event',
                'output' => 'Hasil tujuan event terupdate',
                'input_phase' => 'Implementation and Monitoring',
                'slug' => "{$tanggalId}/pelaksanaan?relation=tujuan_event",
            ],
            [
                'kegiatan' => 'Update realisasi rundown',
                'output' => 'Realisasi rundown terupdate',
                'input_phase' => 'Implementation and Monitoring',
                'slug' => "{$tanggalId}/pelaksanaan?relation=realisasi_rundown",
            ],
        ];

        // 1. Kehadiran Peserta
        $hasPeserta = false;
        try {
            if (!$record) {
                $hasPeserta = true;
            } elseif (
                (Schema::hasTable('sasaran_peserta_event_frekuensis') && $record->sasaranPeserta()->exists())
                || (Schema::hasTable('rincian_peserta_event_frekuensis') && $record->rincianPeserta()->exists())
            ) {
                $hasPeserta = true;
            }
        } catch (\Throwable $e) {
            $hasPeserta = false;
        }

        if ($hasPeserta) {
            $tasks[] = [
                'kegiatan' => 'Update kehadiran peserta',
                'output' => 'Daftar kehadiran peserta terupdate',
                'input_phase' => 'Implementation and Monitoring',
                'slug' => "{$tanggalId}/pelaksanaan?relation=kehadiran_peserta",
            ];
        }

        // 2. Kehadiran Panitia
        $hasPanitia = false;
        try {
            if (!$record) {
                $hasPanitia = true;
            } elseif (
                (Schema::hasTable('panitia_event_frekuensi_persiapans') && $record->panitiaEventPersiapan()->exists())
                || (Schema::hasTable('panitia_event_frekuensis') && $record->panitiaEvent()->exists())
                || (Schema::hasTable('aktor_panitia_frekuensi_persiapans') && $record->aktorPanitia()->exists())
            ) {
                $hasPanitia = true;
            }
        } catch (\Throwable $e) {
            $hasPanitia = false;
        }

        if ($hasPanitia) {
            $tasks[] = [
                'kegiatan' => 'Update kehadiran panitia',
                'output' => 'Daftar kehadiran panitia terupdate',
                'input_phase' => 'Implementation and Monitoring',
                'slug' => "{$tanggalId}/pelaksanaan?relation=kehadiran_panitia",
            ];
        }

        // 3. Kehadiran SDM
        $hasSdm = false;
        try {
            if (!$record) {
                $hasSdm = true;
            } elseif (
                (Schema::hasTable('daftar_sdm_event_frekuensi_persiapans') && $record->daftarSdmPersiapan()->exists())
                || (Schema::hasTable('daftar_sdm_event_frekuensis') && $record->daftarSdmNonPanitia()->exists())
                || (Schema::hasTable('aktor_sdm_event_frekuensi_persiapans') && $record->aktorSdm()->exists())
            ) {
                $hasSdm = true;
            }
        } catch (\Throwable $e) {
            $hasSdm = false;
        }

        if ($hasSdm) {
            $tasks[] = [
                'kegiatan' => 'Update kehadiran sdm',
                'output' => 'Daftar kehadiran sdm terupdate',
                'input_phase' => 'Implementation and Monitoring',
                'slug' => "{$tanggalId}/pelaksanaan?relation=kehadiran_sdm",
            ];
        }

        return $tasks;
    }

    /**
     * Seed or update default tasks for implementation phase.
     */
    public static function seedPelaksanaanTasks(TanggalFrekuensiPelaksanaanProject $record, ?int $employeeId = null): int
    {
        $tanggalId = $record->id;
        $employeeId = $employeeId
            ?? $record->id_employee
            ?? $record->tanggalPelaksanaanKegiatan?->id_employee
            ?? auth()->user()?->employee?->id;

        $pelaksanaanTasks = self::getDefaultPelaksanaanTasks($tanggalId, $record);

        $existingTasks = LinimasaEventFrekuensi::where('id_tgl_frekuensi', $tanggalId)
            ->where('input_phase', 'Implementation and Monitoring')
            ->pluck('kegiatan')
            ->toArray();

        $tanggalMulai = $record->tanggal_mulai;
        $tanggalSelesai = $record->tanggal_selesai;

        $createdCount = 0;

        foreach ($pelaksanaanTasks as $task) {
            if (!in_array($task['kegiatan'], $existingTasks)) {
                $status = 0;
                $aktualSelesai = null;

                // Deteksi otomatis jika data faktual ternyata sudah terisi sebelumnya
                try {
                    if ($task['kegiatan'] === 'Update Output Kunci' && Schema::hasTable('output_kunci_frekuensi_kegiatans')) {
                        $outputs = $record->outputKunciFrekuensiKegiatan()->get();
                        if ($outputs->isNotEmpty() && $outputs->every(fn($item) => !empty($item->aktual))) {
                            $status = 1;
                            $aktualSelesai = now()->toDateString();
                        }
                    } elseif ($task['kegiatan'] === 'Update Hasil Tujuan Event' && Schema::hasTable('tujuan_event_frekuensis')) {
                        $tujuans = $record->tujuanEventFrekuensi()->get();
                        if ($tujuans->isNotEmpty() && $tujuans->every(fn($item) => !empty($item->attachment))) {
                            $status = 1;
                            $aktualSelesai = now()->toDateString();
                        }
                    } elseif ($task['kegiatan'] === 'Update kehadiran peserta') {
                        $hasRealisasiSasaran = Schema::hasTable('sasaran_peserta_event_frekuensis')
                            && $record->sasaranPeserta()->whereNotNull('realisasi_peserta')->exists();
                        if (!empty($record->bukti_kehadiran) || $hasRealisasiSasaran) {
                            $status = 1;
                            $aktualSelesai = now()->toDateString();
                        }
                    }
                } catch (\Throwable $e) {
                    // Fallback aman jika tabel stub belum dimigrasikan pada unit test tertentu
                }

                LinimasaEventFrekuensi::create([
                    'kegiatan' => $task['kegiatan'],
                    'id_tgl_frekuensi' => $tanggalId,
                    'id_aktivitas_kunci' => null,
                    'id_employee' => $record->id_employee ?? $employeeId,
                    'rencana_mulai' => $tanggalMulai,
                    'rencana_selesai' => $tanggalSelesai,
                    'output' => $task['output'],
                    'status' => $status,
                    'aktual_selesai' => $aktualSelesai,
                    'input_phase' => 'Implementation and Monitoring',
                    'slug' => $task['slug'],
                ]);

                $createdCount++;
            }
        }

        return $createdCount;
    }
}
