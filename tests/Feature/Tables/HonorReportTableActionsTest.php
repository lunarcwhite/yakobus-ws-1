<?php

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\Fixtures\HonorReportTableComponent;

it('groups report detail and attendance controls in the last sticky cell', function (string $view, string $tableClass) {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $user = Mockery::mock(User::class)->makePartial();
    $user->id = 1;
    $user->shouldReceive('hasRole')->andReturn(false);
    $this->actingAs($user);

    $test = Livewire::test(HonorReportTableComponent::class, ['reportView' => $view]);
    $test->assertSee('Kegiatan Contoh');
    $dom = new DOMDocument;
    @$dom->loadHTML($test->html());
    $xpath = new DOMXPath($dom);
    $table = '//table[@class="'.$tableClass.'"]';
    expect($xpath->query($table.'/thead/tr/th[last()][contains(@class,"table-action-heading")]')->length)->toBe(1)
        ->and($xpath->query($table.'/tbody/tr/td[contains(@class,"table-readable-text")]')->length)->toBe(3)
        ->and($xpath->query($table.'/tbody/tr/td[last()][contains(@class,"table-action-cell")]')->length)->toBe(1)
        ->and($xpath->query($table.'/tbody/tr/td[last()]//button[normalize-space(.)="Aksi"]')->length)->toBe(1)
        ->and($xpath->query($table.'/tbody/tr/td[last()]//a[@href="https://example.com/absensi"]')->length)->toBe(1);

    if ($tableClass !== 'lkp-table') {
        expect($xpath->query($table.'/tbody/tr/td[last()]//button[contains(@onclick,"Modal") or contains(@onclick,"PmDetail")]')->length)->toBe(1);
    }
})->with([
    ['filament.pages.bina-prestasi.laporan-honor-bina-prestasi-akademik', 'bp-table'],
    ['filament.pages.bina-prestasi.laporan-honor-bina-prestasi-non-akademik', 'bp-table'],
    ['filament.pages.pendalaman-materi.laporan-honor-pendalaman-materi', 'pm-table'],
    ['filament.pages.ekskur.laporan-kehadiran-pelatih-ekskur', 'lkp-table'],
]);
