<?php

namespace App\Filament\Support\Concerns;

use App\Utils\Database\QueryUtils;
use Illuminate\Database\Eloquent\Builder;

trait HasRecordAccessControl
{
    /**
     * Tentukan apakah resource ini perlu menerapkan access control pada route binding.
     * Override ke false pada resource master/reference lintas unit.
     */
    public static function shouldApplyRecordAccessControl(): bool
    {
        return true;
    }

    /**
     * Path relasi menuju model yang memiliki id_organization / ProgramKerja.
     * null = model memiliki id_organization langsung.
     * string = nama relasi, mis. 'programKerja' atau 'tanggalPelaksanaanKegiatan.programKerja'.
     */
    public static function accessControlRelation(): ?string
    {
        return static::$accessControlRelation ?? null;
    }

    /**
     * Menentukan apakah kolaborasi (undangan aktivitas) diikutsertakan dalam scope.
     */
    public static function accessControlWithCollaboration(): bool
    {
        return static::$accessControlWithCollaboration ?? false;
    }

    /**
     * Menentukan apakah keterlibatan (RACI / Aktor) diikutsertakan dalam scope.
     */
    public static function accessControlWithInvolvement(): bool
    {
        return static::$accessControlWithInvolvement ?? false;
    }

    /**
     * Override resolving query untuk route binding pada halaman detail (View/Edit/Actions).
     * Mencegah IDOR antar-unit pada URL detail.
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        $query = static::getModel()::query();

        if (! static::shouldApplyRecordAccessControl()) {
            return $query;
        }

        return QueryUtils::applyAccessControl(
            $query,
            static::accessControlRelation(),
            static::accessControlWithCollaboration(),
            false,
            static::accessControlWithInvolvement()
        );
    }

    /**
     * Override query untuk Global Search di topbar Filament.
     * Mencegah kebocoran data unit lain pada Global Search (Global Search ACL / Anti-IDOR).
     */
    public static function getGlobalSearchEloquentQuery(): Builder
    {
        $query = parent::getGlobalSearchEloquentQuery();

        if (! static::shouldApplyRecordAccessControl()) {
            return $query;
        }

        return QueryUtils::applyAccessControl(
            $query,
            static::accessControlRelation(),
            static::accessControlWithCollaboration(),
            false,
            static::accessControlWithInvolvement()
        );
    }
}

