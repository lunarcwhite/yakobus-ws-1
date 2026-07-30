<?php

use App\Models\NotaPenggunaanAnggaran;
use App\Models\NotaRealisasiAnggaran;
use App\Models\PenggunaanAnggaran;
use App\Models\RealisasiAnggaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add lineage columns for idempotent migration + clean rollback
        Schema::table('nota_realisasi_anggarans', function (Blueprint $table) {
            $table->unsignedBigInteger('id_nota_penggunaan_anggaran')->nullable()->after('id');
            $table->index('id_nota_penggunaan_anggaran');
        });

        Schema::table('realisasi_anggarans', function (Blueprint $table) {
            $table->unsignedBigInteger('id_penggunaan_anggaran')->nullable()->after('id');
            $table->index('id_penggunaan_anggaran');
        });

        // Unguard models to allow mass assignment of lineage columns (not in $fillable)
        Model::unguard();

        $skippedNullTgl = 0;
        $skippedNullItem = 0;
        $skippedAlreadyExists = 0;

        // 2. Migrate nota: NotaPenggunaanAnggaran → NotaRealisasiAnggaran
        NotaPenggunaanAnggaran::chunkById(500, function ($notas) {
            foreach ($notas as $oldNota) {
                DB::transaction(function () use ($oldNota) {
                    // Idempotent: skip if already migrated
                    if (NotaRealisasiAnggaran::where('id_nota_penggunaan_anggaran', $oldNota->id)->exists()) {
                        return;
                    }

                    // Copy attachment file
                    $newAttachment = null;
                    if ($oldNota->attachment && Storage::disk('public')->exists($oldNota->attachment)) {
                        $extension = pathinfo($oldNota->attachment, PATHINFO_EXTENSION);
                        $newAttachment = 'nota-attachments/' . uniqid() . '.' . $extension;
                        Storage::disk('public')->copy($oldNota->attachment, $newAttachment);
                    }

                    $newNota = NotaRealisasiAnggaran::create([
                        'id_nota_penggunaan_anggaran' => $oldNota->id,
                        'id_tanggal_frekuensi_pelaksanaan_project' => $oldNota->id_tanggal_frekuensi_pelaksanaan_project,
                        'nama_nota' => $oldNota->nama_nota,
                        'deskripsi' => $oldNota->deskripsi,
                        'attachment' => $newAttachment,
                    ]);

                    // Sync categories to realisasi pivot
                    $categoryIds = $oldNota->kategoriItemAnggaran()->pluck('kategori_item_anggaran.id')->toArray();
                    if (!empty($categoryIds)) {
                        $newNota->kategoriItemAnggaran()->sync($categoryIds);
                    }
                });
            }
        });

        // 3. Migrate penggunaan: PenggunaanAnggaran → RealisasiAnggaran
        PenggunaanAnggaran::chunkById(500, function ($penggunaans) use (&$skippedNullTgl, &$skippedNullItem, &$skippedAlreadyExists) {
            foreach ($penggunaans as $p) {
                // Idempotent: skip if already migrated
                if (RealisasiAnggaran::where('id_penggunaan_anggaran', $p->id)->exists()) {
                    $skippedAlreadyExists++;
                    continue;
                }

                // Target id_tgl_frekuensi is NOT NULL — skip rows where source FK is null
                if ($p->id_tanggal_frekuensi_pelaksanaan_project === null) {
                    $skippedNullTgl++;
                    continue;
                }

                // Target id_item_anggaran is NOT NULL (FK restrict)
                if ($p->id_item_anggaran === null) {
                    $skippedNullItem++;
                    continue;
                }

                // Resolve nota lineage
                $newNotaId = NotaRealisasiAnggaran::where('id_nota_penggunaan_anggaran', $p->id_nota_penggunaan_anggaran)
                    ->value('id');

                DB::transaction(function () use ($p, $newNotaId) {
                    // ponytail: ::create triggers booted() → auto-calculates jumlah_q1_q2_q3 & total
                    RealisasiAnggaran::create([
                        'id_penggunaan_anggaran' => $p->id,
                        'id_tgl_frekuensi' => $p->id_tanggal_frekuensi_pelaksanaan_project,
                        'id_nota_realisasi_anggaran' => $newNotaId,
                        'id_item_anggaran' => $p->id_item_anggaran,
                        'keterangan' => $p->jenis_pembayaran,
                        'q1_kuantitas' => (int) $p->kuantitas,
                        'id_satuan_kuantitas' => $p->id_satuan_kuantitas,
                        'q2_frekuensi' => (int) $p->frekuensi,
                        'id_satuan_frekuensi' => $p->id_satuan_frekuensi,
                        'q3_volume' => (int) $p->volume,
                        'id_satuan_volume' => $p->id_satuan_volume,
                        'harga_satuan' => $p->harga_satuan,
                    ]);
                });
            }
        });

        if ($skippedNullTgl > 0) {
            Log::info("Migration: skipped {$skippedNullTgl} PenggunaanAnggaran rows — id_tanggal_frekuensi_pelaksanaan_project was null.");
        }
        if ($skippedNullItem > 0) {
            Log::info("Migration: skipped {$skippedNullItem} PenggunaanAnggaran rows — id_item_anggaran was null.");
        }
        if ($skippedAlreadyExists > 0) {
            Log::info("Migration: skipped {$skippedAlreadyExists} PenggunaanAnggaran rows — already migrated (lineage matched).");
        }

        Model::reguard();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Delete only the migrated rows (identified by lineage columns)
        RealisasiAnggaran::whereNotNull('id_penggunaan_anggaran')->delete();
        NotaRealisasiAnggaran::whereNotNull('id_nota_penggunaan_anggaran')->delete();

        Schema::table('realisasi_anggarans', function (Blueprint $table) {
            $table->dropIndex(['id_penggunaan_anggaran']);
            $table->dropColumn('id_penggunaan_anggaran');
        });

        Schema::table('nota_realisasi_anggarans', function (Blueprint $table) {
            $table->dropIndex(['id_nota_penggunaan_anggaran']);
            $table->dropColumn('id_nota_penggunaan_anggaran');
        });
    }
};
