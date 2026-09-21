<?php

namespace App\Utils\Honor;

use App\Models\Employee;
use Illuminate\Support\Collection;

class CoachNameParser
{
    /**
     * Bersihkan nama pelatih dari embel-embel tim, vendor, atau keterangan dalam kurung/strip.
     * Contoh:
     * - "Bela Ardianti Simbolon - Tim Inovia Kosasih" -> "Bela Ardianti Simbolon"
     * - "Maria Ika Anggraini - Tim Inovia Kosasih"   -> "Maria Ika Anggraini"
     * - "Budi Santoso (Pelatih Basket)"             -> "Budi Santoso"
     */
    public static function clean(?string $rawName): string
    {
        if ($rawName === null || trim($rawName) === '') {
            return '';
        }

        $trimmed = trim($rawName);

        // Pisahkan berdasarkan tanda strip/dash dengan spasi ( - , – , — ) atau tanda kurung buka
        $parts = preg_split('/\s*[-–—]\s*|\s*\(/u', $trimmed);

        $clean = trim($parts[0] ?? $trimmed);

        if ($clean === '-' || $clean === '–' || $clean === '—' || strcasecmp($clean, 'Pelatih') === 0) {
            return '';
        }

        return $clean !== '' ? $clean : '';
    }

    /**
     * Periksa apakah nama pelatih valid (bukan null, kosong, strip '-', atau placeholder generik).
     */
    public static function isValidCoachName(?string $rawName): bool
    {
        if (blank($rawName)) {
            return false;
        }

        $trimmed = trim($rawName);
        if ($trimmed === '' || $trimmed === '-' || $trimmed === '–' || $trimmed === '—' || strcasecmp($trimmed, 'Pelatih') === 0 || strcasecmp($trimmed, 'Guru/Pelatih') === 0) {
            return false;
        }

        return true;
    }

    /**
     * Ekstrak nama afiliasi / tim / vendor dari nama mentah jika ada.
     * Contoh:
     * - "Bela Ardianti Simbolon - Tim Inovia Kosasih" -> "Tim Inovia Kosasih"
     */
    public static function extractAffiliation(?string $rawName): ?string
    {
        if ($rawName === null || trim($rawName) === '') {
            return null;
        }

        $trimmed = trim($rawName);

        if (preg_match('/\s*[-–—]\s*(.+)$/u', $trimmed, $matches)) {
            $affiliation = trim($matches[1]);
            // Hilangkan tanda kurung tutup jika ada
            $affiliation = rtrim($affiliation, ')');
            return filled($affiliation) ? $affiliation : null;
        }

        if (preg_match('/\(([^)]+)\)/u', $trimmed, $matches)) {
            $affiliation = trim($matches[1]);
            return filled($affiliation) ? $affiliation : null;
        }

        return null;
    }

    /**
     * Cari kecocokan Employee secara aman dan ketat.
     * Mencegah false-positive di mana nama tim vendor (seperti "Inovia Kosasih")
     * membajak pelatih individu (seperti "Maria Ika Anggraini").
     *
     * @param Collection<int, Employee> $allEmployees
     */
    public static function findEmployee(Collection $allEmployees, ?string $rawName, ?string $pelatihId = null): ?Employee
    {
        if (blank($rawName) && blank($pelatihId)) {
            return null;
        }

        // 1. Prioritaskan kecocokan ID pelatih jika disediakan dari API
        if (filled($pelatihId)) {
            $byEmpId = $allEmployees->first(function ($e) use ($pelatihId) {
                return !empty($e->employee_id) && (string) $e->employee_id === (string) $pelatihId;
            });
            if ($byEmpId) {
                return $byEmpId;
            }
        }

        if (blank($rawName)) {
            return null;
        }

        $cleanName = self::clean($rawName);
        $cleanUpper = mb_strtoupper($cleanName, 'UTF-8');
        $rawUpper = mb_strtoupper(trim($rawName), 'UTF-8');

        // 2. Exact match (case-insensitive) terhadap nama bersih pelatih
        $exactClean = $allEmployees->first(function ($e) use ($cleanUpper) {
            return mb_strtoupper(trim($e->nama ?? ''), 'UTF-8') === $cleanUpper;
        });
        if ($exactClean) {
            return $exactClean;
        }

        // 3. Exact match (case-insensitive) terhadap raw name
        $exactRaw = $allEmployees->first(function ($e) use ($rawUpper) {
            return mb_strtoupper(trim($e->nama ?? ''), 'UTF-8') === $rawUpper;
        });
        if ($exactRaw) {
            return $exactRaw;
        }

        // 4. Substring match HANYA terhadap $cleanName (bukan $rawName yang membawa nama tim/vendor)
        // Dan minimal panjang nama adalah 4 karakter untuk menghindari false-positive singkatan
        if (mb_strlen($cleanName) >= 4) {
            $substringMatch = $allEmployees->first(function ($e) use ($cleanName) {
                $eNama = trim($e->nama ?? '');
                if (mb_strlen($eNama) < 4) {
                    return false;
                }
                return stripos($eNama, $cleanName) !== false || stripos($cleanName, $eNama) !== false;
            });

            if ($substringMatch) {
                return $substringMatch;
            }
        }

        return null;
    }
}
