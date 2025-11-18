<?php

namespace App\Utils;

use Illuminate\Database\Eloquent\Builder;

class QueryUtils
{
    public static function forOrganization(
        string $model,
        $user,
        ?callable $callback = null
    ): Builder {

        $query = $model::query()
            ->when(
                $user &&
                optional($user->organization)->nama_organization != 'SUPER_ADMIN' &&
                optional($user->organization)->nama_organization != 'PLH',
                fn ($q) => $q->whereHas('programKerja', fn ($qq) => $qq->where('id_organization', $user->id_organization)
                )
            );

        if ($callback) {
            $callback($query);
        }

        return $query;
    }
}
