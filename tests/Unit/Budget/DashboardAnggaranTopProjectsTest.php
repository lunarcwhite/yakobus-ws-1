<?php

use App\Filament\Pages\Anggaran\DashboardAnggaran;
use App\Filament\Widgets\Anggaran\BudgetHealthAlerts;
use App\Filament\Widgets\Anggaran\TopProjectsChart;
use Tests\TestCase;

uses(TestCase::class);

test('DashboardAnggaran does not display or include TopProjectsChart widget', function () {
    $page = new DashboardAnggaran();
    $reflection = new \ReflectionMethod(DashboardAnggaran::class, 'getFooterWidgets');
    $reflection->setAccessible(true);
    $widgets = $reflection->invoke($page);

    expect($widgets)->not->toContain(TopProjectsChart::class);
});

test('TopProjectsChart is disabled and cannot be viewed', function () {
    expect(TopProjectsChart::canView())->toBeFalse();
});

test('DashboardAnggaran does not display or include BudgetHealthAlerts widget', function () {
    $page = new DashboardAnggaran();
    $reflection = new \ReflectionMethod(DashboardAnggaran::class, 'getFooterWidgets');
    $reflection->setAccessible(true);
    $widgets = $reflection->invoke($page);

    expect($widgets)->not->toContain(BudgetHealthAlerts::class);
});

test('BudgetHealthAlerts is disabled and cannot be viewed', function () {
    expect(BudgetHealthAlerts::canView())->toBeFalse();
});

test('budget scorecard detail modal view does not contain largest event sections', function () {
    $bladeContent = file_get_contents(resource_path('views/filament/widgets/anggaran/budget-scorecard-detail-modal.blade.php'));

    expect($bladeContent)->not->toContain('Top 10 Event dengan Pengajuan Desain Terbesar')
        ->and($bladeContent)->not->toContain('Top 10 Event dengan Alokasi Planning Terbesar')
        ->and($bladeContent)->not->toContain('Terbesar');
});

test('budget scorecard detail modal renders design and planning without largest event sections', function () {
    $designHtml = view('filament.widgets.anggaran.budget-scorecard-detail-modal', [
        'key' => 'design',
        'data' => [
            'summary' => [],
            'categories' => [],
            'items' => [
                ['nama' => 'Test Event', 'proker' => 'Test Proker', 'unit' => 'Unit Test', 'desain' => 'Rp 1.000.000', 'planning' => 'Rp 1.000.000', 'jadwal' => '01 Jan 2026', 'jadwal_color' => 'gray']
            ],
            'cta_url' => null,
            'cta_label' => null,
        ]
    ])->render();

    expect($designHtml)->not->toContain('Top 10 Event dengan Pengajuan Desain Terbesar')
        ->and($designHtml)->not->toContain('Terbesar');

    $planningHtml = view('filament.widgets.anggaran.budget-scorecard-detail-modal', [
        'key' => 'planning',
        'data' => [
            'summary' => [],
            'categories' => [],
            'items' => [
                ['nama' => 'Test Event', 'proker' => 'Test Proker', 'unit' => 'Unit Test', 'planning' => 'Rp 1.000.000', 'persiapan' => 'Rp 1.000.000', 'jadwal' => '01 Jan 2026', 'jadwal_color' => 'gray']
            ],
            'cta_url' => null,
            'cta_label' => null,
        ]
    ])->render();

    expect($planningHtml)->not->toContain('Top 10 Event dengan Alokasi Planning Terbesar')
        ->and($planningHtml)->not->toContain('Terbesar');
});
