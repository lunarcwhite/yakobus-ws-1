<?php

namespace App\Utils;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class QueryUtils
{
    public static function forOrganization(Builder $query): Builder
    {
        $user = auth()->user();

        if (! $user) {
            return $query;
        }

        $orgName = optional($user->organization)->nama_organization;
        if ($user->hasRole('PLH') || $user->hasRole('SUPER_ADMIN')) {
            return $query;
        }

        if ($user->hasRole('PIC') || empty($user->id_organization)) {
            return $query->where(function ($q) use ($user) {
                $model = $q->getModel();

                if (Schema::hasColumn($model->getTable(), 'id_organization')) {

                    $q->whereHas('aktor', function ($qAktor) use ($user) {
                        $qAktor->whereHas('employee', function ($qEmp) use ($user) {
                            $qEmp->where('user_id', $user->id);
                        });
                    });
                } else {
                    $q->whereHas('programKerja', function ($qPk) use ($user) {
                        $qPk->whereHas('aktor', function ($qAktor) use ($user) {
                            $qAktor->whereHas('employee', function ($qEmp) use ($user) {
                                $qEmp->where('user_id', $user->id);
                            });
                        });
                    });
                }
            });
        }

        return $query->where(function ($q) use ($user) {
            $model = $q->getModel();

            if (Schema::hasColumn($model->getTable(), 'id_organization')) {
                $q->where('id_organization', $user->id_organization);
            } else {
                $q->whereHas('programKerja', fn ($qq) => $qq->where('id_organization', $user->id_organization)
                );
            }
        });
    }
}
