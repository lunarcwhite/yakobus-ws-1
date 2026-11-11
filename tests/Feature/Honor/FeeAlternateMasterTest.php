<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('initializes alternate fees from positive minimums per module and unit', function () {
    $tables = ['master_fee_pendalaman_materi', 'master_fee_bina_prestasi_akademik', 'master_fee_bina_prestasi_non_akademik', 'ekstrakurikulers'];
    foreach ($tables as $index => $table) {
        Schema::create($table, function (Blueprint $blueprint): void {
            $blueprint->id();
            $blueprint->unsignedBigInteger('id_organization')->nullable();
            $blueprint->decimal('fee_pertemuan', 18, 5)->nullable();
        });
        DB::table($table)->insert([
            ['id_organization' => 1, 'fee_pertemuan' => 0],
            ['id_organization' => 1, 'fee_pertemuan' => 100 + $index],
            ['id_organization' => 1, 'fee_pertemuan' => 200 + $index],
            ['id_organization' => 2, 'fee_pertemuan' => 400 + $index],
            ['id_organization' => 3, 'fee_pertemuan' => null],
            ['id_organization' => null, 'fee_pertemuan' => 50],
        ]);
    }

    $migration = require database_path('migrations/2026_11_10_000001_add_fee_alternate_to_honor_masters.php');
    $migration->up();
    foreach ($tables as $index => $table) {
        $rows = DB::table($table)->orderBy('id')->get();
        expect((float) $rows[0]->fee_alternate)->toBe((float) (100 + $index))
            ->and((float) $rows[2]->fee_alternate)->toBe((float) (100 + $index))
            ->and((float) $rows[3]->fee_alternate)->toBe((float) (400 + $index))
            ->and((float) $rows[4]->fee_alternate)->toBe(0.0)
            ->and((float) $rows[5]->fee_alternate)->toBe(0.0)
            ->and((float) $rows[2]->fee_pertemuan)->toBe((float) (200 + $index));
    }
    $migration->down();
    foreach ($tables as $table) {
        expect(Schema::hasColumn($table, 'fee_alternate'))->toBeFalse();
    }
});
