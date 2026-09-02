<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('output_kunci_frekuensi_kegiatans', function (Blueprint $table) {
            $table->unsignedBigInteger('id_output_outcome')->nullable()->after('id_tgl_frekuensi');
            $table->foreign('id_output_outcome')
                ->references('id')
                ->on('output_outcome')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        // Backfill data existing di production
        $records = DB::table('output_kunci_frekuensi_kegiatans')
            ->whereNull('id_output_outcome')
            ->whereNotNull('id_tgl_frekuensi')
            ->get();

        if ($records->isNotEmpty()) {
            $grouped = $records->groupBy('id_tgl_frekuensi');
            foreach ($grouped as $idTglFrekuensi => $items) {
                $freq = DB::table('tanggal_frekuensi_pelaksanaan_projects')->where('id', $idTglFrekuensi)->first();
                if (!$freq || empty($freq->id_tanggal_pelaksanaan_kegiatan)) {
                    continue;
                }

                $targetOutputs = DB::table('kegiatan_output_kuncis')
                    ->join('output_outcome', 'kegiatan_output_kuncis.id_output_outcome', '=', 'output_outcome.id')
                    ->where('kegiatan_output_kuncis.id_tgl_event', $freq->id_tanggal_pelaksanaan_kegiatan)
                    ->select('kegiatan_output_kuncis.id_output_outcome', 'output_outcome.target', 'output_outcome.output_outcome')
                    ->get();

                if ($targetOutputs->isEmpty()) {
                    continue;
                }

                $assignedTargetIds = [];

                foreach ($items as $actual) {
                    $matchedTargetId = null;

                    // 1. Exact string match
                    foreach ($targetOutputs as $target) {
                        if ($actual->target === $target->target && $actual->output_kunci === $target->output_outcome) {
                            $matchedTargetId = $target->id_output_outcome;
                            break;
                        }
                    }

                    // 2. Normalized token matching if not matched exact
                    if (!$matchedTargetId) {
                        $cleanActual = preg_replace('/[^a-zA-Z0-9]/', ' ', strtolower(($actual->target ?? '') . ' ' . ($actual->output_kunci ?? '')));
                        $actualWords = array_values(array_filter(explode(' ', $cleanActual), fn($w) => strlen($w) > 1));

                        $bestScore = 0;
                        $bestTargetId = null;

                        foreach ($targetOutputs as $target) {
                            $cleanTarget = preg_replace('/[^a-zA-Z0-9]/', ' ', strtolower(($target->target ?? '') . ' ' . ($target->output_outcome ?? '')));
                            $targetWords = array_values(array_filter(explode(' ', $cleanTarget), fn($w) => strlen($w) > 1));

                            if (empty($actualWords) || empty($targetWords)) {
                                continue;
                            }

                            $intersection = array_intersect($actualWords, $targetWords);
                            $score = count($intersection) / max(count($actualWords), count($targetWords));

                            if ($score > $bestScore && $score >= 0.4) {
                                $bestScore = $score;
                                $bestTargetId = $target->id_output_outcome;
                            }
                        }

                        if ($bestTargetId) {
                            $matchedTargetId = $bestTargetId;
                        }
                    }

                    // 3. Fallback: If 1-to-1 count match and unassigned exists
                    if (!$matchedTargetId && $targetOutputs->count() === $items->count()) {
                        $unassigned = $targetOutputs->whereNotIn('id_output_outcome', $assignedTargetIds)->first();
                        if ($unassigned) {
                            $matchedTargetId = $unassigned->id_output_outcome;
                        }
                    }

                    if ($matchedTargetId) {
                        $assignedTargetIds[] = $matchedTargetId;
                        DB::table('output_kunci_frekuensi_kegiatans')
                            ->where('id', $actual->id)
                            ->update(['id_output_outcome' => $matchedTargetId]);
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('output_kunci_frekuensi_kegiatans', function (Blueprint $table) {
            $table->dropForeign(['id_output_outcome']);
            $table->dropColumn('id_output_outcome');
        });
    }
};
