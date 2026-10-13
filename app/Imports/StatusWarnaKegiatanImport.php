<?php

namespace App\Imports;

use App\Models\StatusWarnaKegiatan;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Cache\CacheStd;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class StatusWarnaKegiatanImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection)
    {
        // 1. Ambil semua StatusWarnaKegiatan dan buat peta pencocokan fleksibel
        $statusModels = StatusWarnaKegiatan::all();
        $statusMap = [];

        foreach ($statusModels as $item) {
            $keyFull = strtolower(trim($item->status));
            $statusMap[$keyFull] = $item->id;

            // Jika status berformat "MERAH - Blocking", petakan juga nama warnanya saja ("merah")
            if (str_contains($item->status, '-')) {
                $prefix = strtolower(trim(explode('-', $item->status)[0]));
                if (!isset($statusMap[$prefix])) {
                    $statusMap[$prefix] = $item->id;
                }
            }
        }

        DB::beginTransaction();

        try {
            $matchedCount = 0;

            foreach ($collection as $row) {
                // Header format: 'event' dan 'warna' (toleran variasi heading)
                $eventRaw = $row['event'] ?? $row['nama_kegiatan'] ?? $row['nama_event'] ?? null;
                $warnaRaw = $row['warna'] ?? $row['status_warna'] ?? $row['status'] ?? null;

                if (empty($eventRaw) || empty($warnaRaw)) {
                    continue;
                }

                $namaEvent = trim((string) $eventRaw);
                $namaWarna = strtolower(trim((string) $warnaRaw));

                // Cari ID status warna yang cocok
                $statusId = $statusMap[$namaWarna] ?? null;

                // Jika belum cocok, cari berdasarkan substring (misal di Excel tertulis "MERAH" atau sebagian kata)
                if (!$statusId) {
                    foreach ($statusMap as $key => $id) {
                        if (str_contains($namaWarna, $key) || str_contains($key, $namaWarna)) {
                            $statusId = $id;
                            break;
                        }
                    }
                }

                if (!$statusId) {
                    continue;
                }

                // Cari dan update record TanggalPelaksanaanKegiatan
                // 1) Cek exact nama_kegiatan (case-insensitive & trimmed)
                $updated = TanggalPelaksanaanKegiatan::withoutGlobalScopes()
                    ->whereRaw('LOWER(TRIM(nama_kegiatan)) = ?', [strtolower($namaEvent)])
                    ->update([
                        'id_status_warna_kegiatan' => $statusId,
                    ]);

                // 2) Jika tidak ditemukan pada nama_kegiatan, cari pada nama_sub_kegiatan
                if ($updated === 0) {
                    $updated = TanggalPelaksanaanKegiatan::withoutGlobalScopes()
                        ->whereRaw('LOWER(TRIM(nama_sub_kegiatan)) = ?', [strtolower($namaEvent)])
                        ->update([
                            'id_status_warna_kegiatan' => $statusId,
                        ]);
                }

                if ($updated > 0) {
                    $matchedCount += $updated;
                }
            }

            DB::commit();

            CacheStd::incrementProjectsCacheVersion();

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
