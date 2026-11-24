<?php

namespace Tests\Feature\Scorecard;

use App\Enums\StatusApprovalProposal;
use App\Filament\Widgets\Anggaran\AnggaranPerBulanChart;
use App\Filament\Widgets\Anggaran\AnggaranPerKategoriChart;
use App\Filament\Widgets\Anggaran\BudgetPhaseChartWidget;
use App\Filament\Widgets\Anggaran\BudgetStatsOverview;
use App\Filament\Widgets\Anggaran\MonitoringBudget;
use App\Filament\Widgets\Anggaran\SumberDanaDonutChart;
use App\Models\AnggaranProgramKerja;
use App\Models\HonorEkskur;
use App\Models\PengajuanHonor;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\UpdateAnggaranProgramKerja;
use App\Utils\Budget\BudgetReconciliation;
use App\Utils\Scorecard\BudgetScorecardDetailHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__.'/../../Fixtures/BudgetSyncSchema.php';

beforeEach(fn () => createBudgetSyncSchema());

function chartFilterClasses(): array
{
    return [BudgetPhaseChartWidget::class, AnggaranPerBulanChart::class, AnggaranPerKategoriChart::class, SumberDanaDonutChart::class];
}

function chartFilterOptions(string $class, array $filters): array
{
    $widget = new $class;
    $widget->pageFilters = $filters;

    return (new \ReflectionMethod($widget, 'getOptions'))->invoke($widget);
}

function chartPlanningTotal(string $class, array $options): float
{
    return (float) ($class === SumberDanaDonutChart::class
        ? array_sum($options['series']) : collect($options['series'][1]['data'])->sum('y'));
}

function chartFilterEvent(array $f, float $amount, ?ProgramKerja $project = null, string $source = 'spp'): TanggalPelaksanaanKegiatan
{
    $project ??= $f['pk'];
    $event = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $project->id,
        'nama_kegiatan' => 'Event tambahan', 'tanggal_mulai_kegiatan' => '2026-10-01', 'frekuensi' => 0]);
    AnggaranProgramKerja::create(['id_program_kerja' => $project->id, 'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_item_anggaran' => $f['lines'][$source]->id_item_anggaran, 'id_sumber_dana' => $f['lines'][$source]->id_sumber_dana,
        'harga_satuan' => $amount, 'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1]);

    return $event;
}

test('difference filter reaches actual chart updates cards modal reconciliation and official downloads', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $line = $f['lines']['spp'];
    UpdateAnggaranProgramKerja::create(['id_program_kerja' => $f['pk']->id, 'id_tgl_event' => $f['event']->id,
        'id_anggaran_program_kerja' => $line->id, 'id_item_anggaran' => $line->id_item_anggaran,
        'id_sumber_dana' => $line->id_sumber_dana, 'harga_satuan' => 1200.12345]);
    $equal = chartFilterEvent($f, 700);
    PengajuanHonor::create(['source' => 'Bina Prestasi Akademik', 'id_organization' => $f['org']->id,
        'bulan' => '10', 'tahun' => 2026, 'fee' => 200, 'total_amount' => 200,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE]);
    $base = ['tahun_pelajaran' => $f['tp']->id, 'budget_filter' => 'exclude_all'];
    foreach (chartFilterClasses() as $class) {
        $component = Livewire::test($class, ['pageFilters' => $base])->assertSuccessful();
        foreach ([true, false, true] as $difference) {
            // Reactive filters arrive from the parent on hydration, not as a
            // browser mutation of the child's protected reactive property.
            \Livewire\Features\SupportReactiveProps\SupportReactiveProps::$pendingChildParams[$component->instance()->getId()] = [
                'pageFilters' => $base + ['selisih_budget' => $difference],
            ];
            $component->call('$refresh')->assertSuccessful()->assertDispatched('updateOptions');
            expect(chartPlanningTotal($class, $component->get('options')))
                ->toEqualWithDelta($difference ? 1000.12345 : 1700.12345, 0.000001);
        }
    }
    $filters = $base + ['selisih_budget' => true];
    $monitor = new MonitoringBudget;
    $monitor->pageFilters = $filters;
    $monitor->tableFilters = ['selisih_budget' => ['isActive' => true]];
    expect($monitor->getTable()->getQuery()->withoutEagerLoads()->get()->pluck('id')->all())->toBe([$f['event']->id]);
    $stats = new BudgetStatsOverview;
    $stats->pageFilters = $filters;
    $cards = (new \ReflectionMethod($stats, 'getStats'))->invoke($stats);
    expect($cards[1]->getValue())->toBe(\App\Utils\Formater\FormatAngkaJadiMataUang::rupiah(1000.12345));
    $summary = BudgetReconciliation::summarize(BudgetReconciliation::dashboardFilters($filters));
    expect($summary['planning']['total'])->toEqualWithDelta(1000.12345, 0.000001);
    $detail = BudgetScorecardDetailHelper::getDetailData('planning', $filters);
    expect($detail['sources_total'])->toEqualWithDelta(1000.12345, 0.000001)
        ->and(array_sum(array_column($detail['units'], 'perencanaan_val')))->toEqualWithDelta(1000.12345, 0.000001)
        ->and($detail['cta_url'])->toContain('selisih_budget=1');
    $prep = BudgetScorecardDetailHelper::getDetailData('preparation', $filters);
    expect($prep['sources_total'])->toBe(0.0);
    $preview = $this->get($detail['cta_url'])->assertOk();
    expect((float) $preview->viewData('subTotalSemuaProject'))->toEqualWithDelta(1000.12345, 0.000001)
        ->and($preview->viewData('programKerjas')->first()->tanggalPelaksanaanKegiatan->pluck('id')->all())
        ->not->toContain($equal->id);
    $dir = storage_path('framework/testing/chart-filter-fix');
    \Illuminate\Support\Facades\File::ensureDirectoryExists($dir);
    $download = $this->get($detail['cta_url'].'&cetak=excel')->assertOk();
    copy($download->baseResponse->getFile()->getPathname(), $dir.'/difference.xlsx');
    $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($dir.'/difference.xlsx')->getActiveSheet();
    $row = collect($sheet->toArray(null, true, false))->first(fn ($row) => $row[2] === $f['pk']->nama_program_kerja);
    expect((float) $row[3])->toEqualWithDelta(1000.12345, 0.000001);
    $pdf = $this->get($detail['cta_url'].'&cetak=pdf')->assertOk()->getContent();
    expect($pdf)->toStartWith('%PDF-');
    file_put_contents($dir.'/difference.pdf', $pdf);
});

test('project approval scopes ekskur consistently without suppressing central honors with the budgeted event toggle', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $pending = ProgramKerja::create(['nama_program_kerja' => 'Pending project', 'id_organization' => $f['org']->id,
        'id_tahun_pelajaran' => $f['tp']->id, 'status_approval' => 0]);
    $honor = Model::unguarded(fn () => HonorEkskur::withoutEvents(fn () => HonorEkskur::create([
        'id_program_kerja' => $pending->id, 'id_organization' => $f['org']->id, 'bulan' => 9, 'fee' => 300])));
    PengajuanHonor::create(['honorable_type' => HonorEkskur::class, 'honorable_id' => $honor->id,
        'source' => 'Ekskur', 'id_organization' => $f['org']->id, 'bulan' => '9', 'tahun' => 2026,
        'fee' => 300, 'total_amount' => 300, 'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE]);
    PengajuanHonor::create(['source' => 'Bina Prestasi Akademik', 'id_organization' => $f['org']->id,
        'bulan' => '9', 'tahun' => 2026, 'fee' => 200, 'total_amount' => 200,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE]);
    foreach ([true, false] as $budgeted) {
        foreach ([true, false, true] as $approved) {
            $filters = ['tahun_pelajaran' => $f['tp']->id, 'only_approved_plh' => $approved, 'only_budgeted' => $budgeted];
            $expected = $approved ? 200.0 : 500.0;
            foreach (array_slice(chartFilterClasses(), 0, 3) as $class) {
                expect((float) collect(chartFilterOptions($class, $filters)['series'][2]['data'])->sum('y'))->toBe($expected);
            }
            $detail = BudgetScorecardDetailHelper::getDetailData('preparation', $filters);
            expect($detail['sources_total'])->toBe($expected)
                ->and(array_sum(array_column($detail['units'], 'persiapan_val')))->toBe($expected);
        }
    }
});

test('donut and chart titles use active Planning and approved proposals rather than Design', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $f['event']->update(['is_active' => \App\Enums\StatusActiveEvent::NON_ACTIVE]);
    $active = chartFilterEvent($f, 700);
    chartFilterEvent($f, 300);
    DB::table('approval_proposal')->insert(['id_program_kerja' => $f['pk']->id,
        'id_tanggal_pelaksanaan_kegiatan' => $active->id, 'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value]);
    foreach ([false, true, false] as $strict) {
        $filters = ['tahun_pelajaran' => $f['tp']->id, 'strict_planning' => $strict];
        $expected = $strict ? 700.0 : 1000.0;
        foreach (chartFilterClasses() as $class) {
            expect(chartPlanningTotal($class, chartFilterOptions($class, $filters)))->toBe($expected);
        }
        foreach ([AnggaranPerBulanChart::class, AnggaranPerKategoriChart::class] as $class) {
            $widget = new $class;
            $widget->pageFilters = $filters;
            $heading = (new \ReflectionMethod($widget, 'getHeading'))->invoke($widget);
            expect($heading)->toContain($strict ? '(Approved Planning)' : '(Planning)',
                \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($expected));
        }
    }
});

test('all seven source and investment selections produce identical Planning across four charts', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $investment = ProgramKerja::create(['nama_program_kerja' => 'Investasi', 'id_organization' => $f['org']->id,
        'id_tahun_pelajaran' => $f['tp']->id, 'status_approval' => 6]);
    DB::table('program_kerja_investasis')->insert(['id_program_kerja' => $investment->id]);
    chartFilterEvent($f, 300, $investment);
    chartFilterEvent($f, 400, $investment, 'bos');
    $expected = ['exclude_all' => 1000.12345, 'exclude_bos' => 1300.12345,
        'exclude_investasi' => 3000.66666, 'show_all' => 3700.66666,
        'only_bos' => 2000.54321, 'only_investasi' => 300, 'only_bos_investasi' => 400];
    foreach ($expected as $filter => $amount) {
        foreach (chartFilterClasses() as $class) {
            expect(chartPlanningTotal($class, chartFilterOptions($class, ['tahun_pelajaran' => $f['tp']->id, 'budget_filter' => $filter])))
                ->toEqualWithDelta($amount, 0.000001);
        }
    }
});

test('selected year and unit scope all charts and keep snapshot dates from a non-current academic year', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $year = \App\Models\TahunPelajaran::create(['tahun_pelajaran' => '2027/2028', 'is_active' => false]);
    $project = ProgramKerja::create(['nama_program_kerja' => 'Project Tahun Berikut', 'id_organization' => $f['otherOrg']->id,
        'id_tahun_pelajaran' => $year->id, 'status_approval' => 6]);
    $event = chartFilterEvent($f, 800, $project);
    $event->update(['tanggal_mulai_kegiatan' => '2027-10-01']);
    UpdateAnggaranProgramKerja::create(['id_program_kerja' => $project->id, 'id_tgl_event' => $event->id,
        'id_item_anggaran' => $f['lines']['spp']->id_item_anggaran,
        'id_sumber_dana' => $f['lines']['spp']->id_sumber_dana, 'harga_satuan' => 900]);
    $filters = ['tahun_pelajaran' => $year->id, 'organization_id' => $f['otherOrg']->id];
    foreach (chartFilterClasses() as $class) {
        expect(chartPlanningTotal($class, chartFilterOptions($class, $filters)))->toBe(800.0)
            ->and(chartPlanningTotal($class, chartFilterOptions($class, array_replace($filters, ['organization_id' => $f['org']->id]))))->toBe(0.0);
    }
    $monthly = chartFilterOptions(AnggaranPerBulanChart::class, $filters);
    expect($monthly['xaxis']['categories'])->toBe(['October 2027'])
        ->and((float) collect($monthly['series'][0]['data'])->sum('y'))->toBe(900.0);

    // A unit role must not be able to restore the foreign unit by changing filters.
    $f['user']->syncRoles([\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web'])]);
    foreach (chartFilterClasses() as $class) {
        expect(chartPlanningTotal($class, chartFilterOptions($class, ['tahun_pelajaran' => $f['tp']->id, 'organization_id' => $f['org']->id])))->toBe(0.0);
    }
});

test('difference scope includes ekskur only for projects with matching events across charts modal and rekap', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    $line = $f['lines']['spp'];
    UpdateAnggaranProgramKerja::create(['id_program_kerja' => $f['pk']->id, 'id_tgl_event' => $f['event']->id,
        'id_anggaran_program_kerja' => $line->id, 'id_item_anggaran' => $line->id_item_anggaran,
        'id_sumber_dana' => $line->id_sumber_dana, 'harga_satuan' => 1200]);
    $equal = ProgramKerja::create(['nama_program_kerja' => 'Project sama', 'id_organization' => $f['org']->id,
        'id_tahun_pelajaran' => $f['tp']->id, 'status_approval' => 6]);
    chartFilterEvent($f, 700, $equal);
    foreach ([$f['pk']->id => 100, $equal->id => 200] as $projectId => $amount) {
        $honor = Model::unguarded(fn () => HonorEkskur::withoutEvents(fn () => HonorEkskur::create([
            'id_program_kerja' => $projectId, 'id_organization' => $f['org']->id, 'bulan' => 9, 'fee' => $amount])));
        PengajuanHonor::create(['honorable_type' => HonorEkskur::class, 'honorable_id' => $honor->id,
            'source' => 'Ekskur', 'id_organization' => $f['org']->id, 'bulan' => '9', 'tahun' => 2026,
            'fee' => $amount, 'total_amount' => $amount, 'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE]);
    }
    foreach ([false => 300.0, true => 100.0] as $difference => $expected) {
        $filters = ['tahun_pelajaran' => $f['tp']->id, 'selisih_budget' => (bool) $difference];
        foreach (array_slice(chartFilterClasses(), 0, 3) as $class) {
            expect((float) collect(chartFilterOptions($class, $filters)['series'][2]['data'])->sum('y'))->toBe($expected);
        }
        $detail = BudgetScorecardDetailHelper::getDetailData('preparation', $filters);
        expect($detail['sources_total'])->toBe($expected);
        $preview = $this->get($detail['cta_url'])->assertOk();
        expect((float) $preview->viewData('subTotalSemuaProject'))->toBe($expected);
    }
});

test('budgeted event selection excludes empty events without changing the financial series', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    chartFilterEvent($f, 0);
    TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $f['pk']->id,
        'nama_kegiatan' => 'Belum ada anggaran', 'tanggal_mulai_kegiatan' => '2026-10-01', 'frekuensi' => 0]);
    foreach ([true, false] as $budgeted) {
        $filters = ['tahun_pelajaran' => $f['tp']->id, 'only_budgeted' => $budgeted];
        $monitor = new MonitoringBudget;
        $monitor->pageFilters = $filters;
        expect($monitor->getTable()->getQuery()->count())->toBe($budgeted ? 2 : 3);
        foreach (chartFilterClasses() as $class) {
            expect(chartPlanningTotal($class, chartFilterOptions($class, $filters)))->toEqualWithDelta(1000.12345, 0.000001);
        }
    }
});
