<?php

namespace App\Utils;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class QueryUtilsOri
{
    /**
     * Apply the access control filter.
     *
     * @param  Builder  $query  The query builder.
     * @param  string|null  $relationName
     *                                     Pass 'programKerja' (or other relation name) if querying a child model (e.g. Honor).
     *                                     Pass NULL if you are querying the 'ProgramKerja' model directly.
     */
    public static function applyAccessControl(Builder $query, ?string $relationName = null): Builder
    {
        $user = Auth::user();

        // 1. PLH & Super Admin Bypass
        if ($user->hasRole(['PLH', 'SUPER_ADMIN'])) {
            return $query;
        }

        // 2. PIC Check (Aktor)
        if ($user->hasRole('PIC')) {
            // If querying ProgramKerja directly, check 'aktor'.
            // If child, check 'programKerja.aktor'.
            $aktorPath = $relationName ? "{$relationName}.aktor" : 'aktor';

            return $query->whereHas($aktorPath, function (Builder $q) use ($user) {
                $q->whereHas('employee', function (Builder $empQ) use ($user) {
                    $empQ->where('user_id', $user->id);
                });
            });
        }

        // 3. Unit Logic (Owned or Invited)
        $userOrgId = $user->organizationId();

        return $query->where(function (Builder $group) use ($userOrgId, $relationName) {

            // A. Owned by Unit
            if ($relationName) {
                // Child model: check via relationship
                $group->whereHas($relationName, fn($q) => $q->where('id_organization', $userOrgId));
            } else {
                // Direct ProgramKerja model: check column directly
                $group->where('id_organization', $userOrgId);
            }

            // B. Invited via Program Activity (Cat-2)
            // Path: 'penjadwalanAktivitas' OR 'programKerja.penjadwalanAktivitas'
            $activityPath = $relationName ? "{$relationName}.penjadwalanAktivitas" : 'penjadwalanAktivitas';

            $group->orWhereHas($activityPath, function (Builder $activityQuery) use ($userOrgId) {
                $activityQuery
                    ->where('kategori', 'cat-2') // Kategori: Program
                    ->whereHas('approvals', function (Builder $approvalQuery) use ($userOrgId) {
                        $approvalQuery
                            ->where('unit_id', $userOrgId)
                            ->where('status', 'approved');
                    });
            });
        });
    }
}
