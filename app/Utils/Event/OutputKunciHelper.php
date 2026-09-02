<?php

namespace App\Utils\Event;

use App\Models\KegiatanOutputKunci;
use App\Models\OutputKunciFrekuensiKegiatan;
use Illuminate\Database\Eloquent\Model;

class OutputKunciHelper
{
    /**
     * Memeriksa apakah output kunci aktual (pada fase pelaksanaan / LPJ) cocok
     * dengan target output kunci (pada fase perencanaan).
     *
     * Tingkat verifikasi:
     * 1. ID Match (id_output_outcome)
     * 2. Exact String Match (target & output_kunci)
     * 3. Normalized Token Match (mengakomodasi perapian kata / pemindahan satuan ke target)
     */
    public static function isMatch($actual, $targetOutput): bool
    {
        if (!$actual || !$targetOutput) {
            return false;
        }

        // Tingkat 1: Pencocokan via ID Relasi (id_output_outcome)
        $actualOutcomeId = $actual->id_output_outcome ?? null;
        $targetOutcomeId = $targetOutput->id_output_outcome ?? $targetOutput->outputOutcome?->id ?? null;

        if ($actualOutcomeId && $targetOutcomeId && (int) $actualOutcomeId === (int) $targetOutcomeId) {
            return true;
        }

        $targetTarget = $targetOutput->outputOutcome?->target ?? $targetOutput->target ?? null;
        $targetOutputOutcome = $targetOutput->outputOutcome?->output_outcome ?? $targetOutput->output_kunci ?? null;

        $actualTarget = $actual->target ?? null;
        $actualOutputKunci = $actual->output_kunci ?? null;

        // Tingkat 2: Kesamaan string persis
        if ($actualTarget === $targetTarget && $actualOutputKunci === $targetOutputOutcome) {
            return true;
        }

        // Tingkat 3: Normalisasi token gabungan
        $actualTokens = self::extractTokens(($actualTarget ?? '') . ' ' . ($actualOutputKunci ?? ''));
        $targetTokens = self::extractTokens(($targetTarget ?? '') . ' ' . ($targetOutputOutcome ?? ''));

        if (empty($actualTokens) || empty($targetTokens)) {
            return false;
        }

        $intersection = array_intersect($actualTokens, $targetTokens);
        $minCount = min(count($actualTokens), count($targetTokens));

        if ($minCount === 0) {
            return false;
        }

        // Jika kesamaan token mencapai minimal 60% dari kata kunci pada teks terpendek
        $similarity = count($intersection) / $minCount;
        return $similarity >= 0.6;
    }

    /**
     * Mengecek apakah terdapat perbedaan antara output kunci perencanaan
     * dengan output kunci aktual pada frekuensi pelaksanaan/LPJ.
     */
    public static function hasDiscrepancy(Model $record): bool
    {
        $tglEventId = $record->id_tanggal_pelaksanaan_kegiatan ?? null;
        if (!$tglEventId) {
            return false;
        }

        $targetOutputs = KegiatanOutputKunci::where('id_tgl_event', $tglEventId)
            ->with('outputOutcome')
            ->get();

        $actualOutputs = $record->outputKunciFrekuensiKegiatan ?? collect();

        // Jika jumlahnya berbeda
        if ($targetOutputs->count() !== $actualOutputs->count()) {
            return true;
        }

        // Cek apakah setiap target di perencanaan memiliki padanan di pelaksanaan
        $matchedActualIds = [];

        foreach ($targetOutputs as $target) {
            if (!$target->outputOutcome) {
                continue;
            }

            $matched = $actualOutputs->first(function ($actual) use ($target, $matchedActualIds) {
                if (in_array($actual->id ?? spl_object_id($actual), $matchedActualIds, true)) {
                    return false;
                }
                return self::isMatch($actual, $target);
            });

            if (!$matched) {
                return true;
            }

            $matchedActualIds[] = $matched->id ?? spl_object_id($matched);
        }

        return false;
    }

    /**
     * Ekstraksi token kata bersih untuk perbandingan semantik/kata kunci.
     */
    public static function extractTokens(string $text): array
    {
        $clean = preg_replace('/[^a-zA-Z0-9]/', ' ', strtolower($text));
        $words = explode(' ', $clean);

        return array_values(array_filter($words, function ($w) {
            return strlen(trim($w)) > 0;
        }));
    }
}
