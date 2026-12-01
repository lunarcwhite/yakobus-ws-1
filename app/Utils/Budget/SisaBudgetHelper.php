<?php

namespace App\Utils\Budget;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Models\KategoriItemAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\AnggaranProgramKerja;
use App\Models\HonorNonEkskur;
use App\Models\HonorEkskur;
use App\Models\PengajuanHonor;
use App\Models\ProgramKerja;
use App\Models\Ekstrakurikuler;
use App\Models\ProkerIsEkskur;
use App\Models\ProkerIsPendalamanMateri;
use App\Models\RincianItemPencairanAnggaran;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\CashIn;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\RealisasiAnggaran;

class SisaBudgetHelper
{
    protected static ?int $kategoriHonorId = null;
    protected static array $memoUmum = [];
    protected static array $memoHonor = [];

    public static function clearRuntimeCache(): void
    {
        static::$kategoriHonorId = null;
        static::$memoUmum = [];
        static::$memoHonor = [];
    }

    public static function kategoriHonorId(): ?int
    {
        if (static::$kategoriHonorId !== null) {
            return static::$kategoriHonorId;
        }

        return static::$kategoriHonorId = KategoriItemAnggaran::where(
            'nama_kategori_item_anggaran',
            'Honorarium Kegiatan'
        )->value('id');
    }

    public static function totalBudget(TanggalPelaksanaanKegiatan $record): int|float
    {
        return $record
            ->anggaranProgramKerja()
            ->whereRelation(
                'itemAnggaran',
                'kategori_item_anggaran_id',
                static::kategoriHonorId()
            )
            ->sum('total_budget_line');
    }

    /**
     * Hitung sisa budget honor untuk anggaran tertentu (terintegrasi dengan rincian pencairan anggaran).
     * Jika sedang edit ($currentRincianId ada), kecualikan record itu sendiri dari total terpakai.
     */
    public static function getSisaBudgetHonor(?int $currentRincianId = null, ?int $anggaranId = null): float
    {
        if (!$anggaranId) {
            return 0;
        }

        $key = ($currentRincianId ?? '0') . '_' . $anggaranId;
        if (isset(static::$memoHonor[$key])) {
            return static::$memoHonor[$key];
        }

        $anggaran = AnggaranProgramKerja::find($anggaranId);
        if (!$anggaran) {
            return static::$memoHonor[$key] = 0.0;
        }

        $totalBudget = (float) $anggaran->total_budget_line;

        $query = HonorNonEkskur::where('id_anggaran_program_kerja', $anggaranId);

        if ($currentRincianId) {
            $query->where('id', '!=', $currentRincianId);
        }

        $terpakaiHonor = (float) $query->sum('jumlah_honor');

        $queryRincian = RincianItemPencairanAnggaran::where('id_anggaran', $anggaranId)
            ->excludeRejectedPencairan();
        $terpakaiRincian = (float) $queryRincian->sum('jumlah_pengajuan');

        $pencairanIds = (clone $queryRincian)->pluck('id_pencairan_anggaran')->filter()->unique();
        $returnedCashIn = 0.0;
        if ($pencairanIds->isNotEmpty()) {
            $returnedCashIn = (float) CashIn::whereIn('id_pengajuan_pencairan_anggaran', $pencairanIds)->sum('jumlah_yang_dikembalikan');
        }

        if ($anggaran->id_tanggal_pelaksanaan_kegiatan) {
            $frekuensiIds = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $anggaran->id_tanggal_pelaksanaan_kegiatan)->pluck('id')->all();
            if (!empty($frekuensiIds)) {
                $returnedCashIn += (float) CashIn::whereIn('id_tanggal_frekuensi_pelaksanaan_project', $frekuensiIds)
                    ->whereNull('id_pengajuan_pencairan_anggaran')
                    ->sum('jumlah_yang_dikembalikan');
            }
        }

        $terpakaiRincianNet = max(0.0, $terpakaiRincian - $returnedCashIn);

        return static::$memoHonor[$key] = max(0.0, $totalBudget - $terpakaiHonor - $terpakaiRincianNet);
    }

    /**
     * Hitung sisa budget umum pencairan anggaran secara batch untuk seluruh item pada suatu kegiatan.
     * Mengembalikan array berindeks id_anggaran dengan detail sisa budget dan objek model.
     *
     * @return array<int, array{model: AnggaranProgramKerja, sisa: float, total_budget: float, terpakai_rincian_net: float, terpakai_honor: float}>
     */
    public static function getSisaBudgetUmumBatch(int $kegiatanId, ?int $currentRincianPencairanId = null): array
    {
        $anggaranList = AnggaranProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $kegiatanId)
            ->with('itemAnggaran')
            ->get();

        if ($anggaranList->isEmpty()) {
            return [];
        }

        $anggaranIds = $anggaranList->pluck('id')->all();

        // 1. Ambil rincian pencairan anggaran (kecualikan yang direject Finance)
        $rincianQuery = RincianItemPencairanAnggaran::whereIn('id_anggaran', $anggaranIds)
            ->excludeRejectedPencairan();
        if ($currentRincianPencairanId) {
            $rincianQuery->where('id', '!=', $currentRincianPencairanId);
        }
        $rincianRows = $rincianQuery->select('id_anggaran', 'id_pencairan_anggaran', 'jumlah_pengajuan')->get();

        $terpakaiPerAnggaran = [];
        $pencairanIdsPerAnggaran = [];
        $allPencairanIds = [];
        foreach ($rincianRows as $row) {
            $angId = (int) $row->id_anggaran;
            $terpakaiPerAnggaran[$angId] = ($terpakaiPerAnggaran[$angId] ?? 0.0) + (float) $row->jumlah_pengajuan;
            if ($row->id_pencairan_anggaran) {
                $pencairanIdsPerAnggaran[$angId][] = (int) $row->id_pencairan_anggaran;
                $allPencairanIds[] = (int) $row->id_pencairan_anggaran;
            }
        }

        // 2. Ambil CashIn pengembalian pencairan (yang memiliki id_pengajuan_pencairan_anggaran)
        $cashInMap = [];
        if (!empty($allPencairanIds)) {
            $allPencairanIds = array_values(array_unique($allPencairanIds));
            $cashInMap = CashIn::whereIn('id_pengajuan_pencairan_anggaran', $allPencairanIds)
                ->select('id_pengajuan_pencairan_anggaran', \Illuminate\Support\Facades\DB::raw('SUM(jumlah_yang_dikembalikan) as total_kembali'))
                ->groupBy('id_pengajuan_pencairan_anggaran')
                ->pluck('total_kembali', 'id_pengajuan_pencairan_anggaran')
                ->all();
        }

        // 2b. Ambil CashIn dari frekuensi event (termasuk hasil LPJ yang id_pengajuan_pencairan_anggaran IS NULL)
        $frekuensiList = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $kegiatanId)->get();
        $frekuensiIds = $frekuensiList->pluck('id')->all();

        $lpjCashInPerAnggaran = [];
        if (!empty($frekuensiIds)) {
            $lpjCashIns = CashIn::whereIn('id_tanggal_frekuensi_pelaksanaan_project', $frekuensiIds)
                ->whereNull('id_pengajuan_pencairan_anggaran')
                ->get();

            if ($lpjCashIns->isNotEmpty()) {
                foreach ($lpjCashIns as $cashIn) {
                    $nominalKembali = (float) $cashIn->jumlah_yang_dikembalikan;
                    if ($nominalKembali <= 0) {
                        continue;
                    }

                    $frekId = (int) $cashIn->id_tanggal_frekuensi_pelaksanaan_project;
                    $pencairanFrekIds = PengajuanPencairanAnggaran::where('id_tgl_frekuensi', $frekId)
                        ->where('status_approval', '!=', StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)
                        ->pluck('id')->all();

                    $sisaPerItem = [];
                    $cairPerItem = [];
                    foreach ($anggaranList as $apk) {
                        $aId = (int) $apk->id;
                        $cair = 0.0;
                        if (!empty($pencairanFrekIds)) {
                            $cair = (float) RincianItemPencairanAnggaran::where('id_anggaran', $aId)
                                ->whereIn('id_pencairan_anggaran', $pencairanFrekIds)
                                ->sum('jumlah_pengajuan');
                        }
                        $cairPerItem[$aId] = $cair;

                        $realisasi = (float) RealisasiAnggaran::where('id_tgl_frekuensi', $frekId)
                            ->where(function ($q) use ($apk) {
                                $q->where('id_anggaran_program_kerja', $apk->id)
                                    ->orWhere('id_item_anggaran', $apk->id_item_anggaran);
                            })
                            ->sum('total');

                        $sisaPerItem[$aId] = max(0.0, $cair - $realisasi);
                    }

                    $totalSisa = array_sum($sisaPerItem);
                    if ($totalSisa > 0) {
                        foreach ($sisaPerItem as $aId => $sisaItem) {
                            if ($sisaItem > 0) {
                                $lpjCashInPerAnggaran[$aId] = ($lpjCashInPerAnggaran[$aId] ?? 0.0) + ($nominalKembali * ($sisaItem / $totalSisa));
                            }
                        }
                    } else {
                        $totalCair = array_sum($cairPerItem);
                        if ($totalCair > 0) {
                            foreach ($cairPerItem as $aId => $cairItem) {
                                if ($cairItem > 0) {
                                    $lpjCashInPerAnggaran[$aId] = ($lpjCashInPerAnggaran[$aId] ?? 0.0) + ($nominalKembali * ($cairItem / $totalCair));
                                }
                            }
                        } else {
                            $totalTerpakai = array_sum($terpakaiPerAnggaran);
                            if ($totalTerpakai > 0) {
                                foreach ($terpakaiPerAnggaran as $aId => $terpakaiItem) {
                                    if ($terpakaiItem > 0) {
                                        $lpjCashInPerAnggaran[$aId] = ($lpjCashInPerAnggaran[$aId] ?? 0.0) + ($nominalKembali * ($terpakaiItem / $totalTerpakai));
                                    }
                                }
                            } else {
                                $totalBudgetLineAll = (float) $anggaranList->sum('total_budget_line');
                                if ($totalBudgetLineAll > 0) {
                                    foreach ($anggaranList as $apk) {
                                        $aId = (int) $apk->id;
                                        $lpjCashInPerAnggaran[$aId] = ($lpjCashInPerAnggaran[$aId] ?? 0.0) + ($nominalKembali * (((float) $apk->total_budget_line) / $totalBudgetLineAll));
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        // 3. Ambil Honor Non Ekskur
        $honorRows = HonorNonEkskur::whereIn('id_anggaran_program_kerja', $anggaranIds)
            ->select('id_anggaran_program_kerja', \Illuminate\Support\Facades\DB::raw('SUM(jumlah_honor) as total_honor'))
            ->groupBy('id_anggaran_program_kerja')
            ->pluck('total_honor', 'id_anggaran_program_kerja')
            ->all();

        // 4. Kalkulasi sisa & simpan ke memoization
        $result = [];
        foreach ($anggaranList as $apk) {
            $angId = (int) $apk->id;
            $totalBudget = (float) $apk->total_budget_line;

            $returnedCashIn = 0.0;
            $pIds = array_unique($pencairanIdsPerAnggaran[$angId] ?? []);
            foreach ($pIds as $pId) {
                $returnedCashIn += (float) ($cashInMap[$pId] ?? 0.0);
            }
            $returnedCashIn += (float) ($lpjCashInPerAnggaran[$angId] ?? 0.0);

            $terpakaiRincianNet = max(0.0, ($terpakaiPerAnggaran[$angId] ?? 0.0) - $returnedCashIn);
            $terpakaiHonor = (float) ($honorRows[$angId] ?? 0.0);

            $sisa = max(0.0, $totalBudget - $terpakaiRincianNet - $terpakaiHonor);

            $key = ($currentRincianPencairanId ?? '0') . '_' . $angId;
            static::$memoUmum[$key] = $sisa;

            $result[$angId] = [
                'model' => $apk,
                'sisa' => $sisa,
                'total_budget' => $totalBudget,
                'terpakai_rincian_net' => $terpakaiRincianNet,
                'terpakai_honor' => $terpakaiHonor,
            ];
        }

        return $result;
    }

    /**
     * Hitung sisa budget umum pencairan anggaran untuk anggaran tertentu (terintegrasi dengan rincian honor).
     * Jika sedang edit ($currentRincianPencairanId ada), kecualikan record itu sendiri dari total terpakai.
     */
    public static function getSisaBudgetUmum(?int $currentRincianPencairanId = null, ?int $anggaranId = null, ?AnggaranProgramKerja $preloadedAnggaran = null): float
    {
        if (!$anggaranId) {
            return 0;
        }

        $key = ($currentRincianPencairanId ?? '0') . '_' . $anggaranId;
        if (isset(static::$memoUmum[$key])) {
            return static::$memoUmum[$key];
        }

        $anggaran = $preloadedAnggaran ?? AnggaranProgramKerja::find($anggaranId);
        if (!$anggaran) {
            return static::$memoUmum[$key] = 0.0;
        }

        if ($anggaran->id_tanggal_pelaksanaan_kegiatan) {
            $batch = static::getSisaBudgetUmumBatch((int) $anggaran->id_tanggal_pelaksanaan_kegiatan, $currentRincianPencairanId);
            if (isset($batch[$anggaranId]['sisa'])) {
                return static::$memoUmum[$key] = $batch[$anggaranId]['sisa'];
            }
        }

        $totalBudget = (float) $anggaran->total_budget_line;

        $queryRincian = RincianItemPencairanAnggaran::where('id_anggaran', $anggaranId)
            ->excludeRejectedPencairan();

        if ($currentRincianPencairanId) {
            $queryRincian->where('id', '!=', $currentRincianPencairanId);
        }

        $terpakaiRincian = (float) $queryRincian->sum('jumlah_pengajuan');

        $pencairanIds = (clone $queryRincian)->pluck('id_pencairan_anggaran')->filter()->unique();
        $returnedCashIn = 0.0;
        if ($pencairanIds->isNotEmpty()) {
            $returnedCashIn = (float) CashIn::whereIn('id_pengajuan_pencairan_anggaran', $pencairanIds)->sum('jumlah_yang_dikembalikan');
        }

        if ($anggaran->id_tanggal_pelaksanaan_kegiatan) {
            $frekuensiIds = TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $anggaran->id_tanggal_pelaksanaan_kegiatan)->pluck('id')->all();
            if (!empty($frekuensiIds)) {
                $returnedCashIn += (float) CashIn::whereIn('id_tanggal_frekuensi_pelaksanaan_project', $frekuensiIds)
                    ->whereNull('id_pengajuan_pencairan_anggaran')
                    ->sum('jumlah_yang_dikembalikan');
            }
        }

        $terpakaiRincianNet = max(0.0, $terpakaiRincian - $returnedCashIn);

        $terpakaiHonor = (float) HonorNonEkskur::where('id_anggaran_program_kerja', $anggaranId)->sum('jumlah_honor');

        return static::$memoUmum[$key] = max(0.0, $totalBudget - $terpakaiRincianNet - $terpakaiHonor);
    }

    /**
     * Resolusi ID Program Kerja untuk Ekstrakurikuler.
     * Menggunakan jalur:
     * 1. $ekskur->id_program_kerja jika sudah terisi langsung.
     * 2. Fallback via ProkerIsEkskur berdasarkan id_organization.
     *
     * @param Ekstrakurikuler|array|int|null $ekskur
     * @param int|null $idOrganization
     * @return int|null
     */
    public static function resolveProkerIdForEkskur($ekskur = null, ?int $idOrganization = null): ?int
    {
        if ($ekskur instanceof Ekstrakurikuler) {
            if ($ekskur->id_program_kerja) {
                return $ekskur->id_program_kerja;
            }
            $idOrganization = $idOrganization ?? $ekskur->id_organization;
        } elseif (is_array($ekskur)) {
            if (!empty($ekskur['id_program_kerja'])) {
                return (int) $ekskur['id_program_kerja'];
            }
            $idOrganization = $idOrganization ?? ($ekskur['id_organization'] ?? null);
        } elseif (is_numeric($ekskur)) {
            $model = Ekstrakurikuler::find($ekskur);
            if ($model?->id_program_kerja) {
                return $model->id_program_kerja;
            }
            $idOrganization = $idOrganization ?? $model?->id_organization;
        }

        if ($idOrganization) {
            $prokerIsEkskur = ProkerIsEkskur::whereHas('programKerja', function ($q) use ($idOrganization) {
                $q->where('id_organization', $idOrganization);
            })->first();

            if ($prokerIsEkskur) {
                return $prokerIsEkskur->id_program_kerja;
            }
        }

        return null;
    }

    /**
     * Resolusi ID Program Kerja untuk Pendalaman Materi via ProkerIsPendalamanMateri berdasarkan id_organization.
     *
     * @param int|null $idOrganization
     * @return int|null
     */
    public static function resolveProkerIdForPendalamanMateri(?int $idOrganization = null): ?int
    {
        if ($idOrganization) {
            $prokerIsPM = ProkerIsPendalamanMateri::whereHas('programKerja', function ($q) use ($idOrganization) {
                $q->where('id_organization', $idOrganization);
            })->first();

            if ($prokerIsPM) {
                return $prokerIsPM->id_program_kerja;
            }
        }

        return null;
    }

    /**
     * Hitung total anggaran honor untuk suatu Program Kerja (berdasarkan kategori Honorarium Kegiatan).
     * Jika tidak ada line honor khusus, mengambil total pagu seluruh anggaran program kerja.
     */
    public static function totalBudgetProker(int|ProgramKerja|null $proker): float
    {
        if (!$proker) {
            return 0.0;
        }

        $prokerModel = $proker instanceof ProgramKerja ? $proker : ProgramKerja::find($proker);
        if (!$prokerModel) {
            return 0.0;
        }

        $kategoriHonorId = static::kategoriHonorId();

        $query = $prokerModel->anggaranProgramKerja();
        if ($kategoriHonorId) {
            $honorBudget = (float) (clone $query)->whereRelation(
                'itemAnggaran',
                'kategori_item_anggaran_id',
                $kategoriHonorId
            )->sum('total_budget_line');

            if ($honorBudget > 0) {
                return $honorBudget;
            }
        }

        return (float) $query->sum('total_budget_line');
    }

    /**
     * Hitung sisa budget honor untuk suatu Program Kerja Ekstrakurikuler.
     * Sisa = Total Budget Proker - Terpakai Honor Ekskur - Terpakai Pencairan Umum pada pos terkait.
     */
    public static function getSisaBudgetHonorEkskur(?int $prokerId, ?int $currentHonorEkskurId = null): float
    {
        if (!$prokerId) {
            return 0.0;
        }

        $totalBudget = static::totalBudgetProker($prokerId);
        if ($totalBudget <= 0) {
            return 0.0;
        }

        // Ambil total honor ekskur yang terpakai pada program kerja ini
        $queryHonorEkskur = PengajuanHonor::where('honorable_type', HonorEkskur::class)
            ->whereHasMorph('honorable', [HonorEkskur::class], function ($q) use ($prokerId, $currentHonorEkskurId) {
                $q->where('id_program_kerja', $prokerId);
                if ($currentHonorEkskurId) {
                    $q->where('id', '!=', $currentHonorEkskurId);
                }
            })
            ->where('status_approval', '!=', StatusApprovalProposal::DIREJECT_FINANCE);

        $terpakaiHonorEkskur = (float) $queryHonorEkskur->sum('total_amount');

        // Fallback jika ada record HonorEkskur yang belum dibuatkan PengajuanHonor
        if ($terpakaiHonorEkskur <= 0) {
            $fallbackQuery = HonorEkskur::where('id_program_kerja', $prokerId);
            if ($currentHonorEkskurId) {
                $fallbackQuery->where('id', '!=', $currentHonorEkskurId);
            }
            $terpakaiHonorEkskur = (float) $fallbackQuery->sum('fee');
        }

        // Ambil pencairan umum yang terpakai pada pos anggaran proker ini
        $proker = ProgramKerja::find($prokerId);
        $kategoriHonorId = static::kategoriHonorId();

        $anggaranQuery = $proker ? $proker->anggaranProgramKerja() : null;
        if ($anggaranQuery && $kategoriHonorId) {
            $anggaranIds = (clone $anggaranQuery)->whereRelation('itemAnggaran', 'kategori_item_anggaran_id', $kategoriHonorId)->pluck('id');
            if ($anggaranIds->isEmpty()) {
                $anggaranIds = $anggaranQuery->pluck('id');
            }
        } else {
            $anggaranIds = $anggaranQuery ? $anggaranQuery->pluck('id') : collect();
        }

        $terpakaiPencairan = (float) RincianItemPencairanAnggaran::whereIn('id_anggaran', $anggaranIds)
            ->excludeRejectedPencairan()
            ->sum('jumlah_pengajuan');

        return max(0.0, $totalBudget - $terpakaiHonorEkskur - $terpakaiPencairan);
    }

    /**
     * Cek apakah nominal honor ekskur masih dapat diajukan / dicairkan.
     */
    public static function canClaimHonorEkskur(float $amount, ?int $prokerId, ?int $currentHonorEkskurId = null): bool
    {
        if (!$prokerId || $amount <= 0) {
            return false;
        }

        $sisa = static::getSisaBudgetHonorEkskur($prokerId, $currentHonorEkskurId);
        return $sisa >= $amount;
    }

    /**
     * Hitung total CashIn pengembalian untuk satu event (mencakup CashIn per pencairan dan CashIn LPJ per frekuensi).
     *
     * @param  array<int>|null  $pencairanIds
     * @param  array<int>|null  $frekuensiIds
     * @return array{total: float, sumber_pencairan: float}
     */
    public static function getEventCashInBreakdown(int $kegiatanId, ?array $pencairanIds = null, ?array $frekuensiIds = null): array
    {
        if ($kegiatanId <= 0) {
            return ['total' => 0.0, 'sumber_pencairan' => 0.0];
        }

        $pencairanIds ??= PengajuanPencairanAnggaran::where('id_tanggal_pelaksanaan_kegiatan', $kegiatanId)
            ->pluck('id')
            ->all();

        $frekuensiIds ??= TanggalFrekuensiPelaksanaanProject::where('id_tanggal_pelaksanaan_kegiatan', $kegiatanId)
            ->pluck('id')
            ->all();

        if (empty($pencairanIds) && empty($frekuensiIds)) {
            return ['total' => 0.0, 'sumber_pencairan' => 0.0];
        }

        $rows = CashIn::query()
            ->where(function ($query) use ($pencairanIds, $frekuensiIds) {
                $hasCondition = false;
                if (!empty($pencairanIds)) {
                    $query->whereIn('id_pengajuan_pencairan_anggaran', $pencairanIds);
                    $hasCondition = true;
                }
                if (!empty($frekuensiIds)) {
                    $method = $hasCondition ? 'orWhere' : 'where';
                    $query->{$method}(function ($sub) use ($frekuensiIds) {
                        $sub->whereIn('id_tanggal_frekuensi_pelaksanaan_project', $frekuensiIds)
                            ->whereNull('id_pengajuan_pencairan_anggaran');
                    });
                }
            })
            ->get(['jumlah_yang_dikembalikan', 'sumber_pengembalian']);

        return [
            'total' => (float) $rows->sum('jumlah_yang_dikembalikan'),
            'sumber_pencairan' => (float) $rows->where('sumber_pengembalian', LpjBudgetHelper::SUMBER_PENCAIRAN)->sum('jumlah_yang_dikembalikan'),
        ];
    }
}
