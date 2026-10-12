<?php

namespace App\Utils\Database;

use Illuminate\Support\Facades\Auth;
use App\Slug\PicProject;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Enums\StatusActiveEvent;

class QueryUtils
{
    /**
     * ACCESS CONTROL LOGIC (ACL)
     * Ubah Builder menjadi mixed atau gunakan interface yang lebih luas
     */
    public static function applyAccessControl($query, ?string $relationToProgram = null, bool $withColaboration = false, bool $includeNonActiveEvent = false, bool $withInvolvement = false)
    {
        // Pastikan kita bekerja dengan query builder dari relasi jika yang diberikan adalah relasi
        // Namun biasanya Laravel otomatis menangani ini jika kita langsung merantai query.

        $user = Auth::user();
        if (!$user) return $query;

        $simulatedOrgId = session('simulated_org_id');
        if (!$simulatedOrgId && $user->hasActiveRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            return $query;
        }

        $userOrgId = $simulatedOrgId ? (int) $simulatedOrgId : $user->organizationId();
        $userOrgIds = $simulatedOrgId ? [(int) $simulatedOrgId] : $user->organizationIds();

        // Tambahkan pengecekan ini untuk keamanan
        $query->where(function ($group) use ($withColaboration, $withInvolvement, $userOrgId, $userOrgIds, $relationToProgram, $user, $query) {
            $hasSpecialRole = false;

            // 1. PIC Project Access
            $canCheckAktor = $relationToProgram !== null || ($query->getModel() instanceof ProgramKerja) || method_exists($query->getModel(), 'aktor');
            if ($canCheckAktor && $user->hasActiveRole('PIC') && !$user->hasActiveRole(['KEPALA_UNIT', 'UNIT'])) {
                $hasSpecialRole = true;
                $path = $relationToProgram ? "{$relationToProgram}.aktor" : 'aktor';
                $group->where(function ($group) use ($path, $user) {
                    $group->where(function ($q) use ($path, $user) {
                        $q->whereHas($path, function ($sq) use ($user) {
                            $sq->whereHas('employee', fn($e) => $e->where('user_id', $user->id))
                                ->where('id_peran', PicProject::getId());
                        });
                    });
                });
            }

            // 2. PIC Event Access
            $canCheckEvent = ($query->getModel() instanceof TanggalPelaksanaanKegiatan) || method_exists($query->getModel(), 'tanggalPelaksanaanKegiatan') || $relationToProgram !== null;
            if ($canCheckEvent && $user->hasActiveRole('PIC_EVENT') && !$user->hasActiveRole(['KEPALA_UNIT', 'UNIT'])) {
                $eventCondition = function ($q) use ($query, $user, $relationToProgram) {
                    if ($query->getModel() instanceof TanggalPelaksanaanKegiatan) {
                        $q->whereHas('employee', fn($e) => $e->where('user_id', $user->id));
                    } else {
                        $path = 'tanggalPelaksanaanKegiatan';
                        if ($relationToProgram && !method_exists($query->getModel(), 'tanggalPelaksanaanKegiatan')) {
                            $path = $relationToProgram . '.tanggalPelaksanaanKegiatan';
                        }
                        $q->whereHas($path, function ($sq) use ($user) {
                            $sq->whereHas('employee', fn($e) => $e->where('user_id', $user->id));
                        });
                    }
                };

                if ($hasSpecialRole) {
                    $group->orWhere($eventCondition);
                } else {
                    $group->where($eventCondition);
                    $hasSpecialRole = true;
                }
            }

            // 3. Purchasing Access
            $canCheckPurchasing = $relationToProgram !== null || ($query->getModel() instanceof ProgramKerja) || method_exists($query->getModel(), 'programKerjaInvestasi');
            if ($canCheckPurchasing && $user->hasActiveRole('PURCHASING')) {
                $orgIds = Organization::whereIn('nama_organization', ['GA1', 'GA2'])
                    ->pluck('id');

                $purchasingCondition = function ($q) use ($relationToProgram, $orgIds) {
                    if ($relationToProgram) {
                        $q->whereHas($relationToProgram, function ($sq) use ($orgIds) {
                            $sq->where(function ($sub) use ($orgIds) {
                                $sub->whereIn('id_organization', $orgIds)
                                    ->orWhereHas('programKerjaInvestasi');
                            });
                        });
                    } else {
                        $q->whereIn('id_organization', $orgIds)
                            ->orWhereHas('programKerjaInvestasi');
                    }
                };

                if ($hasSpecialRole) {
                    $group->orWhere($purchasingCondition);
                } else {
                    $group->where($purchasingCondition);
                    $hasSpecialRole = true;
                }
            }

            // 4. Default Organization Access (if no special roles)
            if (!$hasSpecialRole) {
                if ($relationToProgram) {
                    $group->whereHas($relationToProgram, fn($q) => !empty($userOrgIds) ? $q->whereIn('id_organization', $userOrgIds) : $q->where('id_organization', $userOrgId));
                } else {
                    $modelTable = $query->getModel()?->getTable();
                    $orgCol = $modelTable ? "{$modelTable}.id_organization" : 'id_organization';
                    if (!empty($userOrgIds)) {
                        $group->whereIn($orgCol, $userOrgIds);
                    } else {
                        $group->where($orgCol, $userOrgId);
                    }
                }
            }

            // 5. Collaboration Access (Project Undangan)
            if ($withColaboration && \Illuminate\Support\Facades\Schema::hasTable('pj_activities') && \Illuminate\Support\Facades\Schema::hasTable('pj_activity_approvals')) {
                $activityPath = $relationToProgram ? "{$relationToProgram}.penjadwalanAktivitas" : 'penjadwalanAktivitas';
                $canCheckActivity = method_exists($query->getModel(), 'penjadwalanAktivitas') || $relationToProgram || ($query->getModel() instanceof ProgramKerja);
                if ($canCheckActivity) {
                    $group->orWhereHas($activityPath, function ($q) use ($userOrgIds, $userOrgId) {
                        $q->whereHas('approvals', fn($aq) => !empty($userOrgIds) ? $aq->whereIn('unit_id', $userOrgIds)->where('status', 'approved') : $aq->where('unit_id', $userOrgId)->where('status', 'approved'));
                    });
                }
            }

            // 6. Involvement Access (Project Terlibat)
            if ($withInvolvement && \Illuminate\Support\Facades\Schema::hasTable('aktor')) {
                $aktorPath = $relationToProgram ? "{$relationToProgram}.aktor" : 'aktor';
                $canCheckAktor = $relationToProgram !== null || ($query->getModel() instanceof ProgramKerja) || method_exists($query->getModel(), 'aktor');
                if ($canCheckAktor) {
                    $employeeId = $user->employee?->id;
                    $orgNames = Organization::whereIn('id', $userOrgIds)->pluck('nama_organization')->filter()->map(fn($n) => trim($n))->all();
                    $unitName = $user->unitName();
                    if ($unitName && !in_array(trim($unitName), $orgNames)) {
                        $orgNames[] = trim($unitName);
                    }

                    $group->orWhereHas($aktorPath, function ($sq) use ($employeeId, $orgNames) {
                        $sq->where(function ($subQ) use ($employeeId, $orgNames) {
                            $hasAny = false;
                            if ($employeeId) {
                                $subQ->orWhere('id_employee', $employeeId);
                                $hasAny = true;
                            }
                            if (!empty($orgNames)) {
                                $subQ->orWhereIn('unit_bagian_terkait', $orgNames);
                                $hasAny = true;
                            }
                            if (!$hasAny) {
                                $subQ->whereRaw('1 = 0');
                            }
                        });
                    });
                }
            }
        });

        if (!$includeNonActiveEvent) {
            self::excludeNonActiveEvents($query);
        }

        return $query;
    }

    /**
     * Kecualikan event yang sudah dinonaktifkan (is_active = NON_ACTIVE).
     * Bekerja baik saat root query adalah TanggalPelaksanaanKegiatan,
     * maupun model lain yang ber-relasi ke event (mis. AnggaranProgramKerja).
     */
    private static function excludeNonActiveEvents($query): void
    {
        $model = $query->getModel();
        if (!$model) return;

        if ($model instanceof TanggalPelaksanaanKegiatan) {
            $tableName = $model->getTable();
            $query->where("{$tableName}.is_active", '!=', StatusActiveEvent::NON_ACTIVE->value);
            return;
        }

        if (!($model instanceof ProgramKerja) && method_exists($model, 'tanggalPelaksanaanKegiatan')) {
            $query->whereHas('tanggalPelaksanaanKegiatan', function ($q) {
                $tableName = $q->getModel()->getTable();
                $q->where("{$tableName}.is_active", '!=', StatusActiveEvent::NON_ACTIVE->value);
            });
        }
    }

    /**
     * Mendapatkan daftar ID organisasi yang diizinkan untuk user saat ini.
     * Mengembalikan null jika user memiliki wewenang lintas organisasi tanpa simulasi unit.
     */
    public static function getAllowedOrganizationIds(?\App\Models\User $user = null): ?array
    {
        $user = $user ?? Auth::user();
        if (!$user) {
            return [];
        }

        $simulatedOrgId = session('simulated_org_id');
        if (!$simulatedOrgId && $user->hasActiveRole(['PLH', 'SUPER_ADMIN', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            return null; // Bebas akses semua unit
        }

        if ($simulatedOrgId) {
            return [(int) $simulatedOrgId];
        }

        $ids = $user->organizationIds();
        if (!empty($ids)) {
            return array_values(array_unique(array_map('intval', $ids)));
        }

        $singleId = $user->organizationId();
        return $singleId ? [(int) $singleId] : [];
    }

}
