<?php

use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use Tests\TestCase;

uses(TestCase::class);

test('HonorBinaPrestasiAkademik model handles external coach and fee update', function () {
    $honor = new HonorBinaPrestasiAkademik([
        'bulan' => 8,
        'nama_kegiatan' => 'Olimpiade Matematika',
        'nama_pelatih' => 'Dr. Robert External',
        'id_employee' => null,
        'fee' => 250000.0,
        'tanggal_pertemuan' => '2026-08-18',
    ]);

    expect($honor->nama_pelatih)->toBe('DR. ROBERT EXTERNAL')
        ->and($honor->id_employee)->toBeNull()
        ->and($honor->fee)->toBe(250000.0);

    $honor->fee = 300000.0;
    expect($honor->fee)->toBe(300000.0);
});

test('HonorBinaPrestasiNonAkademik model handles external coach and fee update', function () {
    $honor = new HonorBinaPrestasiNonAkademik([
        'bulan' => 8,
        'nama_kegiatan' => 'Basket Putra',
        'nama_pelatih' => 'Coach Michael External',
        'id_employee' => null,
        'fee' => 175000.0,
        'tanggal_pertemuan' => '2026-08-18',
    ]);

    expect($honor->nama_pelatih)->toBe('COACH MICHAEL EXTERNAL')
        ->and($honor->id_employee)->toBeNull()
        ->and($honor->fee)->toBe(175000.0);

    $honor->fee = 200000.0;
    expect($honor->fee)->toBe(200000.0);
});
