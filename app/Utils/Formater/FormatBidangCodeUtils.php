<?php

namespace App\Utils\Formater;

use App\Models\Bidang;

class FormatBidangCodeUtils
{
    public static function fixAllCodes(): void
    {

        $grouped = Bidang::with('unit')
            ->get()
            ->groupBy('id_unit');

        foreach ($grouped as $unitId => $bidangs) {
            if ($bidangs->isEmpty()) {
                continue;
            }

            $organization = $bidangs->first()->unit;

            if (! $organization) {
                continue;
            }

            $orgCode = $organization->nama_organization;

            $bidangs = $bidangs->sortBy('id')->values();

            if ($bidangs->count() === 1) {

                $expected = $orgCode;
                $current = $bidangs[0]->kode_bidang;

                if ($current !== $expected) {
                    $bidangs[0]->updateQuietly(['kode_bidang' => $expected]);
                }
            } else {

                foreach ($bidangs as $index => $bidang) {
                    $expected = $orgCode.($index + 1);
                    $current = $bidang->kode_bidang;

                    if ($current !== $expected) {
                        $bidang->updateQuietly(['kode_bidang' => $expected]);
                    }
                }
            }
        }
    }
}
