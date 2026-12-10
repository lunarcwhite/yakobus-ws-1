<?php

namespace App\Console\Commands;

use App\Enums\StatusApproval;
use App\Models\ApprovalProjectReport;
use App\Utils\Budget\LpjBudgetHelper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RollbackIncompleteProjectReportSubmitsCommand extends Command
{
    protected $signature = 'project-report:rollback-incomplete-lpj-submits
                            {--execute : Jalankan rollback (hapus approval). Tanpa flag ini hanya dry-run}
                            {--id= : Batasi ke satu ID Program Kerja}
                            {--csv= : Path file CSV untuk daftar kandidat dan hasil}';

    protected $description = 'Rollback submit Project Report yang gate LPJ approved penuhnya belum lengkap menjadi belum submit (dry-run secara default)';

    private const ELIGIBLE_STATUSES = [
        StatusApproval::PENDING,
        StatusApproval::DIAJUKAN,
        StatusApproval::DIAPPROVE_KEPALA_UNIT,
        StatusApproval::DIAJUKAN_KE_PLH,
        StatusApproval::DIAPPROVE_PLH,
    ];

    private const REJECTED_STATUSES = [
        StatusApproval::DIREJECT_KEPALA_UNIT,
        StatusApproval::DIREJECT_PLH,
    ];

    public function handle(): int
    {
        $execute = (bool) $this->option('execute');
        $onlyId = $this->option('id');
        $csvPath = $this->option('csv');

        $this->info('Rollback submit Project Report dengan gate LPJ belum lengkap');
        $this->warn($execute
            ? 'Mode: EXECUTE. Record approval yang memenuhi syarat akan dihapus.'
            : 'Mode: DRY-RUN. Tidak ada perubahan database. Tambahkan --execute untuk menjalankan rollback.');

        $query = ApprovalProjectReport::query()
            ->where('status_report', 1)
            ->with(['programKerja.organization'])
            ->orderBy('id_program_kerja');

        if ($onlyId !== null && $onlyId !== '') {
            $query->where('id_program_kerja', (int) $onlyId);
        }

        $rows = [];
        $counts = [
            'rollback' => 0,
            'rollback_final_approved' => 0,
            'skipped_complete' => 0,
            'skipped_rejected' => 0,
            'executed' => 0,
            'skipped_changed' => 0,
        ];

        foreach ($query->get() as $approval) {
            $programKerja = $approval->programKerja;
            if (! $programKerja) {
                continue;
            }

            $gate = LpjBudgetHelper::evaluateProgramKerjaLpjCompletion($programKerja);
            $status = $approval->status_approved;

            if (in_array($status, self::REJECTED_STATUSES, true)) {
                $kategori = 'SKIP_REJECTED';
                $counts['skipped_rejected']++;
            } elseif ($gate['complete']) {
                $kategori = 'SKIP_COMPLETE';
                $counts['skipped_complete']++;
            } else {
                $kategori = 'ROLLBACK';
                $counts['rollback']++;
                if ($status === StatusApproval::DIAPPROVE_PLH) {
                    $counts['rollback_final_approved']++;
                }
            }

            $hasil = '-';
            if ($execute && $kategori === 'ROLLBACK') {
                $hasil = $this->rollbackOne($approval->id, $counts) ? 'DELETED' : 'SKIPPED_CHANGED';
            }

            $rows[] = [
                'id_program_kerja' => $programKerja->id,
                'nama_project' => $programKerja->nama_program_kerja,
                'unit' => $programKerja->organization?->nama_organization,
                'status_lama' => $status?->getLabel(),
                'stamp_diajukan' => $approval->stamp_waktu_diajukan,
                'total_lpj' => $gate['total'],
                'approved_lpj' => $gate['approved'],
                'pending_lpj' => $gate['total'] - $gate['approved'],
                'kategori' => $kategori,
                'hasil' => $hasil,
            ];
        }

        $anomalyCount = ApprovalProjectReport::query()
            ->where('status_report', 0)
            ->whereIn('status_approved', StatusApproval::values(self::ELIGIBLE_STATUSES))
            ->when($onlyId !== null && $onlyId !== '', fn ($q) => $q->where('id_program_kerja', (int) $onlyId))
            ->count();

        $rollbackRows = array_values(array_filter($rows, fn ($row) => $row['kategori'] === 'ROLLBACK'));

        if ($rollbackRows !== []) {
            $this->table(
                ['ID Proker', 'Project', 'Unit', 'Status Lama', 'Total LPJ', 'Approved', 'Pending', 'Hasil'],
                array_map(fn ($row) => [
                    $row['id_program_kerja'],
                    $row['nama_project'],
                    $row['unit'],
                    $row['status_lama'],
                    $row['total_lpj'],
                    $row['approved_lpj'],
                    $row['pending_lpj'],
                    $row['hasil'],
                ], $rollbackRows)
            );
        } else {
            $this->info('Tidak ada Project Report submitted dengan gate LPJ tidak lengkap.');
        }

        $this->line('Ringkasan:');
        $this->line("- Kandidat rollback: {$counts['rollback']} (termasuk final approved: {$counts['rollback_final_approved']})");
        $this->line("- Dilewati karena gate lengkap: {$counts['skipped_complete']}");
        $this->line("- Dilewati karena rejected (catatan dipertahankan): {$counts['skipped_rejected']}");
        $this->line("- Anomali status_report=0 berstatus submitted-ish (hanya laporan): {$anomalyCount}");

        if ($execute) {
            $this->line("- Terhapus: {$counts['executed']}");
            $this->line("- Dilewati karena berubah saat eksekusi: {$counts['skipped_changed']}");
        }

        if ($csvPath) {
            $this->writeCsv($csvPath, $rows);
            $this->info("CSV ditulis ke: {$csvPath}");
        }

        return self::SUCCESS;
    }

    private function rollbackOne(int $approvalId, array &$counts): bool
    {
        return DB::transaction(function () use ($approvalId, &$counts) {
            $approval = ApprovalProjectReport::query()
                ->whereKey($approvalId)
                ->lockForUpdate()
                ->first();

            if (! $approval || ! in_array($approval->status_approved, self::ELIGIBLE_STATUSES, true)) {
                $counts['skipped_changed']++;

                return false;
            }

            $programKerja = $approval->programKerja;
            if (! $programKerja) {
                $counts['skipped_changed']++;

                return false;
            }

            $gate = LpjBudgetHelper::evaluateProgramKerjaLpjCompletion($programKerja);
            if ($gate['complete']) {
                $counts['skipped_changed']++;

                return false;
            }

            $approval->delete();
            $counts['executed']++;

            return true;
        });
    }

    private function writeCsv(string $path, array $rows): void
    {
        $directory = dirname($path);
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $handle = fopen($path, 'w');
        fputcsv($handle, ['id_program_kerja', 'nama_project', 'unit', 'status_lama', 'stamp_diajukan', 'total_lpj', 'approved_lpj', 'pending_lpj', 'kategori', 'hasil']);
        foreach ($rows as $row) {
            fputcsv($handle, [
                $row['id_program_kerja'],
                $row['nama_project'],
                $row['unit'],
                $row['status_lama'],
                $row['stamp_diajukan'],
                $row['total_lpj'],
                $row['approved_lpj'],
                $row['pending_lpj'],
                $row['kategori'],
                $row['hasil'],
            ]);
        }
        fclose($handle);
    }
}
