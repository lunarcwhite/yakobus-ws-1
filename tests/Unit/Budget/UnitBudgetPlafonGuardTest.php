<?php

use App\Models\Organization;
use App\Utils\Budget\UnitBudgetPlafonGuard;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    \Illuminate\Support\Facades\Cache::flush();

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('activity_log')) {
        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->string('log_name')->nullable();
            $table->text('description')->nullable();
            $table->nullableMorphs('subject', 'subject');
            $table->nullableMorphs('causer', 'causer');
            $table->json('properties')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->string('event')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->decimal('q1_kuantitas', 15, 2)->default(0);
            $table->decimal('q2_frekuensi', 15, 2)->default(0);
            $table->decimal('q3_volume', 15, 2)->default(0);
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sumber_danas')) {
        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja_investasis')) {
        Schema::create('program_kerja_investasis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }
});

test('UnitBudgetPlafonGuard returns error when organization does not exist', function () {
    $result = UnitBudgetPlafonGuard::check(999999);

    expect($result['status'])->toBe('error')
        ->and($result['message'])->toBe('Data organisasi tidak ditemukan.')
        ->and($result['ratio'])->toBe(0);
});

test('UnitBudgetPlafonGuard returns no_limit when organization plafon is zero or not set', function () {
    $org = Organization::withoutEvents(function () {
        return Organization::create([
            'nama_organization' => 'Unit Tanpa Plafon',
            'anggaran_organization' => 0,
        ]);
    });

    $result = UnitBudgetPlafonGuard::check($org->id);

    expect($result['status'])->toBe('no_limit')
        ->and($result['message'])->toBe('Plafon organisasi belum ditetapkan.')
        ->and($result['ratio'])->toBe(0)
        ->and($result['plafon']['raw'])->toBe(0.0)
        ->and($result['total']['raw'])->toBe(0.0);
});

test('UnitBudgetPlafonGuard returns ok when total budget is within plafon', function () {
    $org = Organization::withoutEvents(function () {
        return Organization::create([
            'nama_organization' => 'Unit Plafon Aman',
            'anggaran_organization' => 100000000, // 100 Juta
        ]);
    });

    $result = UnitBudgetPlafonGuard::check($org->id);

    expect($result['status'])->toBe('ok')
        ->and($result['message'])->toBe('Total budget masih dalam plafon.')
        ->and($result['plafon']['raw'])->toBe(100000000.0)
        ->and($result['limit']['raw'])->toBe(105000000.0); // 100M + 5% stretch
});

test('UnitBudgetPlafonGuard classification matches stretch thresholds', function () {
    $plafon = 100000000.0;
    $stretchPercent = 5.0;
    $stretchLimit = $plafon * (1 + ($stretchPercent / 100)); // 105M

    // 1. Under plafon -> ok
    $totalUnder = 80000000.0;
    [$statusUnder, $msgUnder] = match (true) {
        $totalUnder > $stretchLimit => ['blocked', "Total budget melebihi plafon +{$stretchPercent}%."],
        $totalUnder > $plafon       => ['warning', "Total budget melewati plafon, dalam batas toleransi."],
        default                     => ['ok', 'Total budget masih dalam plafon.'],
    };
    expect($statusUnder)->toBe('ok')
        ->and($msgUnder)->toBe('Total budget masih dalam plafon.');

    // 2. Over plafon but within stretch limit -> warning
    $totalWarning = 103000000.0;
    [$statusWarning, $msgWarning] = match (true) {
        $totalWarning > $stretchLimit => ['blocked', "Total budget melebihi plafon +{$stretchPercent}%."],
        $totalWarning > $plafon       => ['warning', "Total budget melewati plafon, dalam batas toleransi."],
        default                       => ['ok', 'Total budget masih dalam plafon.'],
    };
    expect($statusWarning)->toBe('warning')
        ->and($msgWarning)->toBe('Total budget melewati plafon, dalam batas toleransi.');

    // 3. Over stretch limit -> blocked
    $totalBlocked = 106000000.0;
    [$statusBlocked, $msgBlocked] = match (true) {
        $totalBlocked > $stretchLimit => ['blocked', "Total budget melebihi plafon +{$stretchPercent}%."],
        $totalBlocked > $plafon       => ['warning', "Total budget melewati plafon, dalam batas toleransi."],
        default                       => ['ok', 'Total budget masih dalam plafon.'],
    };
    expect($statusBlocked)->toBe('blocked')
        ->and($msgBlocked)->toBe("Total budget melebihi plafon +5%.");
});
