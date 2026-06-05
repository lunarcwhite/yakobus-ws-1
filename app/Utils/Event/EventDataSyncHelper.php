<?php

namespace App\Utils\Event;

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

class EventDataSyncHelper
{
    /**
     * Copy data from TanggalPelaksanaanKegiatan to its first TanggalFrekuensiPelaksanaanProject.
     */
    public static function copyDataToFirstFrekuensi(TanggalPelaksanaanKegiatan $event): void
    {
        $firstFrekuensi = $event->tanggalFrekuensiPelaksanaanProject()->orderBy('id')->first();
        if (!$firstFrekuensi) {
            return;
        }

        $relationsConfig = [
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
            'linimasaProgramKerja' => [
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
            ],
        ];

        $foreignKeyMappings = [
            'id_daftar_materi' => 'daftarMateri'
        ];

        DB::transaction(function () use ($event, $firstFrekuensi, $relationsConfig, $foreignKeyMappings) {
            $firstFrekuensi->update([
                'id_employee' => $event->id_employee ?? null,
                'lokasi_kegiatan' => $event->lokasi_kegiatan ?? null,
                'nama_sub_kegiatan' => $event->nama_sub_kegiatan ?? null,
                'status_perencanaan' => StatusPerencanaan::APPROVED
            ]);
            $idMapping = [];

            foreach ($relationsConfig as $relation => $config) {
                if ($event->{$relation}->isEmpty()) {
                    continue;
                }

                // Hapus data lama di frekuensi pertama jika ada
                $firstFrekuensi->{$relation}()->delete();

                $isNested = isset($config['fields']) || isset($config['children']);

                if (!$isNested) {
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

                        foreach ($children as $childRelation => $childFields) {
                            if (!$item->{$childRelation} || $item->{$childRelation}->isEmpty()) {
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

            self::copyPlanningToPreparation($firstFrekuensi);
        });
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
    public static function copyPlanningToPreparation(TanggalFrekuensiPelaksanaanProject $record): void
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

        DB::transaction(function () use ($record, $planningRelations) {
            foreach ($planningRelations as $sourceRel => $config) {
                $targetRel = $config['target'];

                // Hapus data lama di persiapan
                $record->{$targetRel}()->delete();

                foreach ($record->{$sourceRel} as $sourceItem) {
                    $data = collect($sourceItem->toArray())->only($config['fields'])->toArray();
                    $data['id_original'] = $sourceItem->id;

                    $targetItem = $record->{$targetRel}()->create($data);

                    if (isset($config['children'])) {
                        foreach ($config['children'] as $childSourceRel => $childConfig) {
                            $childTargetRel = $childConfig['target'];
                            $childFields = $childConfig['fields'];

                            foreach ($sourceItem->{$childSourceRel} as $childSourceItem) {
                                $childData = collect($childSourceItem->toArray())->only($childFields)->toArray();
                                $targetItem->{$childTargetRel}()->create($childData);
                            }
                        }
                    }
                }
            }

            // Sync linimasa preparation
            $tanggalId = $record->id;
            $employeeId = $record->id_employee;

            if ($employeeId) {
                app(\App\Services\CreateUserForEmployee::class)->execute($employeeId, picLinimasa: true);

                $tanggalMulai = $record->tanggal_mulai;
                $tanggalSelesai = $record->tanggal_selesai;

                $minTanggal = Carbon::parse($tanggalMulai)->subMonth();
                $maxTanggal = Carbon::parse($tanggalSelesai)->subWeek();

                $additionalTasks = [
                    [
                        'kegiatan' => 'Membuat rincian daftar peserta',
                        'output' => 'Daftar peserta event',
                        'input_phase' => 'Preparation',
                        'slug' => "{$tanggalId}/persiapan?relation=peserta"
                    ],
                    [
                        'kegiatan' => 'Validasi daftar panitia',
                        'output' => 'Daftar panitia event',
                        'input_phase' => 'Preparation',
                        'slug' => "{$tanggalId}/persiapan?relation=panitia"
                    ],
                    [
                        'kegiatan' => 'Validasi daftar materi event',
                        'output' => 'Materi event',
                        'input_phase' => 'Preparation',
                        'slug' => "{$tanggalId}/persiapan?relation=materi"
                    ],
                    [
                        'kegiatan' => 'Validasi daftar SDM non panitia',
                        'output' => 'Daftar SDM non panitia event',
                        'input_phase' => 'Preparation',
                        'slug' => "{$tanggalId}/persiapan?relation=sdm"
                    ],
                    [
                        'kegiatan' => 'Validasi daftar kebutuhan',
                        'output' => 'Daftar kebutuhan event',
                        'input_phase' => 'Preparation',
                        'slug' => "{$tanggalId}/persiapan?relation=kebutuhan"
                    ],
                    [
                        'kegiatan' => 'Validasi daftar rundown',
                        'output' => 'Daftar rundown event',
                        'input_phase' => 'Preparation',
                        'slug' => "{$tanggalId}/persiapan?relation=rundown"
                    ],
                ];

                foreach ($additionalTasks as $task) {
                    LinimasaEventFrekuensi::updateOrCreate(
                        [
                            'kegiatan' => $task['kegiatan'],
                            'id_tgl_frekuensi' => $tanggalId,
                        ],
                        [
                            'id_aktivitas_kunci' => null,
                            'id_employee' => $employeeId,
                            'rencana_mulai' => $minTanggal,
                            'rencana_selesai' => $maxTanggal,
                            'output' => $task['output'],
                            'status' => 0,
                            'input_phase' => $task['input_phase'],
                            'slug' => $task['slug']
                        ]
                    );
                }

                // Sync data dari Aktivitas Kunci (Bawaan Asli)
                $linimasaList = LinimasaProgramKerja::query()
                    ->where('id_tanggal_pelaksanaan_kegiatan', $record->id_tanggal_pelaksanaan_kegiatan)
                    ->where('input_phase', 'Preparation')
                    ->get()
                    ->toArray();

                foreach ($linimasaList as $linimasa) {
                    LinimasaEventFrekuensi::updateOrCreate(
                        [
                            'kegiatan' => $linimasa['kegiatan'],
                            'id_tgl_frekuensi' => $tanggalId,
                        ],
                        [
                            'id_aktivitas_kunci' => $linimasa['id_aktivitas_kunci'] ?? null,
                            'id_employee' => $employeeId,
                            'rencana_mulai' => $minTanggal,
                            'rencana_selesai' => $maxTanggal,
                            'output' => $linimasa['output'] ?? null,
                            'status' => 0,
                            'input_phase' => 'Preparation',
                            'slug' => $linimasa['slug'] ?? null
                        ]
                    );
                }
            }
        });
    }
}
