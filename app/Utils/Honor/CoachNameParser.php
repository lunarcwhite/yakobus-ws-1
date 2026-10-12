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
     * Normalisasi nama orang untuk perbandingan fleksibel:
     * Menghapus gelar akademik/profesi umum dan tanda baca.
     */
    public static function normalizePersonName(?string $name): string
    {
        if ($name === null || trim($name) === '') {
            return '';
        }

        $upper = mb_strtoupper(trim($name), 'UTF-8');
        $clean = preg_replace('/[.,\(\)]+/u', ' ', $upper);

        $titles = [
            'DRA', 'DRS', 'DR', 'PROF', 'IR', 'ST',
            'S PD', 'SPD', 'S E', 'SE', 'S H', 'SH',
            'S KOM', 'SKOM', 'S SI', 'SSI', 'S SOS', 'SSOS', 'S SN', 'SSN',
            'M PD', 'MPD', 'M M', 'MM', 'M KOM', 'MKOM', 'M SI', 'MSI',
        ];

        $words = array_values(array_filter(explode(' ', (string) $clean)));
        $filtered = array_filter($words, function ($w) use ($titles) {
            return !in_array($w, $titles, true);
        });

        return implode(' ', $filtered);
    }

    /**
     * Cari kecocokan Employee secara aman dan ketat.
     * Mencegah false-positive di mana nama tim vendor (seperti "Inovia Kosasih")
     * atau substring antar-kata (seperti "Icha" pada "Richard") membajak pegawai lain.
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

        // 4. Title-normalized match (case-insensitive tanpa gelar umum & tanda baca)
        $cleanNorm = self::normalizePersonName($cleanName);
        if ($cleanNorm !== '') {
            $normMatch = $allEmployees->first(function ($e) use ($cleanNorm) {
                return self::normalizePersonName($e->nama ?? '') === $cleanNorm;
            });
            if ($normMatch) {
                return $normMatch;
            }
        }

        // 5. Multi-word token boundary match:
        // HANYA jika clean name terdiri dari minimal 2 kata signifikan (masing-masing >= 3 karakter).
        // Seluruh kata pada clean name harus ada sebagai kata utuh (whole word) pada nama pegawai.
        // DILARANG melakukan substring parsial dalam satu kata (seperti 'ICHA' pada 'RICHARD').
        $cleanWords = array_values(array_filter(explode(' ', $cleanNorm), fn($w) => mb_strlen($w) >= 3));
        if (count($cleanWords) >= 2) {
            $tokenMatch = $allEmployees->first(function ($e) use ($cleanWords) {
                $eNorm = self::normalizePersonName($e->nama ?? '');
                $eWords = array_values(array_filter(explode(' ', $eNorm), fn($w) => mb_strlen($w) >= 3));
                if (count($eWords) < count($cleanWords)) {
                    return false;
                }
                foreach ($cleanWords as $cw) {
                    if (!in_array($cw, $eWords, true)) {
                        return false;
                    }
                }
                return true;
            });

            if ($tokenMatch) {
                return $tokenMatch;
            }
        }

        return null;
    }
}
