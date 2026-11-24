<?php

use App\Models\Outcome;
use App\Models\ProgramKerja;
use App\Utils\Formater\OutcomeFormatter;

it('returns dash when program kerja has no outcomes', function () {
    $programKerja = new ProgramKerja();
    $programKerja->setRelation('outcome', collect());

    expect(OutcomeFormatter::format($programKerja))->toBe('-');
});

it('returns dash when all outcomes have null or blank outcome text', function () {
    $programKerja = new ProgramKerja();
    $out1 = new Outcome(['outcome' => null]);
    $out2 = new Outcome(['outcome' => '   ']);
    $programKerja->setRelation('outcome', collect([$out1, $out2]));

    expect(OutcomeFormatter::format($programKerja))->toBe('-');
});

it('returns single outcome directly without numbering', function () {
    $programKerja = new ProgramKerja();
    $out = new Outcome(['outcome' => 'Peningkatan kompetensi guru']);
    $programKerja->setRelation('outcome', collect([$out]));

    expect(OutcomeFormatter::format($programKerja))->toBe('Peningkatan kompetensi guru');
});

it('returns numbered lines when program kerja has multiple outcomes', function () {
    $programKerja = new ProgramKerja();
    $out1 = new Outcome(['outcome' => 'Tercapainya target nilai']);
    $out2 = new Outcome(['outcome' => 'Peningkatan kedisiplinan siswa']);
    $programKerja->setRelation('outcome', collect([$out1, $out2]));

    $expected = "1. Tercapainya target nilai\n2. Peningkatan kedisiplinan siswa";
    expect(OutcomeFormatter::format($programKerja))->toBe($expected);
});

