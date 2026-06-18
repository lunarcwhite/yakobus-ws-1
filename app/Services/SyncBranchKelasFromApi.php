<?php

namespace App\Services;

use App\Models\BranchKelas;
use App\Utils\Api\Ws4Client;
use Illuminate\Support\Facades\Log;

class SyncBranchKelasFromApi
{
    public static function execute()
    {
        try {
            // Make API request to get structural job roles
            $response = Ws4Client::get('/job-structurals?search=wali kelas');

            if ($response->successful()) {
                $apiResponse = $response->json();

                // Check if API response has the expected structure
                if (! isset($apiResponse['status']) || $apiResponse['status'] !== 'success' || ! isset($apiResponse['data'])) {
                    Log::error('Invalid API response structure for branch kelas', $apiResponse);

                    return [
                        'success' => false,
                        'error' => 'Invalid API response structure',
                    ];
                }

                $branches = $apiResponse['data'];
                $syncedCount = 0;
                $errorCount = 0;

                // Load all teacher assignments and employees for mapping homeroom teachers (wali kelas)
                $assignments = \App\Models\MppTeacherAssignment::all();
                $employees = \App\Models\Employee::all();

                foreach ($branches as $branchData) {
                    try {
                        $namaBranch = $branchData['name'] ?? null;

                        if (! $namaBranch) {
                            continue;
                        }

                        // Only sync records that represent WALI KELAS
                        if (! str_contains(strtoupper($namaBranch), 'WALI KELAS')) {
                            continue;
                        }

                        // Remove "WALI KELAS" and trim to keep only the class name (e.g. 1-A, IX-1)
                        $namaBranchClean = trim(str_ireplace('WALI KELAS', '', $namaBranch));

                        // Determine Kelas mapping based on nama_branch patterns
                        $namaKelasMatch = null;
                        if (str_contains($namaBranchClean, 'KBB')) {
                            $namaKelasMatch = 'Peserta didik KB/TK';
                        } elseif (str_contains($namaBranchClean, 'TK A')) {
                            $namaKelasMatch = 'Peserta didik TK A';
                        } elseif (str_contains($namaBranchClean, 'TK B')) {
                            $namaKelasMatch = 'Peserta didik TK B';
                        } elseif (str_contains($namaBranchClean, '1-')) {
                            $namaKelasMatch = 'Peserta didik SD kelas I';
                        } elseif (str_contains($namaBranchClean, '2-')) {
                            $namaKelasMatch = 'Peserta didik SD kelas II';
                        } elseif (str_contains($namaBranchClean, '3-')) {
                            $namaKelasMatch = 'Peserta didik SD kelas III';
                        } elseif (str_contains($namaBranchClean, '4-')) {
                            $namaKelasMatch = 'Peserta didik SD kelas IV';
                        } elseif (str_contains($namaBranchClean, '5-')) {
                            $namaKelasMatch = 'Peserta didik SD kelas V';
                        } elseif (str_contains($namaBranchClean, '6-')) {
                            $namaKelasMatch = 'Peserta didik SD kelas VI';
                        } elseif (str_contains($namaBranchClean, 'IX-')) {
                            $namaKelasMatch = 'Peserta didik SMP kelas IX';
                        } elseif (str_contains($namaBranchClean, 'VIII-')) {
                            $namaKelasMatch = 'Peserta didik SMP kelas VIII';
                        } elseif (str_contains($namaBranchClean, 'VII-')) {
                            $namaKelasMatch = 'Peserta didik SMP kelas VII';
                        } elseif (str_contains($namaBranchClean, 'XII-')) {
                            $namaKelasMatch = 'Peserta didik SMA kelas XII';
                        } elseif (str_contains($namaBranchClean, 'XI-')) {
                            $namaKelasMatch = 'Peserta didik SMA kelas XI';
                        } elseif (str_contains($namaBranchClean, 'X-')) {
                            $namaKelasMatch = 'Peserta didik SMA kelas X';
                        }

                        $idKelas = null;
                        if ($namaKelasMatch) {
                            $kelas = \App\Models\Kelas::where('nama_kelas', 'like', '%' . trim($namaKelasMatch) . '%')->first();
                            if ($kelas) {
                                $idKelas = $kelas->id;
                            }
                        }

                        // Find matching teacher assignment for wali kelas
                        $idEmployee = null;
                        $normBranch = self::normalizeClassName($namaBranchClean);
                        $matchedAssignment = null;

                        foreach ($assignments as $assign) {
                            foreach ($assign->mpp_structurals ?? [] as $struct) {
                                $structName = $struct['job_structural_name'] ?? '';
                                if (str_contains(strtoupper($structName), 'WALI KELAS')) {
                                    if (self::normalizeClassName($structName) === $normBranch) {
                                        $matchedAssignment = $assign;
                                        break 2;
                                    }
                                }
                            }
                        }

                        if ($matchedAssignment && !empty($matchedAssignment->employee_name)) {
                            $normAssignName = self::normalizeEmployeeName($matchedAssignment->employee_name);
                            $employee = $employees->first(function ($emp) use ($normAssignName) {
                                return self::normalizeEmployeeName($emp->nama) === $normAssignName;
                            });
                            if ($employee) {
                                $idEmployee = $employee->id;
                            }
                        }

                        // Use updateOrCreate to avoid duplicates
                        BranchKelas::updateOrCreate(
                            [
                                'nama_branch' => $namaBranchClean,
                            ],
                            [
                                'id_kelas' => $idKelas,
                                'id_employee' => $idEmployee,
                            ]
                        );
                        $syncedCount++;
                    } catch (\Exception $e) {
                        $errorCount++;
                        Log::error('Failed to sync branch kelas: ' . ($branchData['name'] ?? 'unknown'), [
                            'error' => $e->getMessage(),
                            'data' => $branchData,
                        ]);
                    }
                }

                Log::info("BranchKelas sync completed. Success: {$syncedCount}, Errors: {$errorCount}");

                return [
                    'success' => true,
                    'synced' => $syncedCount,
                    'errors' => $errorCount,
                    'total_in_api' => count($branches),
                ];
            } else {
                Log::error('Failed to fetch branch kelas from API', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'success' => false,
                    'error' => 'API request failed with status: ' . $response->status(),
                ];
            }
        } catch (\Exception $e) {
            Log::error('BranchKelas sync failed: ' . $e->getMessage());

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Normalize class/branch names for uniform comparison.
     */
    private static function normalizeClassName(string $name): string
    {
        $clean = strtoupper($name);
        $clean = str_ireplace('WALI KELAS', '', $clean);
        $clean = str_replace([' ', '-'], '', $clean);
        
        if (preg_match('/^(VII|VIII|IX)([1-9])$/', $clean, $matches)) {
            $roman = $matches[1];
            $number = intval($matches[2]);
            $letter = chr(64 + $number);
            $clean = $roman . $letter;
        }
        
        return $clean;
    }

    /**
     * Normalize employee name by converting to uppercase, removing titles and symbols.
     */
    private static function normalizeEmployeeName(string $name): string
    {
        $name = strtoupper($name);
        // Remove titles like S.Pd, S.Th, S.Kom, Dra, etc.
        $name = preg_replace('/\b(S\.?PD|S\.?TH|S\.?KOM|DRA\.?|DR\.?|SE\.?|SH\.?|M\.?PD|M\.?TH|M\.?OB|SR\.?|CH\.?)\b/i', '', $name);
        // Remove dots, commas, spaces, dashes
        $name = str_replace(['.', ',', ' ', '-'], '', $name);
        return trim($name);
    }
}
