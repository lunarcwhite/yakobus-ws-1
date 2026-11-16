<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('keeps existing honor alternate status unknown when adding the column', function () {
    Schema::create('pengajuan_honors', function (Blueprint $table): void {
        $table->id();
        $table->string('nama_employee');
    });
    DB::table('pengajuan_honors')->insert(['nama_employee' => 'PELATIH']);

    $migration = require database_path('migrations/2026_11_11_000001_add_is_alternate_to_pengajuan_honors.php');
    $migration->up();
    expect(DB::table('pengajuan_honors')->value('is_alternate'))->toBeNull();
    $migration->down();
    expect(Schema::hasColumn('pengajuan_honors', 'is_alternate'))->toBeFalse();
});
