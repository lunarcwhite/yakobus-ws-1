<?php

use Tests\TestCase;

uses(TestCase::class);

it('menerapkan margin halaman pada layout PDF rekap program kerja', function () {
    $blade = file_get_contents(resource_path('views/pdf/rekap-program-kerja.blade.php'));

    expect($blade)->not->toBeFalse();

    preg_match('/<style>(.*?)<\/style>/s', $blade, $matches);
    $css = $matches[1] ?? '';

    expect($css)->toContain('@page')
        ->and($css)->toContain('margin: 15mm 12mm');

    $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>' . $css . '</style></head><body>'
        . '<div class="header"><div class="header-text"><h3>YAYASAN SANTO YAKOBUS</h3><h4>REKAPITULASI PROJECT</h4></div></div>'
        . '<table class="main-table"><thead><tr><th class="col-no">No</th><th class="col-project">Project</th></tr></thead>'
        . '<tbody><tr><td class="text-center">1</td><td class="text-left">Contoh Project</td></tr></tbody></table>'
        . '</body></html>';

    $pageBlocks = [];

    $dompdf = new \Dompdf\Dompdf(['pdfBackend' => 'gd']);
    $dompdf->setCallbacks([
        [
            'event' => 'begin_page_render',
            'f' => function ($frame) use (&$pageBlocks) {
                $pageBlocks[] = $frame->get_containing_block();
            },
        ],
    ]);

    $dompdf->loadHtml($html);
    $dompdf->setPaper('a4', 'landscape');
    $dompdf->render();

    expect($pageBlocks)->not->toBeEmpty();

    $page = $pageBlocks[0];

    expect((float) $page['x'])->toBeGreaterThan(30.0)
        ->and((float) $page['y'])->toBeGreaterThan(40.0)
        ->and((float) $page['w'])->toBeLessThan(790.0)
        ->and((float) $page['h'])->toBeLessThan(530.0);
});
