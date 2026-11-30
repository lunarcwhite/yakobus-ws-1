<?php

use App\Filament\Pages\Anggaran\DashboardPreparation;
use App\Models\User;
use App\Services\Budget\PreparationBudgetReport;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    config(['budget.preparation_dashboard_enabled' => true]);
    (require base_path('tests/Fixtures/PreparationBudgetSchema.php'))();
    $this->actingAs(User::findOrFail(1));
    $this->filters = ['tahun_pelajaran' => 1, 'organization_id' => null, 'only_approved_plh' => true, 'strict_planning' => false, 'search' => ''];
});

it('uses all submitted operational and honor amounts with separate receipt and approval totals', function () {
    $r = app(PreparationBudgetReport::class)->build($this->filters);
    expect($r['totals'])->toMatchArray(['planning' => 3000.0, 'operational' => 1700.0, 'honor' => 1000.0, 'preparation' => 2700.0, 'cash' => 250.0, 'transfer' => 0.0, 'honor_paid' => 500.0, 'received' => 750.0, 'difference' => 1950.0, 'approved' => 1300.0, 'waiting' => 1300.0, 'rejected' => 100.0]);
    expect($r['groups']['project:1']['investment'])->toBeTrue()
        ->and(collect($r['sources'])->sum('amount'))->toBe(2700.0)
        ->and(collect($r['sources'])->sum('received'))->toBe(750.0)
        ->and(collect($r['sources'])->where('source', 'pengajuan_pencairan_anggarans #1')->count())->toBe(1);
});

it('uses payment dates and allocates honor before unit filtering without counting transfer duplicates', function () {
    DB::table('pengajuan_anggaran_transfer')->update(['tanggal_pembayaran' => '2026-10-04']);
    DB::table('pengajuan_anggaran_transfer')->insert(['id_transfer_pencairan_anggaran' => 1, 'tanggal_pembayaran' => '2026-10-04']);
    $r = app(PreparationBudgetReport::class)->build(array_replace($this->filters, ['organization_id' => 1]));
    expect($r['totals']['transfer'])->toBe(300.0)->and($r['totals']['honor_paid'])->toBe(300.0)->and($r['totals']['received'])->toBe(850.0);
    DB::table('rekap_honor_per_orangs')->update(['tanggal_dibayarkan' => null]);
    expect(app(PreparationBudgetReport::class)->build($this->filters)['totals']['honor_paid'])->toBe(0.0);
});

it('keeps Planning approval separate from Preparation and excludes inactive or deleted sources', function () {
    $r = app(PreparationBudgetReport::class)->build(array_replace($this->filters, ['strict_planning' => true]));
    expect($r['totals']['planning'])->toBe(1000.0)->and($r['totals']['preparation'])->toBe(2700.0);
    DB::table('tanggal_pelaksanaan_kegiatan')->where('id', 2)->update(['is_active' => 0]);
    expect(app(PreparationBudgetReport::class)->build($this->filters)['totals']['preparation'])->toBe(1600.0);
    DB::table('program_kerja')->where('id', 1)->update(['deleted_at' => now()]);
    expect(app(PreparationBudgetReport::class)->build($this->filters)['totals']['preparation'])->toBe(0.0);
});

it('rejects unauthorized units and applies role simulation to page and export', function () {
    session(['simulated_role' => 'KEPALA_UNIT', 'simulated_org_id' => 1]);
    $r = app(PreparationBudgetReport::class)->build($this->filters);
    expect($r['totals']['preparation'])->toBe(1600.0)->and($r['totals']['honor_paid'])->toBe(300.0);
    $this->get(route('budget.preparation.export', array_replace($this->filters, ['organization_id' => 2, 'format' => 'pdf'])))->assertForbidden();
    session(['simulated_role' => 'TAMU']);
    expect(DashboardPreparation::canAccess())->toBeFalse();
    $this->get(route('budget.preparation.export', $this->filters + ['format' => 'excel']))->assertForbidden();
});

it('requires valid filters and financial provenance instead of bypassing scope', function () {
    $this->getJson(route('budget.preparation.export', array_replace($this->filters, ['tahun_pelajaran' => 999, 'format' => 'pdf'])))->assertUnprocessable();
    $this->getJson(route('budget.preparation.export', $this->filters + ['budget_filter' => 'exclude_all', 'format' => 'pdf']))->assertUnprocessable();
    DB::table('rincian_item_pencairan_anggarans')->where('id', 1)->update(['jumlah_pengajuan' => null]);
    expect(fn () => app(PreparationBudgetReport::class)->build($this->filters))->toThrow(DomainException::class);
});

it('mounts the actual page and executes its reactive filters columns actions and source modal', function () {
    $component = Livewire::test(DashboardPreparation::class, ['filters' => $this->filters])->assertSuccessful()->assertSee('Preparation / Total Diajukan')->assertSee('Investasi');
    $page = $component->instance();
    $table = $page->getTable();
    expect($table->getColumn('name')->record($page->preparationReport()['groups']['project:1'])->getDescriptionBelow())->toContain('Investasi');
    expect($table->getAction('preparation_pdf')->getUrl())->toContain('format=pdf')->and($table->getAction('preparation_excel')->getUrl())->toContain('format=excel');
    $component->mountTableAction('preparation_sources', 'project:1');
    expect($component->instance()->getMountedAction()->getRecord()['key'])->toBe('project:1');
    $modal = $component->instance()->getMountedAction()->getModalContent()->render();
    expect($modal)->toContain('pengajuan_pencairan_anggarans #1')->toContain('anggaran_program_kerja #1');
    $component->unmountAction();
    $component->set('filters.strict_planning', true)->assertSuccessful();
    expect($component->instance()->preparationReport()['totals']['planning'])->toBe(1000.0);
    $component->set('filters.strict_planning', false)->set('filters.search', 'SMP')->assertSuccessful();
    expect($component->instance()->preparationReport()['totals']['planning'])->toBe(2000.0);
});

it('produces real PDF and numeric XLSX with the same filtered totals and provenance as the page', function () {
    $filters = array_replace($this->filters, ['search' => 'Investasi']);
    $report = app(PreparationBudgetReport::class)->build($filters);
    $pdf = $this->get(route('budget.preparation.export', $filters + ['format' => 'pdf']))->assertOk()->assertHeader('content-type', 'application/pdf')->getContent();
    expect($pdf)->toStartWith('%PDF-');
    $dir = storage_path('framework/testing/dashboard-preparation');
    if (! is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    file_put_contents($dir.'/preparation.pdf', $pdf);
    $response = $this->get(route('budget.preparation.export', $filters + ['format' => 'excel']))->assertOk();
    $path = $response->baseResponse->getFile()->getPathname();
    $workbook = IOFactory::load($path);
    $rows = $workbook->getSheetByName('Ringkasan')->toArray(null, true, false);
    $total = collect($rows)->first(fn ($r) => $r[0] === 'TOTAL');
    expect((float) $total[3])->toBe($report['totals']['planning'])->and((float) $total[6])->toBe($report['totals']['preparation'])->and((float) $total[10])->toBe($report['totals']['received']);
    expect($workbook->getSheetByName('Ringkasan')->getCell('G10')->getDataType())->toBe('n');
    expect(json_encode($rows))->not->toContain('Project Reguler SMP');
    expect(json_encode($workbook->getSheetByName('Sumber Preparation')->toArray()))->toContain('pengajuan_pencairan_anggarans #1')->toContain('rekap_honor_per_orangs #1');
    copy($path, $dir.'/preparation.xlsx');
    $workbook->disconnectWorksheets();
});

it('redirects guests from document endpoints', function () {
    auth()->guard()->forgetUser();
    $this->get(route('budget.preparation.export', $this->filters + ['format' => 'pdf']))->assertRedirect(route('login'));
});

it('keeps historical years available to unit roles', function () {
    session(['simulated_role' => 'KEPALA_UNIT', 'simulated_org_id' => 1]);
    $r = app(PreparationBudgetReport::class)->build(array_replace($this->filters, ['tahun_pelajaran' => 2]));
    expect($r['totals']['planning'])->toBe(3000.0)->and($r['totals']['preparation'])->toBe(500.0);
});

it('includes ekskur and standalone honor without duplicating linked honor and respects administrative years', function () {
    DB::table('honor')->insert(['id' => 1, 'id_program_kerja' => 1]);
    $base = ['rekap_honor_per_orang_id' => null, 'honorable_type' => \App\Models\HonorEkskur::class, 'honorable_id' => 1, 'id_organization' => 1, 'bulan' => '10', 'tahun' => 2026, 'total_amount' => 80, 'status_approval' => 4, 'nama_employee' => 'Pelatih', 'source' => 'Ekskur'];
    DB::table('pengajuan_honors')->insert($base + ['id' => 3]);
    DB::table('pengajuan_honors')->insert(array_replace($base, ['id' => 4, 'honorable_type' => \App\Models\HonorBinaPrestasiAkademik::class, 'source' => 'Bina Prestasi Akademik', 'total_amount' => 90]));
    DB::table('pengajuan_honors')->insert(array_replace($base, ['id' => 5, 'honorable_type' => \App\Models\HonorPendalamanMateri::class, 'source' => 'Pendalaman Materi', 'total_amount' => 9000, 'tahun' => 2025]));
    $report = app(PreparationBudgetReport::class)->build($this->filters);
    expect($report['totals']['honor'])->toBe(1170.0)->and($report['totals']['preparation'])->toBe(2870.0)
        ->and($report['groups']['project:1']['honor'])->toBe(680.0)
        ->and($report['groups']['honor:1:Bina Prestasi Akademik']['honor'])->toBe(90.0)
        ->and(collect($report['sources'])->pluck('source')->all())->not->toContain('pengajuan_honors #5');
});

it('keeps signed overpayments and rounds proportional shares without losing recap money', function () {
    DB::table('pengajuan_honors')->where('id', 1)->update(['total_amount' => 1]);
    DB::table('pengajuan_honors')->where('id', 2)->update(['total_amount' => 2]);
    DB::table('rekap_honor_per_orangs')->update(['dibayarkan' => 10]);
    $report = app(PreparationBudgetReport::class)->build($this->filters);
    expect($report['totals']['honor_paid'])->toBe(10.0)
        ->and($report['groups']['project:1']['honor_paid'])->toBe(3.33333)
        ->and($report['groups']['project:2']['honor_paid'])->toBe(6.66667);
    DB::table('pengajuan_anggaran_diambil')->insert(['id_pengajuan_pencairan_anggaran' => 1, 'jumlah_anggaran_yang_diambil' => 5000, 'tanggal_diambil' => '2026-10-10']);
    expect(app(PreparationBudgetReport::class)->build($this->filters)['totals']['difference'])->toBeLessThan(0);
});

it('distinguishes approved outstanding amounts from rejected and waiting submissions', function () {
    $report = app(PreparationBudgetReport::class)->build($this->filters);
    // Cash remaining 350 + unpaid transfer 300 + approved honor SMP remaining 200.
    expect($report['totals']['approved_unreceived'])->toBe(850.0)
        ->and($report['totals']['rejected'])->toBe(100.0)->and($report['totals']['waiting'])->toBe(1300.0);
});

it('rejects inconsistent event ownership null payment amounts and nonexistent honor recaps', function () {
    DB::table('rincian_item_pencairan_anggarans')->where('id', 1)->update(['id_anggaran' => 2]);
    expect(fn () => app(PreparationBudgetReport::class)->build($this->filters))->toThrow(DomainException::class);
    DB::table('rincian_item_pencairan_anggarans')->where('id', 1)->update(['id_anggaran' => 1]);
    DB::table('rekap_honor_per_orangs')->update(['dibayarkan' => null]);
    expect(fn () => app(PreparationBudgetReport::class)->build($this->filters))->toThrow(DomainException::class);
    DB::table('rekap_honor_per_orangs')->update(['dibayarkan' => 500]);
    DB::table('pengajuan_honors')->where('id', 1)->update(['rekap_honor_per_orang_id' => 999]);
    expect(fn () => app(PreparationBudgetReport::class)->build($this->filters))->toThrow(DomainException::class);
});

it('keeps PIC event access limited to assigned events including historical years', function () {
    session(['simulated_role' => 'PIC_EVENT']);
    DB::table('employee')->insert(['id' => 1, 'user_id' => 1]);
    DB::table('tanggal_pelaksanaan_kegiatan')->whereIn('id', [1, 3])->update(['id_employee' => 1]);
    $report = app(PreparationBudgetReport::class)->build($this->filters);
    expect($report['totals']['planning'])->toBe(1000.0)->and($report['totals']['honor_paid'])->toBe(300.0);
    $historical = app(PreparationBudgetReport::class)->build(array_replace($this->filters, ['tahun_pelajaran' => 2]));
    expect($historical['totals']['planning'])->toBe(3000.0)->and($historical['totals']['preparation'])->toBe(500.0);
});

it('preserves filter and column preferences while moving across table pages and scopes', function () {
    $component = Livewire::test(DashboardPreparation::class, ['filters' => $this->filters])->assertSuccessful();
    $columns = $component->instance()->tableColumns;
    foreach ($columns as &$column) {
        if ($column['name'] === 'operational') {
            $column['isToggled'] = true;
        }
    }
    unset($column);
    $component->call('applyTableColumnManager', $columns)->set('filters.organization_id', 1)->assertSuccessful();
    expect($component->instance()->isTableColumnToggledHidden('operational'))->toBeFalse();
    $component->set('filters.organization_id', null)->set('filters.search', 'tidak ditemukan')->assertSuccessful();
    expect($component->instance()->preparationReport()['totals']['preparation'])->toBe(0.0)
        ->and($component->instance()->getTableRecords()->count())->toBe(0);
});

it('shows a source error rather than a false zero total and blocks invalid exports', function () {
    DB::table('rekap_honor_per_orangs')->update(['dibayarkan' => null]);
    Livewire::test(DashboardPreparation::class, ['filters' => $this->filters])->assertSee('Perhitungan dihentikan')->assertDontSee('Preparation / Total Diajukan');
    $this->getJson(route('budget.preparation.export', $this->filters + ['format' => 'pdf']))->assertUnprocessable()->assertJsonValidationErrors('report');
});

it('does not assign a rounding remainder to a zero nominal honor submission', function () {
    DB::table('pengajuan_honors')->where('id', 1)->update(['total_amount' => 1]);
    DB::table('pengajuan_honors')->where('id', 2)->update(['total_amount' => 2]);
    DB::table('pengajuan_honors')->insert(['id' => 3, 'rekap_honor_per_orang_id' => 1, 'honorable_type' => \App\Models\HonorNonEkskur::class, 'honorable_id' => 2, 'id_organization' => 2, 'total_amount' => 0, 'status_approval' => 1, 'source' => 'Non-Ekskur']);
    DB::table('rekap_honor_per_orangs')->update(['dibayarkan' => 10]);
    $report = app(PreparationBudgetReport::class)->build($this->filters);
    expect(collect($report['sources'])->firstWhere('source', 'pengajuan_honors #3')['received'])->toBe(0.0)
        ->and($report['totals']['honor_paid'])->toBe(10.0);
});

it('preselects unit name and disables unit filter for single-unit KEPALA_UNIT and UNIT accounts', function () {
    session(['simulated_role' => 'KEPALA_UNIT', 'simulated_org_id' => 1]);

    $component = Livewire::test(DashboardPreparation::class)
        ->assertSet('filters.organization_id', '1');

    $select = collect($component->instance()->getFiltersForm()->getFlatComponents(withHidden: true))
        ->first(fn ($c) => $c instanceof \Filament\Forms\Components\Select && $c->getName() === 'organization_id');

    $org1Name = \App\Models\Organization::findOrFail(1)->nama_organization;
    $org2Name = \App\Models\Organization::findOrFail(2)->nama_organization;

    expect($select->getOptions())->toBe([1 => $org1Name])
        ->and($select->isDisabled())->toBeTrue();

    session(['simulated_role' => 'UNIT', 'simulated_org_id' => 2]);

    $unitComponent = Livewire::test(DashboardPreparation::class)
        ->assertSet('filters.organization_id', '2');

    $unitSelect = collect($unitComponent->instance()->getFiltersForm()->getFlatComponents(withHidden: true))
        ->first(fn ($c) => $c instanceof \Filament\Forms\Components\Select && $c->getName() === 'organization_id');

    expect($unitSelect->getOptions())->toBe([2 => $org2Name])
        ->and($unitSelect->isDisabled())->toBeTrue();
});
