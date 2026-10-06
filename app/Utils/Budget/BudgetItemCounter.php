<?php

namespace App\Utils\Budget;

use App\Utils\Budget\CustomizedRateBadgeHelper;
use App\Models\AnggaranProgramKerja;
use App\Models\UpdateAnggaranProgramKerja;
use App\Utils\Formater\FormatAngkaJadiMataUang;
use Illuminate\Support\Collection;

class BudgetItemCounter
{
    protected static array $memoizedCounts = [];

    public static function clearMemoizedCounts(): void
    {
        self::$memoizedCounts = [];
    }

    /**
     * Hitung ringkasan budget program kerja.
     */
    public static function count(int $idProgramKerja, bool $desain = false): array
    {
        $cacheKey = "{$idProgramKerja}_" . ($desain ? '1' : '0');
        if (isset(self::$memoizedCounts[$cacheKey])) {
            return self::$memoizedCounts[$cacheKey];
        }

        $items = self::fetch($idProgramKerja, $desain);

        if ($items->isEmpty()) {
            return self::$memoizedCounts[$cacheKey] = self::emptyResult();
        }

        $totalBudget = $items->sum('total_budget_line');

        return self::$memoizedCounts[$cacheKey] = [
            'namaProject' => optional($items->first()->programKerja)->nama_program_kerja,
            'jumlahItemAnggaran' => $items->count(),
            'jumlahCustomizedRate' => self::countCustomizedRate($items),
            'jumlahKategoriItemAnggaran' => self::countKategori($items),

            'total_budget' => FormatAngkaJadiMataUang::rupiah($totalBudget),

            'kategoriGrouped' => self::groupKategoriSummary($items),
            'tanggalPelaksanaanGrouped' => self::groupPerEvent($items),
            'kategoriGroupedDetail' => self::groupKategoriDetail($items),
        ];
    }

    /* ----------------------------------------------------------------
     * BASIC UTILITIES
     * --------------------------------------------------------------*/

    /**
     * Fetch seluruh data anggaran lengkap dengan relasi.
     */
    private static function fetch(int $id, bool $desain = false): Collection
    {
        if ($desain) {
            $eventIds = \App\Models\TanggalPelaksanaanKegiatan::where('id_program_kerja', $id)->pluck('id')->toArray();
            
            $collection = collect();
            
            foreach ($eventIds as $eventId) {
                $hasBackup = UpdateAnggaranProgramKerja::where('id_tgl_event', $eventId)->exists();
                
                $modelClass = $hasBackup ? UpdateAnggaranProgramKerja::class : AnggaranProgramKerja::class;
                $foreignKey = $hasBackup ? 'id_tgl_event' : 'id_tanggal_pelaksanaan_kegiatan';
                
                $query = $modelClass::where($foreignKey, $eventId);

                if (! $hasBackup) {
                    $query->where(function ($q) {
                        $q->whereNull('input_phase')
                            ->orWhere('input_phase', '!=', 'Planning');
                    });
                }

                $items = $query->with([
                        'itemAnggaran.kategoriItemAnggaran',
                        'tanggalPelaksanaanKegiatan',
                        'programKerja',
                        'satuanKuantitas',
                        'satuanFrekuensi',
                        'satuanVolume',
                        'sumberDana',
                    ])
                    ->get();
                    
                $collection = $collection->concat($items);
            }
            
            $hasNullBackup = UpdateAnggaranProgramKerja::where('id_program_kerja', $id)->whereNull('id_tgl_event')->exists();
            $nullClass = $hasNullBackup ? UpdateAnggaranProgramKerja::class : AnggaranProgramKerja::class;
            $nullForeign = $hasNullBackup ? 'id_tgl_event' : 'id_tanggal_pelaksanaan_kegiatan';
            
            $nullQuery = $nullClass::where('id_program_kerja', $id)->whereNull($nullForeign);

            if (! $hasNullBackup) {
                $nullQuery->where(function ($q) {
                    $q->whereNull('input_phase')
                        ->orWhere('input_phase', '!=', 'Planning');
                });
            }

            $nullItems = $nullQuery->with([
                    'itemAnggaran.kategoriItemAnggaran',
                    'tanggalPelaksanaanKegiatan',
                    'programKerja',
                    'satuanKuantitas',
                    'satuanFrekuensi',
                    'satuanVolume',
                    'sumberDana',
                ])
                ->get();
                
            return $collection->concat($nullItems);
        }

        return AnggaranProgramKerja::where('id_program_kerja', $id)
            ->with([
                'itemAnggaran.kategoriItemAnggaran',
                'tanggalPelaksanaanKegiatan',
                'programKerja',
                'satuanKuantitas',
                'satuanFrekuensi',
                'satuanVolume',
                'sumberDana',
            ])
            ->get();
    }


    /**
     * Response default saat data kosong.
     */
    private static function emptyResult(): array
    {
        return [
            'namaProject' => null,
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
                (float) ($r->harga_satuan ?? 0)
            )['status'] === 'berubah';
        })->count();
    }

    /* ----------------------------------------------------------------
     * SHARED ITEM MAPPER
     * --------------------------------------------------------------*/

    private static function mapItems(Collection $rows): array
    {
        return $rows->map(function ($r) {

            $i = $r->itemAnggaran;

            return [
                'nama_item_anggaran' => $i?->nama_item_anggaran ?? '-',
                'harga_satuan' => self::rate($i?->id, (float) ($r->harga_satuan ?? 0), $i?->satuan_item_anggaran),
                'sumber_dana' => $r->sumberDana?->sumber_dana,
                'keterangan' => $r->keterangan,

                'qty' => self::qty($r->q1_kuantitas, $r->satuanKuantitas?->satuan_kuantitas),
                'freq' => self::qty($r->q2_frekuensi, $r->satuanFrekuensi?->satuan_frekuensi),
                'vol' => self::qty($r->q3_volume, $r->satuanVolume?->satuan_volume),

                'total_budget_line' => $r->total_budget_line,
            ];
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
                        $check = CustomizedRateChecker::check($item?->id, (float) ($r->harga_satuan ?? 0));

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

    private static function groupPerEvent(Collection $items): array
    {
        return $items
            ->groupBy(fn($r) => $r->tanggalPelaksanaanKegiatan?->id)
            ->map(function (Collection $rows) {

                $event = $rows->first()->tanggalPelaksanaanKegiatan;
                $total = $rows->sum('total_budget_line');

                return [
                    'id_event' => $event?->id,
                    'nama_kegiatan' => 'Total budget event ' .
                        ($event?->nama_event_dengan_tanggal ?? '-') .
                        ' : ' . self::rupiah($total),

                    'total_budget' => self::rupiah($total),

                    'budgetCategories' => $rows->groupBy(fn($r) => $r->itemAnggaran?->kategoriItemAnggaran?->id)
                        ->map(function (Collection $catRows) {

                            $kategori = $catRows->first()->itemAnggaran?->kategoriItemAnggaran;
                            $totalCat = $catRows->sum('total_budget_line');

                            return [
                                'nama_kategori' => ($kategori?->nama_kategori_item_anggaran ?? '-') .
                                    ' : ' . self::rupiah($totalCat),

                                'items' => self::mapItems($catRows),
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

    private static function groupKategoriDetail(Collection $items): array
    {
        return $items
            ->groupBy(fn($r) => $r->itemAnggaran?->kategoriItemAnggaran?->id)
            ->map(function (Collection $rows) {

                $kategori = $rows->first()->itemAnggaran?->kategoriItemAnggaran;
                $total = $rows->sum('total_budget_line');

                return [
                    'nama_kategori' => ($kategori?->nama_kategori_item_anggaran ?? '-') .
                        ' : ' . self::rupiah($total),

                    'total_budget' => self::rupiah($total),

                    'items' => self::mapItems($rows),
                ];
            })
            ->values()
            ->toArray();
    }
}
