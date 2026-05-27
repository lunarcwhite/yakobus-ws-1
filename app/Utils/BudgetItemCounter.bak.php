<?php

namespace App\Utils;

use App\Utils\Budget\CustomizedRateBadgeHelper;
use App\Models\AnggaranProgramKerja;
use App\Models\UpdateAnggaranProgramKerja;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Illuminate\Support\Collection;

class BudgetItemCounterBak
{
    /**
     * Hitung ringkasan budget program kerja.
     */
    /**
     * Hitung ringkasan budget berdasarkan Program Kerja.
     * (Tetap mempertahankan method lama agar kode di tempat lain tidak error)
     */
    /**
     * Hitung ringkasan budget berdasarkan Program Kerja.
     */
    public static function count(int $idProgramKerja, bool $desain = false, bool $withKebutuhan = false): array
    {
        $items = self::fetch('id_program_kerja', $idProgramKerja, $desain);

        // true: Lakukan grouping berdasarkan event
        return self::generateSummary($items, $desain, $withKebutuhan);
    }

    /**
     * Hitung ringkasan budget berdasarkan Event / Tanggal Pelaksanaan.
     */
    public static function countByEvent(int $idEvent, bool $desain = false, bool $withKebutuhan = false): array
    {
        $items = self::fetch('id_tanggal_pelaksanaan_kegiatan', $idEvent, $desain);

        // false: Skip grouping berdasarkan event karena data sudah spesifik 1 event
        return self::generateSummary($items, $desain, $withKebutuhan);
    }

    /* ----------------------------------------------------------------
     * BASIC UTILITIES
     * --------------------------------------------------------------*/

    /**
     * Fetch seluruh data anggaran lengkap dengan relasi.
     */
    // SEBELUMNYA:
    // private static function fetch(int $id, bool $desain = false): Collection

    // UBAH MENJADI:
    private static function fetch(string $column, int $id, bool $desain = false): Collection
    {
        $anggaran = $desain ? UpdateAnggaranProgramKerja::class : AnggaranProgramKerja::class;

        $relations = [
            'itemAnggaran.kategoriItemAnggaran',
            'tanggalPelaksanaanKegiatan',
            'programKerja',
            'satuanKuantitas',
            'satuanFrekuensi',
            'satuanVolume',
            'sumberDana',
        ];
        if (! $desain) {
            $relations[] = 'kebutuhanAnggaran.rincianKebutuhanAnggaran';
        }

        return $anggaran::where($column, $id)
            ->with($relations)
            ->get();
    }

    /**
     * Response default saat data kosong.
     */
    private static function emptyResult(): array
    {
        return [
            'namaProject' => null,
            'namaEvent' => null, // <-- Tambahan baru
            'jumlahItemAnggaran' => 0,
            'jumlahCustomizedRate' => 0,
            'jumlahKategoriItemAnggaran' => 0,
            'total_budget' => FormatAngkaJadiMataUang::rupiah(0),
            'kategoriGrouped' => [],
            'tanggalPelaksanaanGrouped' => [],
            'kategoriGroupedDetail' => [],
        ];
    }

    private static function rupiah(float|int|null $v): string
    {
        return FormatAngkaJadiMataUang::rupiah($v ?? 0);
    }

    private static function qty(mixed $v, ?string $unit): string
    {
        return $v !== null ? trim($v . ' ' . ($unit ?? '')) : '-';
    }

    private static function rate(?int $itemId, float|int $harga, ?string $satuan): string
    {
        return self::rupiah($harga)
            . ($satuan ? " / $satuan" : '')
            . CustomizedRateBadgeHelper::make($itemId, $harga);
    }

    private static function countKategori(Collection $items): int
    {
        return $items
            ->pluck('itemAnggaran.kategoriItemAnggaran.id')
            ->filter()
            ->unique()
            ->count();
    }

    private static function countCustomizedRate(Collection $items): int
    {
        return $items->filter(function ($r) {
            return CustomizedRateChecker::check(
                $r->itemAnggaran?->id,
                $r->harga_satuan
            )['status'] === 'berubah';
        })->count();
    }

    /* ----------------------------------------------------------------
     * SHARED ITEM MAPPER
     * --------------------------------------------------------------*/

    private static function mapItems(Collection $rows, bool $withKebutuhan = false): array
    {
        return $rows->map(function ($r) use ($withKebutuhan) {

            $i = $r->itemAnggaran;

            $data = [
                'id' => $r?->id ?? '-',
                'nama_item_anggaran' => $i?->nama_item_anggaran ?? '-',
                'harga_satuan' => self::rate($i?->id, $r->harga_satuan, $i?->satuan_item_anggaran),
                'sumber_dana' => $r->sumberDana?->sumber_dana,
                'keterangan' => $r->keterangan,

                'qty' => self::qty($r->q1_kuantitas, $r->satuanKuantitas?->satuan_kuantitas),
                'freq' => self::qty($r->q2_frekuensi, $r->satuanFrekuensi?->satuan_frekuensi),
                'vol' => self::qty($r->q3_volume, $r->satuanVolume?->satuan_volume),

                'total_budget_line' => $r->total_budget_line,
            ];

            if ($withKebutuhan) {
                $data['kebutuhanAnggaran'] = self::mapKebutuhan($r);
            }

            return $data;
        })->values()->toArray();
    }

    /* ----------------------------------------------------------------
     * GROUP 1 — Kategori Summary (SESUAI KODE ASLI ANDA)
     * --------------------------------------------------------------*/

    private static function groupKategoriSummary(Collection $items): array
    {
        return $items
            ->groupBy(fn($r) => $r->itemAnggaran?->kategoriItemAnggaran?->id)
            ->map(function (Collection $rows) {

                $first = $rows->first();
                $kategori = $first->itemAnggaran?->kategoriItemAnggaran;
                $nama = $kategori?->nama_kategori_item_anggaran ?? '-';
                $total = $rows->sum('total_budget_line');

                return [
                    'id_kategori' => $kategori?->id,
                    'nama_kategori_item_anggaran' => $nama,

                    'items' => $rows->map(function ($r) {
                        $item = $r->itemAnggaran;
                        $check = CustomizedRateChecker::check($item->id, $r->harga_satuan);

                        return [
                            'id_item_anggaran' => $item->id,
                            'nama_item_anggaran' => $item->nama_item_anggaran,
                            'total_budget_line' => $r->total_budget_line,
                            'is_customized_rate' => $check['status'] === 'berubah',
                            'standar_rate' => $check['standarRate'],
                            'current_rate' => $check['rate'],
                            'persentase_perubahan' => $check['persentasePerubahan'],
                        ];
                    })->values()->toArray(),

                    'total_budget_kategori' => $total,
                    'nama_kategori_with_total' => $nama . ' : ' . self::rupiah($total),
                ];
            })
            ->values()
            ->toArray();
    }

    /* ----------------------------------------------------------------
     * GROUP 2 — Per Tanggal Pelaksanaan (INCLUDE total_budget)
     * --------------------------------------------------------------*/

    private static function groupPerEvent(Collection $items, bool $withKebutuhan = false): array
    {
        return $items
            ->groupBy(fn($r) => $r->tanggalPelaksanaanKegiatan?->id)
            ->map(function (Collection $rows) use ($withKebutuhan) {

                $event = $rows->first()->tanggalPelaksanaanKegiatan;
                $total = $rows->sum('total_budget_line');

                return [
                    'id_event' => $event?->id,
                    'nama_kegiatan' => 'Total budget event ' .
                        ($event?->nama_event_dengan_tanggal ?? '-') .
                        ' : ' . self::rupiah($total),

                    'total_budget' => self::rupiah($total),

                    'budgetCategories' => $rows->groupBy(fn($r) => $r->itemAnggaran?->kategoriItemAnggaran?->id)
                        ->map(function (Collection $catRows) use ($withKebutuhan) {

                            $kategori = $catRows->first()->itemAnggaran?->kategoriItemAnggaran;
                            $totalCat = $catRows->sum('total_budget_line');

                            return [
                                'nama_kategori' => ($kategori?->nama_kategori_item_anggaran ?? '-') .
                                    ' : ' . self::rupiah($totalCat),

                                'items' => self::mapItems($catRows, $withKebutuhan),
                            ];
                        })
                        ->values()
                        ->toArray(),
                ];
            })
            ->values()
            ->toArray();
    }

    /* ----------------------------------------------------------------
     * GROUP 3 — Kategori Detail (INCLUDE total_budget)
     * --------------------------------------------------------------*/

    private static function groupKategoriDetail(Collection $items, bool $withKebutuhan = false): array
    {
        return $items
            ->groupBy(fn($r) => $r->itemAnggaran?->kategoriItemAnggaran?->id)
            ->map(function (Collection $rows) use ($withKebutuhan) {

                $kategori = $rows->first()->itemAnggaran?->kategoriItemAnggaran;
                $total = $rows->sum('total_budget_line');

                return [
                    'nama_kategori' => ($kategori?->nama_kategori_item_anggaran ?? '-') .
                        ' : ' . self::rupiah($total),

                    'total_budget' => self::rupiah($total),

                    'items' => self::mapItems($rows, $withKebutuhan),
                ];
            })
            ->values()
            ->toArray();
    }

    private static function generateSummary(Collection $items, bool $withEventGrouping = true, bool $withKebutuhan = false): array
    {
        if ($items->isEmpty()) {
            return self::emptyResult();
        }

        $totalBudget = $items->sum('total_budget_line');
        $firstItem = $items->first(); // Ambil item pertama sebagai referensi relasi

        $hasPerencanaan = $items->contains(function ($item) {
            return $item->input_phase === 'Perencanaan';
        });

        $result = [
            'namaProject' => optional($firstItem->programKerja)->nama_program_kerja,

            // <-- LOGIKA BARU UNTUK NAMA EVENT
            'namaEvent' => $withEventGrouping
                ? null
                : optional($firstItem->tanggalPelaksanaanKegiatan)->nama_event_dengan_tanggal,

            'jumlahItemAnggaran' => $items->count(),
            'jumlahCustomizedRate' => self::countCustomizedRate($items),
            'jumlahKategoriItemAnggaran' => self::countKategori($items),
            'total_budget' => FormatAngkaJadiMataUang::rupiah($totalBudget),
            'kategoriGrouped' => self::groupKategoriSummary($items),
            'kategoriGroupedDetail' => self::groupKategoriDetail($items, $withKebutuhan),
            'hasPerencanaan' => $hasPerencanaan,
        ];

        if ($withEventGrouping) {
            $result['tanggalPelaksanaanGrouped'] = self::groupPerEvent($items);
        } else {
            $result['tanggalPelaksanaanGrouped'] = [];
        }

        return $result;
    }

    private static function mapKebutuhan($anggaran): array
    {
        return $anggaran->kebutuhanAnggaran->map(function ($k) {
            return [
                'penyedia_kebutuhan' => $k->penyedia_kebutuhan,

                'rincianKebutuhanAnggaran' => $k->rincianKebutuhanAnggaran->map(function ($r) {
                    return [
                        'item_kebutuhan' => $r->item_kebutuhan,
                        'id_klasifikasi_kebutuhan' => $r->id_klasifikasi_kebutuhan,
                        'jumlah' => $r->jumlah,
                        'id_satuan_kuantitas' => $r->id_satuan_kuantitas,
                        'tanggal_mulai_dibutuhkan' => $r->tanggal_mulai_dibutuhkan,
                        'tanggal_selesai_dibutuhkan' => $r->tanggal_selesai_dibutuhkan,
                    ];
                })->toArray(),
            ];
        })->values()->toArray();
    }
}
