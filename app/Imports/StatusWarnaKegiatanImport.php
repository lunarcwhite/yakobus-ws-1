<?php

namespace App\Imports;

use App\Models\StatusWarnaKegiatan;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Cache\CacheStd;
use Database\Seeders\StatusWarnaKegiatanSeeder;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class StatusWarnaKegiatanImport implements ToCollection, WithHeadingRow
{
    /**
     * Normalisasi teks: bersihkan mojibake UTF-8 ganda, kutip cerdas, dan spasi berlebih.
     */
    protected function normalizeText(?string $str): string
    {
        if ($str === null || $str === '') {
            return '';
        }

        $replacements = [
            'â€™' => "'",
            'â€œ' => '"',
            'â€ ' => '"',
            'â€“' => '-',
            'â€”' => '-',
            '’' => "'",
            '‘' => "'",
            '“' => '"',
            '”' => '"',
            '–' => '-',
            '—' => '-',
            "\xc2\xa0" => ' ',
            '&nbsp;' => ' ',
        ];

        $cleaned = str_replace(array_keys($replacements), array_values($replacements), $str);

        return trim(preg_replace('/\s+/', ' ', $cleaned));
    }

    /**
     * Sederhanakan string hanya menyisakan karakter alfanumerik huruf kecil (a-z, 0-9).
     */
    protected function simplifyString(?string $str): string
    {
        $normalized = $this->normalizeText($str);

        return preg_replace('/[^a-z0-9]/', '', strtolower($normalized));
    }

    /**
     * Buat peta pencocokan warna status yang fleksibel dan toleran terhadap variasi nama warna.
     */
    protected function buildStatusMap(): array
    {
        // Pastikan seeder default dijalankan jika tabel status warna masih kosong
        if (StatusWarnaKegiatan::count() === 0 && class_exists(StatusWarnaKegiatanSeeder::class)) {
            (new StatusWarnaKegiatanSeeder())->run();
        }

        $statusModels = StatusWarnaKegiatan::all();
        $statusMap = [];

        foreach ($statusModels as $item) {
            $statusLower = strtolower(trim((string) $item->status));
            $statusMap[$statusLower] = $item->id;

            // Prefix sebelum ' - ' (contoh: 'MERAH - Blocking' -> 'merah', 'ABU-ABU - False Conflict' -> 'abu-abu')
            if (preg_match('/^([^\-]+?)\s*-\s*/i', $item->status, $matches)) {
                $prefix = strtolower(trim($matches[1]));
                $statusMap[$prefix] = $item->id;
            }

            // Pemetaan sinonim & variasi penulisan warna umum
            if (str_contains($statusLower, 'merah')) {
                $statusMap['merah'] = $item->id;
                $statusMap['red'] = $item->id;
            }
            if (str_contains($statusLower, 'biru')) {
                $statusMap['biru'] = $item->id;
                $statusMap['blue'] = $item->id;
            }
            if (str_contains($statusLower, 'kuning')) {
                $statusMap['kuning'] = $item->id;
                $statusMap['yellow'] = $item->id;
            }
            if (str_contains($statusLower, 'abu')) {
                $statusMap['abu-abu'] = $item->id;
                $statusMap['abu abu'] = $item->id;
                $statusMap['abu - abu'] = $item->id;
                $statusMap['abu_abu'] = $item->id;
                $statusMap['abu'] = $item->id;
                $statusMap['gray'] = $item->id;
                $statusMap['grey'] = $item->id;
            }
            if (str_contains($statusLower, 'hijau')) {
                $statusMap['hijau'] = $item->id;
                $statusMap['green'] = $item->id;
            }
        }

        return $statusMap;
    }

    /**
     * Cari ID status warna berdasarkan nama warna yang tertera di Excel.
     */
    protected function resolveStatusId(?string $warnaRaw, array &$statusMap): ?int
    {
        if (empty($warnaRaw)) {
            return null;
        }

        $namaWarna = strtolower(trim((string) $warnaRaw));

        // 1) Cek exact pada status map
        if (isset($statusMap[$namaWarna])) {
            return $statusMap[$namaWarna];
        }

        // 2) Cek normalisasi spasi / strip (misal 'abu abu' -> 'abu-abu')
        $altWarna = str_replace(['_', ' '], '-', $namaWarna);
        if (isset($statusMap[$altWarna])) {
            return $statusMap[$altWarna];
        }

        // 3) Cek substring
        foreach ($statusMap as $key => $id) {
            if (str_contains($namaWarna, $key) || str_contains($key, $namaWarna)) {
                return $id;
            }
        }

        // 4) Cek langsung ke database jika ada status baru yang ditambahkan
        $dbMatch = StatusWarnaKegiatan::where('status', 'like', "%{$namaWarna}%")->first();
        if ($dbMatch) {
            $statusMap[$namaWarna] = $dbMatch->id;
            return $dbMatch->id;
        }

        return null;
    }

    public function collection(Collection $collection)
    {
        $statusMap = $this->buildStatusMap();

        // Muat seluruh kegiatan ke memory untuk pencocokan cepat & toleran variasi typo/mojibake
        $allEvents = TanggalPelaksanaanKegiatan::withoutGlobalScopes()->get([
            'id',
            'nama_kegiatan',
            'nama_sub_kegiatan',
            'id_status_warna_kegiatan',
        ]);

        $indexedEvents = [];
        foreach ($allEvents as $event) {
            $indexedEvents[] = [
                'id' => $event->id,
                'nama_exact' => strtolower(trim((string) $event->nama_kegiatan)),
                'sub_exact' => strtolower(trim((string) $event->nama_sub_kegiatan)),
                'nama_clean' => strtolower($this->normalizeText($event->nama_kegiatan)),
                'sub_clean' => strtolower($this->normalizeText($event->nama_sub_kegiatan)),
                'nama_simple' => $this->simplifyString($event->nama_kegiatan),
                'sub_simple' => $this->simplifyString($event->nama_sub_kegiatan),
            ];
        }

        $updatesByStatus = []; // [$statusId => [$id1, $id2, ...]]
        $uniqueUpdatedEventIds = [];

        foreach ($collection as $row) {
            // Ambil kolom nama event dan warna dengan toleransi berbagai header
            $eventRaw = null;
            $warnaRaw = null;

            if (is_array($row) || $row instanceof \ArrayAccess) {
                foreach (['event', 'nama_kegiatan', 'nama_event', 'kegiatan', 'nama', 'judul_kegiatan', 'judul'] as $k) {
                    if (!empty($row[$k])) {
                        $eventRaw = $row[$k];
                        break;
                    }
                }
                foreach (['warna', 'status_warna', 'status', 'color', 'kode_warna'] as $k) {
                    if (!empty($row[$k])) {
                        $warnaRaw = $row[$k];
                        break;
                    }
                }

                // Fallback numeric index
                if (empty($eventRaw) && isset($row[0])) {
                    $eventRaw = $row[0];
                }
                if (empty($warnaRaw) && isset($row[1])) {
                    $warnaRaw = $row[1];
                }

                // Fallback jika array numerik / varian lain
                if (empty($eventRaw) || empty($warnaRaw)) {
                    $values = array_values(is_array($row) ? $row : $row->toArray());
                    if (empty($eventRaw) && isset($values[0])) {
                        $eventRaw = $values[0];
                    }
                    if (empty($warnaRaw) && isset($values[1])) {
                        $warnaRaw = $values[1];
                    }
                }
            }

            $rowValues = $row instanceof Collection ? $row->all() : $row;
            $hasEventId = is_array($rowValues) && array_key_exists('id_event', $rowValues);
            $eventId = $hasEventId ? $rowValues['id_event'] : null;
            if ((empty($eventRaw) && !$hasEventId) || empty($warnaRaw)) {
                continue;
            }

            // Abaikan jika baris data merupakan header yang terbaca ulang
            if (strtolower(trim((string) $eventRaw)) === 'event' && in_array(strtolower(trim($warnaRaw)), ['warna', 'status', 'status_warna'])) {
                continue;
            }

            $statusId = $this->resolveStatusId($warnaRaw, $statusMap);
            if (!$statusId) {
                if ($hasEventId) {
                    throw ValidationException::withMessages(['file' => "Status warna untuk id_event {$eventId} tidak dikenali."]);
                }
                continue;
            }

            // Exported workbooks identify one exact record, even when event names are duplicated.
            // An invalid supplied ID must never fall through to the legacy name matching path.
            if ($hasEventId) {
                $target = $allEvents->firstWhere('id', $eventId);
                if (!ctype_digit((string) $eventId) || !$target) {
                    throw ValidationException::withMessages(['file' => "id_event {$eventId} tidak ditemukan atau tidak valid."]);
                }
                $updatesByStatus[$statusId][] = $target->id;
                $uniqueUpdatedEventIds[$target->id] = true;
                continue;
            }

            $rawName = trim((string) $eventRaw);
            $exactSearch = strtolower($rawName);
            $cleanSearch = strtolower($this->normalizeText($rawName));
            $simpleSearch = $this->simplifyString($rawName);

            $matchedIds = [];

            // Tier 1: Exact match (case-insensitive & trimmed)
            foreach ($indexedEvents as $entry) {
                if ($entry['nama_exact'] === $exactSearch || $entry['sub_exact'] === $exactSearch) {
                    $matchedIds[] = $entry['id'];
                }
            }

            // Tier 2: Cleaned match (toleran mojibake UTF-8 ganda & kutip cerdas)
            if (empty($matchedIds)) {
                foreach ($indexedEvents as $entry) {
                    if ($entry['nama_clean'] === $cleanSearch || $entry['sub_clean'] === $cleanSearch) {
                        $matchedIds[] = $entry['id'];
                    }
                }
            }

            // Tier 3: Simplified match (hanya alfanumerik huruf kecil)
            if (empty($matchedIds)) {
                foreach ($indexedEvents as $entry) {
                    if ($entry['nama_simple'] === $simpleSearch || $entry['sub_simple'] === $simpleSearch) {
                        $matchedIds[] = $entry['id'];
                    }
                }
            }

            // Tier 4: Fuzzy similarity (>= 90%) untuk nama string panjang (mendeteksi typo kecil seperti 'Pembanguan')
            if (empty($matchedIds) && strlen($simpleSearch) >= 10) {
                $bestScore = 0;
                $bestId = null;

                foreach ($indexedEvents as $entry) {
                    foreach ([$entry['nama_simple'], $entry['sub_simple']] as $candidateSimple) {
                        if (empty($candidateSimple)) {
                            continue;
                        }

                        similar_text($simpleSearch, $candidateSimple, $percent);
                        if ($percent >= 90 && $percent > $bestScore) {
                            $bestScore = $percent;
                            $bestId = $entry['id'];
                        }
                    }
                }

                if ($bestId) {
                    $matchedIds[] = $bestId;
                }
            }

            // Kelompokkan update per statusId
            if (!empty($matchedIds)) {
                foreach ($matchedIds as $mId) {
                    $updatesByStatus[$statusId][] = $mId;
                    $uniqueUpdatedEventIds[$mId] = true;
                }
            }
        }

        DB::beginTransaction();

        try {
            foreach ($updatesByStatus as $statusId => $ids) {
                $uniqueTargetIds = array_unique($ids);
                TanggalPelaksanaanKegiatan::withoutGlobalScopes()
                    ->whereIn('id', $uniqueTargetIds)
                    ->update([
                        'id_status_warna_kegiatan' => $statusId,
                    ]);
            }

            DB::commit();

            CacheStd::incrementProjectsCacheVersion();

            $matchedCount = count($uniqueUpdatedEventIds);

            if ($matchedCount > 0) {
                Notification::make()
                    ->title('Import Status Warna Berhasil')
                    ->body("Berhasil memperbarui status warna untuk {$matchedCount} kegiatan.")
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title('Import Selesai')
                    ->body('Tidak ada event di database yang cocok dengan nama kegiatan pada file Excel.')
                    ->warning()
                    ->send();
            }
        } catch (\Throwable $e) {
            DB::rollBack();

            Notification::make()
                ->title('Import Gagal')
                ->body('Terjadi kesalahan saat memproses data Excel: ' . $e->getMessage())
                ->danger()
                ->send();

            throw $e;
        }
    }
}

