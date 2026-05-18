<?php

namespace App\Utils\ScheduleConflict;

use App\Enums\StatusFrekuensi;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use Carbon\Carbon;
use Illuminate\Support\HtmlString;

/**
 * Cek konflik jadwal event berdasarkan tanggal frekuensi aktual (bukan occurrence rules).
 *
 * Strategi per frekuensi:
 * - Sekali/Harian/Mingguan  → query langsung tanggal_frekuensi_pelaksanaan_projects di DB
 * - BiWeekly                → generate dates via RecurrenceExpander (pakai biWeeklyDates model)
 * - Bulanan/Bulan2/Kuartal  → generate dates via RecurrenceExpander dari form state (new dates)
 */
class EventFrekuensiConflictChecker
{
    public function __construct(
        protected RecurrenceExpander $expander = new RecurrenceExpander(),
    ) {}

    /**
     * Cek konflik jadwal untuk event yang sudah tersimpan di DB.
     * Return null jika aman, atau HTML string daftar konflik jika ada.
     */
    public function check(TanggalPelaksanaanKegiatan $event): ?string
    {
        $event->loadMissing(['sasaranPeserta', 'biWeeklyDates']);
        $myJenjangIds = $this->getJenjangIds($event);

        // Buat slot dari event ini berdasarkan frekuensinya
        $mySlots = $this->buildSlotsForEvent($event);
        if (empty($mySlots)) {
            return null;
        }

        [$minDt, $maxDt] = $this->minMax($mySlots);

        // Cari frekuensi event lain yang tanggalnya overlap dalam rentang yang sama
        $conflictingFrekuensiRows = TanggalFrekuensiPelaksanaanProject::query()
            ->where('id_tanggal_pelaksanaan_kegiatan', '!=', $event->id)
            ->where(function ($q) use ($minDt, $maxDt) {
                $q->whereBetween('tanggal_mulai', [$minDt->toDateString(), $maxDt->toDateString()])
                    ->orWhereBetween('tanggal_selesai', [$minDt->toDateString(), $maxDt->toDateString()])
                    ->orWhere(function ($q2) use ($minDt, $maxDt) {
                        $q2->where('tanggal_mulai', '<=', $minDt->toDateString())
                            ->where('tanggal_selesai', '>=', $maxDt->toDateString());
                    });
            })
            ->with(['tanggalPelaksanaanKegiatan.sasaranPeserta', 'tanggalPelaksanaanKegiatan.programKerja'])
            ->get();

        $conflicts = [];

        foreach ($conflictingFrekuensiRows as $frekRow) {
            $otherEvent = $frekRow->tanggalPelaksanaanKegiatan;
            if (!$otherEvent) {
                continue;
            }

            // Cek irisan jenjang peserta
            if (!empty($myJenjangIds)) {
                $otherJenjangIds = $this->getJenjangIds($otherEvent);
                $intersect = array_intersect($myJenjangIds, $otherJenjangIds);
                if (empty($intersect)) {
                    continue;
                }
            }

            // Buat slot dari baris frekuensi event lain
            $otherSlot = $this->buildSlotFromFrekRow($frekRow);

            // Cek overlap dengan slot-slot event kita
            foreach ($mySlots as $mySlot) {
                if (OverlapEngine::overlaps($mySlot, $otherSlot, 0)) {
                    $key = $frekRow->id_tanggal_pelaksanaan_kegiatan . '_' . $frekRow->id;
                    if (!isset($conflicts[$key])) {
                        $conflicts[$key] = [
                            'event_name' => $otherEvent->nama_kegiatan ?? 'Event',
                            'project_name' => $otherEvent->programKerja?->nama_program_kerja ?? 'Project',
                            'tanggal' => Carbon::parse($frekRow->tanggal_mulai)->translatedFormat('d F Y')
                                . ($frekRow->tanggal_selesai !== $frekRow->tanggal_mulai
                                    ? ' s/d ' . Carbon::parse($frekRow->tanggal_selesai)->translatedFormat('d F Y')
                                    : ''),
                            'clash_count' => 1,
                        ];
                    } else {
                        $conflicts[$key]['clash_count']++;
                    }
                    break; // Cukup satu match per frekRow
                }
            }
        }

        if (empty($conflicts)) {
            return null;
        }

        return $this->buildHtmlMessage($conflicts);
    }

    /**
     * Sama seperti check(), tapi me-return array konflik terstruktur (untuk Tab infolist).
     * Return [] jika aman, atau array of konflik lengkap per event jika ada.
     */
    public function checkDetailed(TanggalPelaksanaanKegiatan $event): array
    {
        $event->loadMissing(['sasaranPeserta', 'biWeeklyDates']);
        $myJenjangIds = $this->getJenjangIds($event);

        $mySlots = $this->buildSlotsForEvent($event);
        if (empty($mySlots)) {
            return [];
        }

        [$minDt, $maxDt] = $this->minMax($mySlots);

        $conflictingFrekuensiRows = TanggalFrekuensiPelaksanaanProject::query()
            ->where('id_tanggal_pelaksanaan_kegiatan', '!=', $event->id)
            ->where(function ($q) use ($minDt, $maxDt) {
                $q->whereBetween('tanggal_mulai', [$minDt->toDateString(), $maxDt->toDateString()])
                    ->orWhereBetween('tanggal_selesai', [$minDt->toDateString(), $maxDt->toDateString()])
                    ->orWhere(function ($q2) use ($minDt, $maxDt) {
                        $q2->where('tanggal_mulai', '<=', $minDt->toDateString())
                            ->where('tanggal_selesai', '>=', $maxDt->toDateString());
                    });
            })
            ->with([
                'tanggalPelaksanaanKegiatan.sasaranPeserta',
                'tanggalPelaksanaanKegiatan.programKerja.organization',
                'tanggalPelaksanaanKegiatan.employee',
            ])
            ->get();

        $conflicts = [];

        foreach ($conflictingFrekuensiRows as $frekRow) {
            $otherEvent = $frekRow->tanggalPelaksanaanKegiatan;
            if (!$otherEvent) {
                continue;
            }

            if (!empty($myJenjangIds)) {
                $otherJenjangIds = $this->getJenjangIds($otherEvent);
                $intersect = array_intersect($myJenjangIds, $otherJenjangIds);
                if (empty($intersect)) {
                    continue;
                }
            }

            $otherSlot = $this->buildSlotFromFrekRow($frekRow);

            foreach ($mySlots as $mySlot) {
                if (OverlapEngine::overlaps($mySlot, $otherSlot, 0)) {
                    $key = $frekRow->id_tanggal_pelaksanaan_kegiatan . '_' . $frekRow->id;
                    if (!isset($conflicts[$key])) {
                        $tanggalMulai   = Carbon::parse($frekRow->tanggal_mulai);
                        $tanggalSelesai = Carbon::parse($frekRow->tanggal_selesai);
                        $conflicts[$key] = [
                            'event_name'      => $otherEvent->nama_kegiatan ?? 'Event',
                            'project_name'    => $otherEvent->programKerja?->nama_program_kerja ?? '-',
                            'unit'            => $otherEvent->programKerja?->organization?->nama_organization ?? '-',
                            'pic'             => $otherEvent->employee?->nama ?? '-',
                            'tanggal_mulai'   => $tanggalMulai->translatedFormat('d F Y'),
                            'tanggal_selesai' => $tanggalSelesai->translatedFormat('d F Y'),
                            'tanggal'         => $tanggalMulai->translatedFormat('d F Y')
                                . ($frekRow->tanggal_selesai !== $frekRow->tanggal_mulai
                                    ? ' s/d ' . $tanggalSelesai->translatedFormat('d F Y')
                                    : ''),
                            'jam_mulai'       => $frekRow->jam_mulai ?? '-',
                            'jam_selesai'     => $frekRow->jam_selesai ?? '-',
                            'clash_count'     => 1,
                        ];
                    } else {
                        $conflicts[$key]['clash_count']++;
                    }
                    break;
                }
            }
        }

        return array_values($conflicts);
    }

    /**
     * Cek konflik dari data form (sebelum simpan ke DB).
     * Berguna saat user edit event dan tanggal belum tersimpan.
     * 
     * @param array $formState Data dari $form->getState() atau $form->getRawState()
     * @param TanggalPelaksanaanKegiatan $existingRecord Record asli untuk mendapatkan id & biWeeklyDates
     */
    public function checkFromFormState(array $formState, TanggalPelaksanaanKegiatan $existingRecord): ?string
    {
        $existingRecord->loadMissing(['sasaranPeserta', 'biWeeklyDates']);
        $myJenjangIds = $this->getJenjangIds($existingRecord);

        $freq = $formState['frekuensi'] ?? $existingRecord->frekuensi?->value ?? 0;
        if ($freq instanceof StatusFrekuensi) {
            $freq = $freq->value;
        }
        $freqEnum = StatusFrekuensi::tryFrom((int) $freq);

        // Untuk Bulanan/Bulan2/Kuartal: generate dari form state baru
        // Untuk BiWeekly: generate dari RecurrenceExpander pakai form state + biWeeklyDates existing
        // Untuk Sekali/Harian/Mingguan: gunakan frekuensi yang sudah ada di DB (event tidak berulang complex)
        $mySlots = $this->buildSlotsFromFormState($formState, $existingRecord, $freqEnum);
        if (empty($mySlots)) {
            return null;
        }

        [$minDt, $maxDt] = $this->minMax($mySlots);

        $conflictingFrekuensiRows = TanggalFrekuensiPelaksanaanProject::query()
            ->where('id_tanggal_pelaksanaan_kegiatan', '!=', $existingRecord->id)
            ->where(function ($q) use ($minDt, $maxDt) {
                $q->whereBetween('tanggal_mulai', [$minDt->toDateString(), $maxDt->toDateString()])
                    ->orWhereBetween('tanggal_selesai', [$minDt->toDateString(), $maxDt->toDateString()])
                    ->orWhere(function ($q2) use ($minDt, $maxDt) {
                        $q2->where('tanggal_mulai', '<=', $minDt->toDateString())
                            ->where('tanggal_selesai', '>=', $maxDt->toDateString());
                    });
            })
            ->with(['tanggalPelaksanaanKegiatan.sasaranPeserta', 'tanggalPelaksanaanKegiatan.programKerja'])
            ->get();

        $conflicts = [];

        foreach ($conflictingFrekuensiRows as $frekRow) {
            $otherEvent = $frekRow->tanggalPelaksanaanKegiatan;
            if (!$otherEvent) {
                continue;
            }

            if (!empty($myJenjangIds)) {
                $otherJenjangIds = $this->getJenjangIds($otherEvent);
                $intersect = array_intersect($myJenjangIds, $otherJenjangIds);
                if (empty($intersect)) {
                    continue;
                }
            }

            $otherSlot = $this->buildSlotFromFrekRow($frekRow);

            foreach ($mySlots as $mySlot) {
                if (OverlapEngine::overlaps($mySlot, $otherSlot, 0)) {
                    $key = $frekRow->id_tanggal_pelaksanaan_kegiatan . '_' . $frekRow->id;
                    if (!isset($conflicts[$key])) {
                        $conflicts[$key] = [
                            'event_name' => $otherEvent->nama_kegiatan ?? 'Event',
                            'project_name' => $otherEvent->programKerja?->nama_program_kerja ?? 'Project',
                            'tanggal' => Carbon::parse($frekRow->tanggal_mulai)->translatedFormat('d F Y')
                                . ($frekRow->tanggal_selesai !== $frekRow->tanggal_mulai
                                    ? ' s/d ' . Carbon::parse($frekRow->tanggal_selesai)->translatedFormat('d F Y')
                                    : ''),
                            'clash_count' => 1,
                        ];
                    } else {
                        $conflicts[$key]['clash_count']++;
                    }
                    break;
                }
            }
        }

        if (empty($conflicts)) {
            return null;
        }

        return $this->buildHtmlMessage($conflicts);
    }

    /**
     * Buat slot dari event berdasarkan frekuensinya.
     * - Sekali/Harian/Mingguan: query DB frekuensi
     * - BiWeekly: RecurrenceExpander dengan biWeeklyDates
     * - Bulanan/Bulan2/Kuartal: RecurrenceExpander dari tanggal event
     */
    private function buildSlotsForEvent(TanggalPelaksanaanKegiatan $event): array
    {
        // Untuk setiap frekuensi langsung query ke tanggal_frekuensi_pelaksanaan_projects di DB
        return $this->buildSlotsFromFrekuensiDB($event);
    }

    /**
     * Build slots untuk pengecekan saat edit form.
     */
    private function buildSlotsFromFormState(array $formState, TanggalPelaksanaanKegiatan $existingRecord, ?StatusFrekuensi $freqEnum): array
    {
        if (in_array($freqEnum, [StatusFrekuensi::Bulanan, StatusFrekuensi::Bulan2, StatusFrekuensi::Kuartal])) {
            // Ambil dari repeater tanggalFrekuensiPelaksanaanProject di formState
            $repeaterItems = $formState['tanggalFrekuensiPelaksanaanProject'] ?? [];
            $slots = [];
            foreach ($repeaterItems as $row) {
                $tglMulaiVal = $row['tanggal_mulai'] ?? null;
                $tglSelesaiVal = $row['tanggal_selesai'] ?? null;
                if (!$tglMulaiVal || !$tglSelesaiVal) {
                    continue;
                }

                $tglMulai = Carbon::parse($tglMulaiVal)->toDateString();
                $tglSelesai = Carbon::parse($tglSelesaiVal)->toDateString();

                $jamMulai = Carbon::parse($row['jam_mulai'] ?? '00:00:00')->toTimeString();
                $jamSelesai = Carbon::parse($row['jam_selesai'] ?? '23:59:59')->toTimeString();

                $startAt = Carbon::parse($tglMulai . ' ' . $jamMulai);
                $endAt   = Carbon::parse($tglSelesai . ' ' . $jamSelesai);

                if ($endAt->lte($startAt)) {
                    $endAt->addDay();
                }

                $slots[] = new Slot(
                    startAt: $startAt,
                    endAt: $endAt,
                    sourceType: 'event',
                    sourceId: $existingRecord->id,
                );
            }
            return $slots;
        }

        if ($freqEnum === StatusFrekuensi::BiWeekly) {
            // BiWeekly: gunakan RecurrenceExpander dengan biWeeklyDates dari existing record
            // Tapi update tanggal dari form state
            $tempEvent = $existingRecord->replicate();
            $tempEvent->tanggal_mulai_kegiatan = $formState['tanggal_mulai_kegiatan'] ?? $existingRecord->tanggal_mulai_kegiatan;
            $tempEvent->tanggal_selesai_kegiatan = $formState['tanggal_selesai_kegiatan'] ?? $existingRecord->tanggal_selesai_kegiatan;
            $tempEvent->jam_mulai = $formState['jam_mulai'] ?? $existingRecord->jam_mulai;
            $tempEvent->jam_selesai = $formState['jam_selesai'] ?? $existingRecord->jam_selesai;
            $tempEvent->frekuensi = $freqEnum;
            $tempEvent->pelaksanaan_termasuk_hari_weekend = $formState['pelaksanaan_termasuk_hari_weekend'] ?? $existingRecord->pelaksanaan_termasuk_hari_weekend;
            $tempEvent->id = $existingRecord->id; // Agar biWeeklyDates bisa di-resolve
            return $this->expander->expandEventSlots($tempEvent);
        }
        // Sekali/Harian/Mingguan/DuaMingguan: generate dari form state
        if (in_array($freqEnum, [StatusFrekuensi::Sekali, StatusFrekuensi::Harian, StatusFrekuensi::Mingguan, StatusFrekuensi::DuaMingguan])) {
            $payload = [
                'tanggal_mulai_kegiatan' => $formState['tanggal_mulai_kegiatan'] ?? $existingRecord->tanggal_mulai_kegiatan,
                'tanggal_selesai_kegiatan' => $formState['tanggal_selesai_kegiatan'] ?? $existingRecord->tanggal_selesai_kegiatan,
                'jam_mulai' => $formState['jam_mulai'] ?? $existingRecord->jam_mulai ?? '00:00:00',
                'jam_selesai' => $formState['jam_selesai'] ?? $existingRecord->jam_selesai ?? '23:59:59',
                'frekuensi' => $freqEnum?->value ?? 0,
                'pelaksanaan_termasuk_hari_weekend' => $formState['pelaksanaan_termasuk_hari_weekend'] ?? $existingRecord->pelaksanaan_termasuk_hari_weekend ?? false,
            ];
            return $this->expander->expandEventSlotsFromPayload($payload);
        }

        return $this->buildSlotsFromFrekuensiDB($existingRecord);
    }

    /**
     * Query frekuensi di DB dan buat Slot per baris.
     */
    private function buildSlotsFromFrekuensiDB(TanggalPelaksanaanKegiatan $event): array
    {
        $frekRows = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $event->id)->get();
        $slots = [];
        foreach ($frekRows as $row) {
            $slots[] = $this->buildSlotFromFrekRow($row);
        }
        return $slots;
    }

    /**
     * Buat satu Slot dari baris TanggalFrekuensiPelaksanaanProject.
     */
    private function buildSlotFromFrekRow(TanggalFrekuensiPelaksanaanProject $row): Slot
    {
        $startAt = Carbon::parse($row->tanggal_mulai . ' ' . ($row->jam_mulai ?? '00:00:00'));
        $endAt   = Carbon::parse($row->tanggal_selesai . ' ' . ($row->jam_selesai ?? '23:59:59'));

        if ($endAt->lte($startAt)) {
            $endAt->addDay();
        }

        return new Slot(
            startAt: $startAt,
            endAt: $endAt,
            sourceType: 'event',
            sourceId: $row->id_tanggal_pelaksanaan_kegiatan,
        );
    }

    /**
     * Ambil jenjang IDs dari sasaranPeserta event.
     */
    private function getJenjangIds(TanggalPelaksanaanKegiatan $event): array
    {
        return $event->sasaranPeserta
            ->pluck('id_jenjang')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Cari min/max Carbon dari array Slot.
     */
    private function minMax(array $slots): array
    {
        $min = null;
        $max = null;
        foreach ($slots as $s) {
            $min = $min ? ($s->startAt->lt($min) ? $s->startAt->copy() : $min) : $s->startAt->copy();
            $max = $max ? ($s->endAt->gt($max) ? $s->endAt->copy() : $max) : $s->endAt->copy();
        }
        return [$min ?? now(), $max ?? now()];
    }

    /**
     * Format HTML message dari daftar konflik.
     */
    private function buildHtmlMessage(array $conflicts): string
    {
        $lines = ['<div class="space-y-2">'];
        $lines[] = '<p class="font-semibold text-warning-600">⚠ Terdeteksi konflik jadwal dengan event berikut:</p>';
        $lines[] = '<ul class="list-disc list-inside text-sm space-y-1">';

        foreach ($conflicts as $c) {
            $extraInfo = $c['clash_count'] > 1 ? " <span class='text-gray-400'>({$c['clash_count']}x bentrok)</span>" : '';
            $lines[] = "<li><strong>{$c['event_name']}</strong> ({$c['project_name']}) — {$c['tanggal']}{$extraInfo}</li>";
        }

        $lines[] = '</ul></div>';

        return implode('', $lines);
    }
}
