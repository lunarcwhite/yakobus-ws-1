<?php

use App\Models\Kelas;
use App\Models\PenjadwalanEfektifKelas;
use App\Utils\Penjadwalan\PenjadwalanEfektifHelper;

test('it correctly determines if an event is inside effective hours with mocked models', function () {
    // 1. Mock Kelas::all()
    $kelasMock = Mockery::mock('alias:App\Models\Kelas');
    $kelasMock->shouldReceive('all')->andReturn(collect([
        (object)[
            'id' => 10,
            'id_jenjang' => 1,
        ]
    ]));

    // 2. Mock PenjadwalanEfektifKelas query
    $penjadwalanEfektifMock = (object)[
        'tanggal_mulai' => '2026-06-19',
        'id_kelas' => 10,
    ];
    $schedMock = (object)[
        'id' => 1,
        'status' => 1,
        'jam_efektif_mulai_pembelajaran' => '07:30:00',
        'jam_efektif_selesai_pembelajaran' => '12:00:00',
        'penjadwalanEfektif' => $penjadwalanEfektifMock,
    ];

    $queryMock = Mockery::mock(\Illuminate\Database\Eloquent\Builder::class);
    $queryMock->shouldReceive('where')->with('status', 1)->andReturnSelf();
    $queryMock->shouldReceive('with')->with('penjadwalanEfektif')->andReturnSelf();
    $queryMock->shouldReceive('whereHas')->andReturnSelf();
    $queryMock->shouldReceive('get')->andReturn(collect([$schedMock]));

    $modelMock = Mockery::mock('alias:App\Models\PenjadwalanEfektifKelas');
    $modelMock->shouldReceive('query')->andReturn($queryMock);

    // 3. Initialize the Helper
    $helper = new PenjadwalanEfektifHelper(['2026-06-19'], null, 10);

    // Test cases:
    // Case 1: Event inside effective hours (08:00 - 09:00 is inside 07:30 - 12:00)
    $inside = $helper->isInsideEffective('2026-06-19', '08:00:00', '09:00:00', [1]);
    expect($inside)->toBeTrue();

    // Case 2: Event outside effective hours (06:00 - 07:00 is outside 07:30 - 12:00)
    $outside = $helper->isInsideEffective('2026-06-19', '06:00:00', '07:00:00', [1]);
    expect($outside)->toBeFalse();

    // Case 3: Event overlapping (07:00 - 08:00 overlaps 07:30 - 12:00)
    $overlap = $helper->isInsideEffective('2026-06-19', '07:00:00', '08:00:00', [1]);
    expect($overlap)->toBeTrue();

    Mockery::close();
});
