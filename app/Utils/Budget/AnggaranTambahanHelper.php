<?php

namespace App\Utils\Budget;

use App\Enums\StatusApprovalAnggaranTambahan;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Models\AnggaranProgramKerja;
use App\Models\IfJenisPengajuanPencairanAnggaranIsTransfer;
use App\Models\PengajuanAnggaranTambahan;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\RincianItemPencairanAnggaran;
use App\Services\Budget\PencairanLpjLockService;
use App\Utils\Cache\CacheStd;
use App\Utils\Event\ApprovalDeadlineHelper;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AnggaranTambahanHelper
{
    /**
     * Get minimum required working days for submission.
     */
    public static function getBatasWaktuSubmit(string $jenis, float $nominal = 0): int
    {
        if (in_array($jenis, ['Transfer Langsung', 'Transfer PIC'], true)) {
            return 1;
        }

        // Cash / Ambil Tunai
        return ($nominal <= 1000000) ? 3 : 7;
    }

    /**
     * Hitung jumlah hari kerja antara dua tanggal.
     */
    public static function getWorkingDaysCount(Carbon $from, Carbon $to): int
    {
        $holidayDates = ApprovalDeadlineHelper::getHolidayDates();
        $workingDaysCount = 0;
        $tempDate = $from->copy()->startOfDay();
        $endDate = $to->copy()->startOfDay();

        while ($tempDate->lt($endDate)) {
            $tempDate->addDay();
            if (!$tempDate->isWeekend() && !in_array($tempDate->format('Y-m-d'), $holidayDates, true)) {
                $workingDaysCount++;
            }
        }

        return $workingDaysCount;
    }

    /**
     * Cek apakah tanggal kebutuhan memenuhi SLA batas hari kerja.
     */
    public static function checkWorkingDaysSatisfied(PengajuanAnggaranTambahan $record): array
    {
        $nominal = (float) ($record->total_nominal ?: $record->rincianItems()->sum('jumlah_pengajuan'));
        $batasHari = self::getBatasWaktuSubmit($record->jenis_pencairan_anggaran, $nominal);
        $actualDays = self::getWorkingDaysCount(now(), Carbon::parse($record->tanggal_dibutuhkan));

        return [
            'satisfied' => $actualDays >= $batasHari,
            'required' => $batasHari,
            'actual' => $actualDays,
        ];
    }

    /**
     * Submit pengajuan ke Kepala Unit.
     */
    public static function submitToKepalaUnit(PengajuanAnggaranTambahan $record): void
    {
        if (PencairanLpjLockService::isAnggaranTambahanLocked($record)) {
            throw new \InvalidArgumentException(
                'Pengajuan anggaran tambahan tidak dapat disubmit karena LPJ untuk periode pelaksanaan ini telah disubmit.'
            );
        }

        $record->recalculateTotal();
        $check = self::checkWorkingDaysSatisfied($record);

        if (!$check['satisfied']) {
            throw new \InvalidArgumentException(
                "Tanggal kebutuhan paling cepat {$check['required']} hari kerja dari hari ini (saat ini baru {$check['actual']} hari kerja)."
            );
        }

        $record->update([
            'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT,
            'submitted_at' => now(),
            'rejected_at' => null,
            'alasan_reject' => null,
        ]);

        self::clearNotificationCache();
    }

    /**
     * Kepala Unit menyetujui dan meneruskan ke Executive Director (ED).
     */
    public static function approveKepalaUnit(PengajuanAnggaranTambahan $record): void
    {
        if (PencairanLpjLockService::isAnggaranTambahanLocked($record)) {
            PencairanLpjLockService::rejectAnggaranTambahanBecauseLpjSubmitted($record);
            throw new \DomainException('Approval ditolak: LPJ untuk periode pelaksanaan ini telah disubmit.');
        }

        $record->update([
            'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
            'approved_kepala_unit_at' => now(),
            'rejected_at' => null,
            'alasan_reject' => null,
        ]);

        self::clearNotificationCache();
    }

    /**
     * Kepala Unit menolak pengajuan.
     */
    public static function rejectKepalaUnit(PengajuanAnggaranTambahan $record, string $alasan): void
    {
        $record->update([
            'status_approval' => StatusApprovalAnggaranTambahan::DIREJECT_KEPALA_UNIT,
            'rejected_at' => now(),
            'alasan_reject' => $alasan,
        ]);

        self::clearNotificationCache();
    }

    /**
     * Executive Director (ED) menolak pengajuan.
     */
    public static function rejectED(PengajuanAnggaranTambahan $record, string $alasan): void
    {
        $record->update([
            'status_approval' => StatusApprovalAnggaranTambahan::DIREJECT_EXECUTIVE_DIRECTOR,
            'rejected_at' => now(),
            'alasan_reject' => $alasan,
        ]);

        self::clearNotificationCache();
    }

    /**
     * Executive Director (ED) menyetujui pengajuan.
     * Mengeskalasi kenaikan plafon jika >5%, membuat AnggaranProgramKerja (Preparation),
     * dan membuat PengajuanPencairanAnggaran berstatus DIAPPROVE_FINANCE.
     */
    public static function approveED(PengajuanAnggaranTambahan $record): PengajuanPencairanAnggaran
    {
        if (PencairanLpjLockService::isAnggaranTambahanLocked($record)) {
            PencairanLpjLockService::rejectAnggaranTambahanBecauseLpjSubmitted($record);
            throw new \DomainException('Approval ditolak: LPJ untuk periode pelaksanaan ini telah disubmit.');
        }

        $record->recalculateTotal();
        $totalNominal = (float) $record->total_nominal;

        $event = $record->tanggalPelaksanaanKegiatan;
        if (!$event) {
            throw new \RuntimeException('Data event kegiatan tidak ditemukan.');
        }

        $org = $event->programKerja?->organization;

        return DB::transaction(function () use ($record, $event, $org, $totalNominal) {
            // 1. Cek & Naikkan Plafon jika melebihi stretch limit (> 5%)
            if ($org) {
                UnitBudgetCalculationHelper::clearMemoizedCalculations();
                $baseline = (float) $org->anggaran_organization;
                if ($baseline <= 0) {
                    $baseline = UnitBudgetCalculationHelper::getDesignTotalBudget($org->id);
                }

                $limit = $baseline * 1.05;
                $currentRealTotal = UnitBudgetCalculationHelper::getRealTotalBudget($org->id);

                if (($currentRealTotal + $totalNominal) > $limit) {
                    $org->anggaran_organization = $baseline + $totalNominal;
                    $org->save();
                }
            }

            // 2. Generate baris AnggaranProgramKerja (input_phase = 'Preparation') untuk tiap rincian
            $rincianItems = $record->rincianItems()->with('itemAnggaran')->get();
            $defaultSumberDana = \App\Models\SumberDana::where('slug', '!=', 'bos')->first();

            foreach ($rincianItems as $item) {
                $apk = AnggaranProgramKerja::create([
                    'id_program_kerja' => $event->id_program_kerja,
                    'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                    'id_item_anggaran' => $item->id_item_anggaran,
                    'keterangan' => $item->keterangan ? "[Anggaran Tambahan] " . $item->keterangan : "[Anggaran Tambahan]",
                    'q1_kuantitas' => 1,
                    'q2_frekuensi' => 1,
                    'q3_volume' => 1,
                    'harga_satuan' => $item->jumlah_pengajuan,
                    'input_phase' => 'Preparation',
                    'id_sumber_dana' => $defaultSumberDana?->id,
                ]);

                $item->update(['id_anggaran_program_kerja' => $apk->id]);
            }

            // 3. Generate PengajuanPencairanAnggaran reguler (status: DIAJUKAN_KE_FINANCE untuk approval Finance & Group Cek)
            $pencairan = PengajuanPencairanAnggaran::create([
                'id_tanggal_pelaksanaan_kegiatan' => $record->id_tanggal_pelaksanaan_kegiatan,
                'id_tgl_frekuensi' => $record->id_tgl_frekuensi,
                'keterangan_kebutuhan_anggaran' => "[Anggaran Tambahan] " . ($record->keterangan_kebutuhan ?? ''),
                'tanggal_dibutuhkan' => $record->tanggal_dibutuhkan,
                'jenis_pencairan_anggaran' => $record->jenis_pencairan_anggaran,
                'total_pencairan' => $totalNominal,
                'submitted_at' => $record->submitted_at ?? now(),
                'approved_at' => null,
                'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
            ]);

            // 4. Generate RincianItemPencairanAnggaran yang menautkan pencairan ke AnggaranProgramKerja baru
            foreach ($rincianItems->fresh() as $item) {
                RincianItemPencairanAnggaran::create([
                    'id_pencairan_anggaran' => $pencairan->id,
                    'id_anggaran' => $item->id_anggaran_program_kerja,
                    'keterangan' => $item->keterangan,
                    'jumlah_pengajuan' => $item->jumlah_pengajuan,
                ]);
            }

            // 5. Jika Transfer, buatkan entri IfJenisPengajuanPencairanAnggaranIsTransfer
            if (in_array($record->jenis_pencairan_anggaran, ['Transfer Langsung', 'Transfer PIC'], true)) {
                $transferInfo = $record->transferInfo;
                if ($transferInfo) {
                    IfJenisPengajuanPencairanAnggaranIsTransfer::create([
                        'id_pencairan_anggaran' => $pencairan->id,
                        'nama_bank' => $transferInfo->nama_bank,
                        'atas_nama' => $transferInfo->atas_nama,
                        'no_rekening' => $transferInfo->no_rekening,
                        'invoice_pembayaran' => $transferInfo->invoice_pembayaran,
                    ]);
                }
            }

            // 6. Update record PengajuanAnggaranTambahan
            $record->update([
                'status_approval' => StatusApprovalAnggaranTambahan::DIAPPROVE_EXECUTIVE_DIRECTOR,
                'approved_ed_at' => now(),
                'id_pengajuan_pencairan_anggaran' => $pencairan->id,
            ]);

            // 7. Bersihkan cache
            if ($org) {
                CacheStd::clearProgramKerjaCache((int) $org->id);
            }
            SisaBudgetHelper::clearRuntimeCache();
            self::clearNotificationCache();

            return $pencairan;
        });
    }

    /**
     * Bersihkan cache notifikasi terpusat.
     */
    public static function clearNotificationCache(): void
    {
        CacheStd::updateVersionKey('event_status_notification_revision');
    }
}
