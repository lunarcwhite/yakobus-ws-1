<?php

namespace App\Utils\Budget;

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
use App\Models\RincianItemPencairanAnggaran;

class SisaBudgetHelper
{
    protected static ?int $kategoriHonorId = null;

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

        $anggaran = AnggaranProgramKerja::find($anggaranId);
        if (!$anggaran) {
            return 0;
        }

        $totalBudget = $anggaran->total_budget_line;

        $query = HonorNonEkskur::where('id_anggaran_program_kerja', $anggaranId);

        if ($currentRincianId) {
            $query->where('id', '!=', $currentRincianId);
        }

        $terpakaiHonor = (float) $query->sum('jumlah_honor');

        $queryRincian = RincianItemPencairanAnggaran::where('id_anggaran', $anggaranId);
        $terpakaiRincian = (float) $queryRincian->sum('jumlah_pengajuan');

        $pencairanIds = (clone $queryRincian)->pluck('id_pencairan_anggaran')->filter()->unique();
        $returnedCashIn = 0.0;
        if ($pencairanIds->isNotEmpty()) {
            $returnedCashIn = (float) \App\Models\CashIn::whereIn('id_pengajuan_pencairan_anggaran', $pencairanIds)->sum('jumlah_yang_dikembalikan');
        }

        $terpakaiRincianNet = max(0.0, $terpakaiRincian - $returnedCashIn);

        return max(0.0, $totalBudget - $terpakaiHonor - $terpakaiRincianNet);
    }

    /**
     * Hitung sisa budget umum pencairan anggaran untuk anggaran tertentu (terintegrasi dengan rincian honor).
     * Jika sedang edit ($currentRincianPencairanId ada), kecualikan record itu sendiri dari total terpakai.
     */
    public static function getSisaBudgetUmum(?int $currentRincianPencairanId = null, ?int $anggaranId = null): float
    {
        if (!$anggaranId) {
            return 0;
        }

        $anggaran = AnggaranProgramKerja::find($anggaranId);
        if (!$anggaran) {
            return 0;
        }

        $totalBudget = (float) $anggaran->total_budget_line;

        $queryRincian = RincianItemPencairanAnggaran::where('id_anggaran', $anggaranId);

        if ($currentRincianPencairanId) {
            $queryRincian->where('id', '!=', $currentRincianPencairanId);
        }

        $terpakaiRincian = (float) $queryRincian->sum('jumlah_pengajuan');

        $pencairanIds = (clone $queryRincian)->pluck('id_pencairan_anggaran')->filter()->unique();
        $returnedCashIn = 0.0;
        if ($pencairanIds->isNotEmpty()) {
            $returnedCashIn = (float) \App\Models\CashIn::whereIn('id_pengajuan_pencairan_anggaran', $pencairanIds)->sum('jumlah_yang_dikembalikan');
        }

        $terpakaiRincianNet = max(0.0, $terpakaiRincian - $returnedCashIn);

        $terpakaiHonor = (float) HonorNonEkskur::where('id_anggaran_program_kerja', $anggaranId)->sum('jumlah_honor');

        return max(0.0, $totalBudget - $terpakaiRincianNet - $terpakaiHonor);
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

        $terpakaiPencairan = (float) RincianItemPencairanAnggaran::whereIn('id_anggaran', $anggaranIds)->sum('jumlah_pengajuan');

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
}
