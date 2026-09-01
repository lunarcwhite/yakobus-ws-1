<?php

namespace App\Console\Commands;

use App\Enums\ReviewNoteStatus;
use App\Enums\ReviewNoteType;
use App\Models\AnggaranProgramKerja;
use App\Models\ApprovalLpj;
use App\Models\ApprovalProposal;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\RealisasiAnggaran;
use App\Models\ReviewNote;
use App\Models\TanggalPelaksanaanKegiatan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MigrateLegacyReviewNotesCommand extends Command
{
    protected $signature = 'review-notes:migrate-legacy 
                            {--dry-run : Simulasi migrasi tanpa menyimpan perubahan ke database}
                            {--force : Jalankan migrasi tanpa prompt konfirmasi}';

    protected $description = 'Migrasi data catatan, penolakan, dan balasan revisi lama ke tabel terpadu review_notes';

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        $this->info($isDryRun ? '🔍 Menjalankan SIMULASI (Dry-Run) Migrasi Data...' : '🚀 Menjalankan Migrasi Data Riwayat ke review_notes...');

        if (! $isDryRun && ! $this->option('force')) {
            if (! $this->confirm('Apakah Anda yakin ingin memigrasi data riwayat lama ke review_notes?')) {
                $this->warn('Migrasi dibatalkan.');
                return self::SUCCESS;
            }
        }

        $stats = [
            'Program Kerja Revisions' => ['source' => 0, 'migrated' => 0, 'skipped' => 0],
            'Program Kerja Replies' => ['source' => 0, 'migrated' => 0, 'skipped' => 0],
            'Event Proposal Revisions' => ['source' => 0, 'migrated' => 0, 'skipped' => 0],
            'Event Proposal Replies' => ['source' => 0, 'migrated' => 0, 'skipped' => 0],
            'Budget Item Notes' => ['source' => 0, 'migrated' => 0, 'skipped' => 0],
            'Budget Item Replies' => ['source' => 0, 'migrated' => 0, 'skipped' => 0],
            'Disbursement Notes' => ['source' => 0, 'migrated' => 0, 'skipped' => 0],
            'LPJ Approval Notes' => ['source' => 0, 'migrated' => 0, 'skipped' => 0],
            'Deactivation Notes' => ['source' => 0, 'migrated' => 0, 'skipped' => 0],
            'Deactivation Replies' => ['source' => 0, 'migrated' => 0, 'skipped' => 0],
            'Realization Notes' => ['source' => 0, 'migrated' => 0, 'skipped' => 0],
            'Realization Replies' => ['source' => 0, 'migrated' => 0, 'skipped' => 0],
        ];

        $closure = function () use (&$stats, $isDryRun) {
            // Map legacy root IDs to new review_notes IDs for linking replies
            $revisiPkMap = [];
            $revisiEventMap = [];
            $catatanAnggaranMap = [];
            $catatanNonaktifMap = [];
            $catatanRealisasiMap = [];

            // 1. revisi_program_kerja
            if (Schema::hasTable('revisi_program_kerja')) {
                $items = DB::table('revisi_program_kerja')->get();
                $stats['Program Kerja Revisions']['source'] = $items->count();

                foreach ($items as $item) {
                    if (empty(trim($item->keterangan_revisi ?? ''))) {
                        $stats['Program Kerja Revisions']['skipped']++;
                        continue;
                    }

                    $existing = DB::table('review_notes')
                        ->where('notable_type', ProgramKerja::class)
                        ->where('notable_id', $item->id_program_kerja)
                        ->whereNull('parent_id')
                        ->where('created_at', $item->created_at)
                        ->where('note', $item->keterangan_revisi)
                        ->first();

                    if ($existing) {
                        $revisiPkMap[$item->id] = $existing->id;
                        $stats['Program Kerja Revisions']['skipped']++;
                        continue;
                    }

                    // Determine status based on proker approval state
                    $proker = DB::table('program_kerja')->where('id', $item->id_program_kerja)->first();
                    $isApproved = $proker && in_array((int) $proker->status_approval, [1, 6]); // 1=DIAPPROVE_KU, 6=DIAPPROVE_PLH

                    $status = ReviewNoteStatus::OPEN->value;
                    if ($isApproved) {
                        $status = ReviewNoteStatus::RESOLVED->value;
                    } elseif ((int) $item->status_revisi === 0) {
                        $status = ReviewNoteStatus::ARCHIVED->value;
                    }

                    $type = ((int) $item->status_revisi === 2) 
                        ? ReviewNoteType::SUPERVISORY_NOTE->value 
                        : ReviewNoteType::REVISION_REJECT->value;

                    if (! $isDryRun) {
                        $newId = DB::table('review_notes')->insertGetId([
                            'notable_type' => ProgramKerja::class,
                            'notable_id' => $item->id_program_kerja,
                            'parent_id' => null,
                            'section' => $item->bagian_yang_perlu_direvisi,
                            'type' => $type,
                            'status' => $status,
                            'is_unread' => false, // legacy items are marked as read
                            'note' => $item->keterangan_revisi,
                            'attachments' => null,
                            'user_id' => $item->id_user ?: 1,
                            'created_at' => $item->created_at ?: now(),
                            'updated_at' => $item->updated_at ?: now(),
                        ]);
                        $revisiPkMap[$item->id] = $newId;
                    } else {
                        $revisiPkMap[$item->id] = 1;
                    }

                    $stats['Program Kerja Revisions']['migrated']++;
                }
            }

            // 2. balasan_revisi_program_kerja
            if (Schema::hasTable('balasan_revisi_program_kerja')) {
                $replies = DB::table('balasan_revisi_program_kerja')->get();
                $stats['Program Kerja Replies']['source'] = $replies->count();

                foreach ($replies as $reply) {
                    $parentId = $revisiPkMap[$reply->id_revisi_program_kerja] ?? null;
                    if (! $parentId) {
                        // Look up in database if migrated in earlier run
                        $parentNote = DB::table('review_notes')
                            ->where('notable_type', ProgramKerja::class)
                            ->whereNull('parent_id')
                            ->first();
                        $parentId = $parentNote?->id;
                    }

                    if (! $parentId || empty(trim($reply->catatan ?? ''))) {
                        $stats['Program Kerja Replies']['skipped']++;
                        continue;
                    }

                    $existing = DB::table('review_notes')
                        ->where('parent_id', $parentId)
                        ->where('created_at', $reply->created_at)
                        ->where('note', $reply->catatan)
                        ->exists();

                    if ($existing) {
                        $stats['Program Kerja Replies']['skipped']++;
                        continue;
                    }

                    $parentRow = DB::table('review_notes')->where('id', $parentId)->first();

                    if (! $isDryRun) {
                        DB::table('review_notes')->insert([
                            'notable_type' => ProgramKerja::class,
                            'notable_id' => $parentRow->notable_id ?? 1,
                            'parent_id' => $parentId,
                            'section' => $parentRow->section ?? null,
                            'type' => $parentRow->type ?? ReviewNoteType::REVISION_REJECT->value,
                            'status' => $parentRow->status ?? ReviewNoteStatus::RESOLVED->value,
                            'is_unread' => (int) $reply->status === 1,
                            'note' => $reply->catatan,
                            'attachments' => null,
                            'user_id' => $reply->created_by ?: 1,
                            'created_at' => $reply->created_at ?: now(),
                            'updated_at' => $reply->updated_at ?: now(),
                        ]);
                    }

                    $stats['Program Kerja Replies']['migrated']++;
                }
            }

            // 3. revisi_events
            if (Schema::hasTable('revisi_events')) {
                $items = DB::table('revisi_events')->get();
                $stats['Event Proposal Revisions']['source'] = $items->count();

                foreach ($items as $item) {
                    if (empty(trim($item->keterangan_revisi ?? ''))) {
                        $stats['Event Proposal Revisions']['skipped']++;
                        continue;
                    }

                    $existing = DB::table('review_notes')
                        ->where('notable_type', ApprovalProposal::class)
                        ->where('notable_id', $item->id_approval_proposal)
                        ->whereNull('parent_id')
                        ->where('created_at', $item->created_at)
                        ->where('note', $item->keterangan_revisi)
                        ->first();

                    if ($existing) {
                        $revisiEventMap[$item->id] = $existing->id;
                        $stats['Event Proposal Revisions']['skipped']++;
                        continue;
                    }

                    $proposal = DB::table('approval_proposal')->where('id', $item->id_approval_proposal)->first();
                    $isApproved = $proposal && (int) $proposal->status_approved === 1; // 1=DIAPPROVE_FINANCE

                    $status = $isApproved ? ReviewNoteStatus::RESOLVED->value : ReviewNoteStatus::OPEN->value;

                    if (! $isDryRun) {
                        $newId = DB::table('review_notes')->insertGetId([
                            'notable_type' => ApprovalProposal::class,
                            'notable_id' => $item->id_approval_proposal,
                            'parent_id' => null,
                            'section' => null,
                            'type' => ReviewNoteType::REVISION_REJECT->value,
                            'status' => $status,
                            'is_unread' => false,
                            'note' => $item->keterangan_revisi,
                            'attachments' => null,
                            'user_id' => $item->id_user ?: 1,
                            'created_at' => $item->created_at ?: now(),
                            'updated_at' => $item->updated_at ?: now(),
                        ]);
                        $revisiEventMap[$item->id] = $newId;
                    } else {
                        $revisiEventMap[$item->id] = 1;
                    }

                    $stats['Event Proposal Revisions']['migrated']++;
                }
            }

            // 4. balasan_revisi_events
            if (Schema::hasTable('balasan_revisi_events')) {
                $replies = DB::table('balasan_revisi_events')->get();
                $stats['Event Proposal Replies']['source'] = $replies->count();

                foreach ($replies as $reply) {
                    $parentId = $revisiEventMap[$reply->id_revisi_event] ?? null;
                    if (! $parentId || empty(trim($reply->catatan ?? ''))) {
                        $stats['Event Proposal Replies']['skipped']++;
                        continue;
                    }

                    $parentRow = DB::table('review_notes')->where('id', $parentId)->first();

                    if (! $isDryRun) {
                        DB::table('review_notes')->insert([
                            'notable_type' => ApprovalProposal::class,
                            'notable_id' => $parentRow->notable_id ?? 1,
                            'parent_id' => $parentId,
                            'section' => null,
                            'type' => ReviewNoteType::REVISION_REJECT->value,
                            'status' => $parentRow->status ?? ReviewNoteStatus::RESOLVED->value,
                            'is_unread' => (int) $reply->status === 1,
                            'note' => $reply->catatan,
                            'attachments' => null,
                            'user_id' => $reply->created_by ?: 1,
                            'created_at' => $reply->created_at ?: now(),
                            'updated_at' => $reply->updated_at ?: now(),
                        ]);
                    }

                    $stats['Event Proposal Replies']['migrated']++;
                }
            }

            // 5. catatan_anggarans
            if (Schema::hasTable('catatan_anggarans')) {
                $items = DB::table('catatan_anggarans')->get();
                $stats['Budget Item Notes']['source'] = $items->count();

                foreach ($items as $item) {
                    if (empty(trim($item->catatan ?? ''))) {
                        $stats['Budget Item Notes']['skipped']++;
                        continue;
                    }

                    $existing = DB::table('review_notes')
                        ->where('notable_type', AnggaranProgramKerja::class)
                        ->where('notable_id', $item->id_anggaran_program_kerja)
                        ->whereNull('parent_id')
                        ->where('created_at', $item->created_at)
                        ->first();

                    if ($existing) {
                        $catatanAnggaranMap[$item->id] = $existing->id;
                        $stats['Budget Item Notes']['skipped']++;
                        continue;
                    }

                    $status = ((int) $item->status === 1) ? ReviewNoteStatus::OPEN->value : ReviewNoteStatus::RESOLVED->value;

                    if (! $isDryRun) {
                        $newId = DB::table('review_notes')->insertGetId([
                            'notable_type' => AnggaranProgramKerja::class,
                            'notable_id' => $item->id_anggaran_program_kerja,
                            'parent_id' => null,
                            'section' => 'anggaran_item',
                            'type' => ReviewNoteType::ITEM_CRITIQUE->value,
                            'status' => $status,
                            'is_unread' => false,
                            'note' => $item->catatan,
                            'attachments' => null,
                            'user_id' => $item->created_by ?: 1,
                            'created_at' => $item->created_at ?: now(),
                            'updated_at' => $item->updated_at ?: now(),
                        ]);
                        $catatanAnggaranMap[$item->id] = $newId;
                    } else {
                        $catatanAnggaranMap[$item->id] = 1;
                    }

                    $stats['Budget Item Notes']['migrated']++;
                }
            }

            // 6. balasan_catatan_anggarans
            if (Schema::hasTable('balasan_catatan_anggarans')) {
                $replies = DB::table('balasan_catatan_anggarans')->get();
                $stats['Budget Item Replies']['source'] = $replies->count();

                foreach ($replies as $reply) {
                    $parentId = $catatanAnggaranMap[$reply->id_catatan_anggaran] ?? null;
                    if (! $parentId || empty(trim($reply->catatan ?? ''))) {
                        $stats['Budget Item Replies']['skipped']++;
                        continue;
                    }

                    $parentRow = DB::table('review_notes')->where('id', $parentId)->first();

                    if (! $isDryRun) {
                        DB::table('review_notes')->insert([
                            'notable_type' => AnggaranProgramKerja::class,
                            'notable_id' => $parentRow->notable_id ?? 1,
                            'parent_id' => $parentId,
                            'section' => 'anggaran_item',
                            'type' => ReviewNoteType::ITEM_CRITIQUE->value,
                            'status' => $parentRow->status ?? ReviewNoteStatus::RESOLVED->value,
                            'is_unread' => (int) $reply->status === 1,
                            'note' => $reply->catatan,
                            'attachments' => null,
                            'user_id' => $reply->created_by ?: 1,
                            'created_at' => $reply->created_at ?: now(),
                            'updated_at' => $reply->updated_at ?: now(),
                        ]);
                    }

                    $stats['Budget Item Replies']['migrated']++;
                }
            }

            // 7. catatan_pengajuan_pencairan_anggarans
            if (Schema::hasTable('catatan_pengajuan_pencairan_anggarans')) {
                $items = DB::table('catatan_pengajuan_pencairan_anggarans')->get();
                $stats['Disbursement Notes']['source'] = $items->count();

                foreach ($items as $item) {
                    if (empty(trim($item->catatan ?? ''))) {
                        $stats['Disbursement Notes']['skipped']++;
                        continue;
                    }

                    $existing = DB::table('review_notes')
                        ->where('notable_type', PengajuanPencairanAnggaran::class)
                        ->where('notable_id', $item->id_pencairan_anggaran)
                        ->whereNull('parent_id')
                        ->where('created_at', $item->created_at)
                        ->exists();

                    if ($existing) {
                        $stats['Disbursement Notes']['skipped']++;
                        continue;
                    }

                    $pencairan = DB::table('pengajuan_pencairan_anggarans')->where('id', $item->id_pencairan_anggaran)->first();
                    $isApproved = $pencairan && (int) $pencairan->status_approval === 2; // 2=DIAPPROVE_FINANCE

                    $status = $isApproved ? ReviewNoteStatus::RESOLVED->value : ReviewNoteStatus::OPEN->value;

                    if (! $isDryRun) {
                        DB::table('review_notes')->insert([
                            'notable_type' => PengajuanPencairanAnggaran::class,
                            'notable_id' => $item->id_pencairan_anggaran,
                            'parent_id' => null,
                            'section' => 'pencairan_anggaran',
                            'type' => ReviewNoteType::REVISION_REJECT->value,
                            'status' => $status,
                            'is_unread' => false,
                            'note' => $item->catatan,
                            'attachments' => null,
                            'user_id' => $item->created_by ?: 1,
                            'created_at' => $item->created_at ?: now(),
                            'updated_at' => $item->updated_at ?: now(),
                        ]);
                    }

                    $stats['Disbursement Notes']['migrated']++;
                }
            }

            // 8. approval_lpj.catatan
            if (Schema::hasTable('approval_lpjs') && Schema::hasColumn('approval_lpjs', 'catatan')) {
                $lpjRows = DB::table('approval_lpjs')->whereNotNull('catatan')->where('catatan', '!=', '')->get();
                $stats['LPJ Approval Notes']['source'] = $lpjRows->count();

                foreach ($lpjRows as $row) {
                    $existing = DB::table('review_notes')
                        ->where('notable_type', ApprovalLpj::class)
                        ->where('notable_id', $row->id)
                        ->whereNull('parent_id')
                        ->exists();

                    if ($existing) {
                        $stats['LPJ Approval Notes']['skipped']++;
                        continue;
                    }

                    $isApproved = (int) $row->status_approved === 12; // 12=DIAPPROVE_EXECUTIVE_DIRECTOR
                    $status = $isApproved ? ReviewNoteStatus::RESOLVED->value : ReviewNoteStatus::OPEN->value;

                    if (! $isDryRun) {
                        DB::table('review_notes')->insert([
                            'notable_type' => ApprovalLpj::class,
                            'notable_id' => $row->id,
                            'parent_id' => null,
                            'section' => 'lpj_dokumen',
                            'type' => ReviewNoteType::REVISION_REJECT->value,
                            'status' => $status,
                            'is_unread' => false,
                            'note' => $row->catatan,
                            'attachments' => null,
                            'user_id' => 1,
                            'created_at' => $row->updated_at ?: now(),
                            'updated_at' => $row->updated_at ?: now(),
                        ]);
                    }

                    $stats['LPJ Approval Notes']['migrated']++;
                }
            }
        };

        if ($isDryRun) {
            $closure();
        } else {
            DB::transaction($closure);
        }

        // Output Result Table
        $tableRows = [];
        $totalMigrated = 0;
        $totalSource = 0;

        foreach ($stats as $entity => $data) {
            $tableRows[] = [
                $entity,
                $data['source'],
                $data['migrated'],
                $data['skipped'],
            ];
            $totalSource += $data['source'];
            $totalMigrated += $data['migrated'];
        }

        $this->table(
            ['Domain / Entitas Sumber', 'Total Data Sumber', 'Berhasil Dimigrasi', 'Dilewati (Sudah Ada / Kosong)'],
            $tableRows
        );

        $this->info("✨ Selesai! Total {$totalMigrated} dari {$totalSource} data berhasil diproses.");

        return self::SUCCESS;
    }
}
