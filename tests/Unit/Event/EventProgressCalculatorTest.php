<?php

use App\Enums\StatusApproval;
use App\Enums\StatusPerencanaan;
use App\Models\ProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Utils\Event\EventProgressCalculator;
use Tests\TestCase;

uses(TestCase::class);

test('getDesainScore scales scores based on ProgramKerja status_approval milestones', function () {
    $pkPlh = new ProgramKerja(['status_approval' => StatusApproval::DIAPPROVE_PLH]);
    $pkDiajukanPlh = new ProgramKerja(['status_approval' => StatusApproval::DIAJUKAN_KE_PLH]);
    $pkKu = new ProgramKerja(['status_approval' => StatusApproval::DIAPPROVE_KEPALA_UNIT]);
    $pkDiajukan = new ProgramKerja(['status_approval' => StatusApproval::DIAJUKAN]);
    $pkPending = new ProgramKerja(['status_approval' => StatusApproval::PENDING]);

    expect(EventProgressCalculator::getDesainScore($pkPlh))->toBe(10.0)
        ->and(EventProgressCalculator::getDesainScore($pkDiajukanPlh))->toBe(8.0)
        ->and(EventProgressCalculator::getDesainScore($pkKu))->toBe(6.0)
        ->and(EventProgressCalculator::getDesainScore($pkDiajukan))->toBe(4.0)
        ->and(EventProgressCalculator::getDesainScore($pkPending))->toBe(0.0)
        ->and(EventProgressCalculator::getDesainScore(null))->toBe(0.0);
});

test('getPerencanaanScore scores correctly based on frequency status_perencanaan', function () {
    $freqApproved = new TanggalFrekuensiPelaksanaanProject(['status_perencanaan' => StatusPerencanaan::APPROVED]);
    $freqSubmitted = new TanggalFrekuensiPelaksanaanProject(['status_perencanaan' => StatusPerencanaan::SUBMITTED]);
    $freqRejected = new TanggalFrekuensiPelaksanaanProject(['status_perencanaan' => StatusPerencanaan::REJECTED]);
    $freqNull = new TanggalFrekuensiPelaksanaanProject(['status_perencanaan' => null]);

    expect(EventProgressCalculator::getPerencanaanScore($freqApproved))->toBe(20.0)
        ->and(EventProgressCalculator::getPerencanaanScore($freqSubmitted))->toBe(10.0)
        ->and(EventProgressCalculator::getPerencanaanScore($freqRejected))->toBe(0.0)
        ->and(EventProgressCalculator::getPerencanaanScore($freqNull))->toBe(0.0);
});

test('getFaseColor maps phase names to standard Filament badge colors', function () {
    expect(EventProgressCalculator::getFaseColor('Desain'))->toBe('gray')
        ->and(EventProgressCalculator::getFaseColor('Perencanaan'))->toBe('warning')
        ->and(EventProgressCalculator::getFaseColor('Persiapan'))->toBe('info')
        ->and(EventProgressCalculator::getFaseColor('Pelaksanaan'))->toBe('success')
        ->and(EventProgressCalculator::getFaseColor('Evaluasi'))->toBe('primary')
        ->and(EventProgressCalculator::getFaseColor('Unknown'))->toBe('gray');
});
