<?php

use App\Enums\StatusApprovalProposal;
use App\Filament\Widgets\Anggaran\MonitoringBudget;
use App\Models\HonorNonEkskur;
use App\Services\Budget\MonitoringBudgetDetails;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;

require_once __DIR__.'/../../Fixtures/BudgetSyncSchema.php';

beforeEach(function () {
    \Tests\Feature\Scorecard\createBudgetSyncSchema();
    \Carbon\Carbon::setLocale('id');
    Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
    });
    Schema::table('realisasi_anggarans', function (Blueprint $table) {
        $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        $table->unsignedBigInteger('id_nota_realisasi_anggaran')->nullable();
        $table->string('keterangan')->nullable();
    });
    Schema::create('nota_realisasi_anggarans', function (Blueprint $table) {
        $table->id();
        $table->string('nama_nota')->nullable();
        $table->string('attachment')->nullable();
    });
});

function monitoringDetailsFixture(): array
{
    $f = \Tests\Feature\Scorecard\budgetSyncFixture();
    $second = DB::table('tanggal_frekuensi_pelaksanaan_projects')->insertGetId([
        'id_tanggal_pelaksanaan_kegiatan' => $f['event']->id, 'tanggal_mulai' => '2026-10-12',
    ]);
    foreach ([$f['freq']->id => 12, $second => 6] as $frequency => $approval) {
        DB::table('approval_lpj')->insert(['id_tgl_frekuensi' => $frequency, 'status_approved' => $approval]);
        foreach (['spp', 'bos'] as $source) {
            DB::table('realisasi_anggarans')->insert([
                'id_tgl_frekuensi' => $frequency, 'id_item_anggaran' => $f['lines'][$source]->id_item_anggaran,
                'id_anggaran_program_kerja' => $f['lines'][$source]->id,
                'total' => $frequency === $f['freq']->id ? 1085500 : 1178000,
                'keterangan' => $source.' realisasi '.$frequency,
            ]);
        }
    }
    foreach ([['Cash', 2, $f['freq']->id, 300, 150], ['Transfer PIC', 2, $second, 200, 0], ['Transfer Langsung', 0, null, 100, 0]] as [$kind, $status, $freq, $amount, $taken]) {
        $request = DB::table('pengajuan_pencairan_anggarans')->insertGetId([
            'id_tanggal_pelaksanaan_kegiatan' => $f['event']->id, 'id_tgl_frekuensi' => $freq,
            'jenis_pencairan_anggaran' => $kind, 'status_approval' => $status, 'total_pencairan' => $amount * 2,
        ]);
        foreach (['spp', 'bos'] as $source) {
            DB::table('rincian_item_pencairan_anggarans')->insert([
                'id_pencairan_anggaran' => $request, 'id_anggaran' => $f['lines'][$source]->id, 'jumlah_pengajuan' => $amount,
            ]);
        }
        if ($taken > 0) {
            DB::table('pengajuan_anggaran_diambil')->insert(['id_pengajuan_pencairan_anggaran' => $request, 'jumlah_anggaran_yang_diambil' => $taken * 2]);
        }
    }
    foreach (['spp', 'bos'] as $source) {
        foreach ([1 => 50, 0 => 30, 4 => 900] as $status => $amount) {
            $honor = DB::table('rincian_honor')->insertGetId([
                'id_tanggal_pelaksanaan_kegiatan' => $f['event']->id, 'id_anggaran_program_kerja' => $f['lines'][$source]->id,
            ]);
            DB::table('pengajuan_honors')->insert([
                'honorable_type' => HonorNonEkskur::class, 'honorable_id' => $honor,
                'status_approval' => $status, 'total_amount' => $amount, 'bulan' => '9',
            ]);
        }
    }
    DB::table('cash_ins')->insert(['id_tanggal_frekuensi_pelaksanaan_project' => $f['freq']->id, 'jumlah_yang_dikembalikan' => 40]);
    $f['second'] = $second;

    return $f;
}

test('four actual monitoring modal closures equal their columns across source and approval filters', function (string $source, bool $approved) {
    $f = monitoringDetailsFixture();
    $this->actingAs($f['user']);
    $widget = new MonitoringBudget;
    $filters = ['tahun_pelajaran' => $f['tp']->id, 'budget_filter' => $source,
        'approved_reporting' => $approved, 'approved_preparation' => $approved];
    $widget->pageFilters = $filters;
    $table = $widget->getTable();
    $record = $table->getQuery()->firstOrFail();
    foreach (['design' => 'budget_desain', 'planning' => 'budget_perencanaan', 'preparation' => 'budget_persiapan', 'reporting' => 'budget_pelaporan'] as $phase => $columnName) {
        $column = $table->getColumn($columnName)->record($record);
        $action = $column->getAction()->record($record);
        $view = $action->getModalContent();
        $data = $view->getData()['data'];
        expect($data['total'])->toEqualWithDelta((float) $column->getState(), 0.000001)
            ->and($view->render())->toContain('Total '.ucfirst($phase).' sesuai filter');
    }
})->with(['exclude_all', 'only_bos', 'show_all'])->with([true, false]);

test('reporting reproduces 7 KAIH approved and all frequency totals without leaking the pending frequency', function () {
    $f = monitoringDetailsFixture();
    DB::table('pengajuan_honors')->delete(); // Isolated in-memory fixture: this event has no honor.
    $this->actingAs($f['user']);
    $service = app(MonitoringBudgetDetails::class);
    $filters = ['tahun_pelajaran' => $f['tp']->id, 'budget_filter' => 'exclude_all'];
    $approved = $service->build($f['event']->id, 'reporting', $filters);
    expect($approved['total'])->toBe(1085500.0)
        ->and($approved['groups'])->toHaveCount(1);
    $html = view('filament.widgets.anggaran.monitoring-budget-details', ['data' => $approved])->render();
    expect($html)->toContain('Approved by Executive Director')->not->toContain('12 Oktober 2026');
    $all = $service->build($f['event']->id, 'reporting', [...$filters, 'approved_reporting' => false]);
    expect($all['total'])->toBe(2263500.0)
        ->and($all['groups'])->toHaveCount(2);
    expect(view('filament.widgets.anggaran.monitoring-budget-details', ['data' => $all])->render())
        ->toContain('12 Oktober 2026')->toContain('Approved by Head of Unit');
});

test('preparation keeps cash proportion honor and gross total separate from cash in and pending transfers', function () {
    $f = monitoringDetailsFixture();
    $this->actingAs($f['user']);
    $filters = ['tahun_pelajaran' => $f['tp']->id];
    $service = app(MonitoringBudgetDetails::class);
    $approved = $service->build($f['event']->id, 'preparation', $filters);
    expect($approved['total'])->toBe(430.0);
    $all = $service->build($f['event']->id, 'preparation', [...$filters, 'approved_preparation' => false]);
    expect($all['total'])->toBe(530.0)
        ->and($all['groups']->pluck('label')->all())->toContain('Pengajuan tingkat event / lintas periode');
    $html = view('filament.widgets.anggaran.monitoring-budget-details', ['data' => $all])->render();
    expect($html)->toContain('belum dikurangi Cash In')->toContain('Nominal dihitung');
});

test('design selects snapshots per source including deleted lines and planning obeys approval toggles', function () {
    $f = monitoringDetailsFixture();
    $this->actingAs($f['user']);
    DB::table('update_anggaran_program_kerja')->insert([
        'id_program_kerja' => $f['pk']->id, 'id_tgl_event' => $f['event']->id,
        'id_anggaran_program_kerja' => 99999, 'id_item_anggaran' => $f['lines']['bos']->id_item_anggaran,
        'id_sumber_dana' => $f['lines']['bos']->id_sumber_dana, 'total_budget_line' => 345.12345,
    ]);
    $service = app(MonitoringBudgetDetails::class);
    $filters = ['tahun_pelajaran' => $f['tp']->id, 'budget_filter' => 'show_all'];
    $design = $service->build($f['event']->id, 'design', $filters);
    expect($design['total'])->toEqualWithDelta(1345.2469, 0.000001)
        ->and($design['groups']->flatMap(fn ($group) => $group['rows'])->pluck('kind')->all())->toContain('Snapshot Design', 'RAB');
    expect($service->build($f['event']->id, 'planning', [...$filters, 'strict_planning' => true])['total'])->toBe(0.0);
    DB::table('approval_proposal')->insert(['id_program_kerja' => $f['pk']->id, 'id_tanggal_pelaksanaan_kegiatan' => $f['event']->id, 'status_approved' => StatusApprovalProposal::readyForPersiapan()[0]->value]);
    expect($service->build($f['event']->id, 'planning', [...$filters, 'strict_planning' => true])['total'])->toEqualWithDelta(3000.66666, 0.000001);
    DB::table('tanggal_pelaksanaan_kegiatan')->where('id', $f['event']->id)->update(['is_active' => 0]);
    expect($service->build($f['event']->id, 'planning', $filters)['total'])->toBe(0.0);
});

test('existing monitoring actions reevaluate filters after a source or approval switch', function () {
    $f = monitoringDetailsFixture();
    $this->actingAs($f['user']);
    $widget = new MonitoringBudget;
    $widget->pageFilters = ['tahun_pelajaran' => $f['tp']->id, 'budget_filter' => 'exclude_all'];
    $table = $widget->getTable();
    $record = $table->getQuery()->firstOrFail();
    $action = $table->getColumn('budget_pelaporan')->getAction()->record($record);
    expect($action->getModalContent()->getData()['data']['total'])->toBe(1085550.0);
    $widget->pageFilters = [...$widget->pageFilters, 'approved_reporting' => false];
    expect($action->getModalContent()->getData()['data']['total'])->toBe(2263580.0);
    $widget->pageFilters = [...$widget->pageFilters, 'budget_filter' => 'show_all'];
    expect($action->getModalContent()->getData()['data']['total'])->toBe(4527160.0);
});

test('modal export links preserve filters and real PDF and XLSX use the same totals and source rows', function (string $phase) {
    $f = monitoringDetailsFixture();
    DB::table('item_anggaran')->where('id', $f['lines']['bos']->id_item_anggaran)->update(['nama_item_anggaran' => '=1+1']);
    $this->actingAs($f['user']);
    $filters = ['tahun_pelajaran' => $f['tp']->id, 'organization_id' => $f['org']->id, 'budget_filter' => 'only_bos',
        'approved_preparation' => false, 'approved_reporting' => false, 'strict_planning' => false];
    $data = app(MonitoringBudgetDetails::class)->build($f['event']->id, $phase, $filters);
    $html = view('filament.widgets.anggaran.monitoring-budget-details', compact('data'))->render();
    preg_match_all('/href="([^"]+)"/', $html, $links);
    expect($links[1])->toHaveCount(2);
    $pdfUrl = html_entity_decode($links[1][0]);
    $xlsxUrl = html_entity_decode($links[1][1]);
    parse_str(parse_url($xlsxUrl, PHP_URL_QUERY), $params);
    expect($params)->toMatchArray(['budget_filter' => 'only_bos', 'approved_reporting' => '0', 'approved_preparation' => '0']);
    $pdf = $this->get($pdfUrl)->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(substr($pdf->getContent(), 0, 4))->toBe('%PDF');
    $xlsx = $this->get($xlsxUrl)->assertOk();
    $book = IOFactory::load($xlsx->baseResponse->getFile()->getPathname());
    $sheet = $book->getActiveSheet();
    $literalCells = [];
    foreach ($sheet->getRowIterator() as $sheetRow) {
        foreach ($sheetRow->getCellIterator() as $cell) {
            if ($cell->getValue() === '=1+1') {
                $literalCells[] = $cell;
            }
        }
    }
    expect($literalCells)->not->toBeEmpty();
    foreach ($literalCells as $cell) {
        expect($cell->getDataType())->toBe('s');
    }
    $totalRow = null;
    for ($row = 1; $row <= $sheet->getHighestRow(); $row++) {
        if ($sheet->getCell('A'.$row)->getValue() === 'Total '.ucfirst($phase).' sesuai filter') {
            $totalRow = $row;
            break;
        }
    }
    expect($totalRow)->not->toBeNull();
    expect((float) $sheet->getCell('B'.$totalRow)->getValue())->toEqualWithDelta($data['total'], 0.000001)
        ->and($sheet->getCell('B'.$totalRow)->getDataType())->toBe('n');
    $directory = storage_path('framework/testing/monitoring-details');
    if (! is_dir($directory)) {
        mkdir($directory, 0777, true);
    }
    file_put_contents($directory.'/'.$phase.'.pdf', $pdf->getContent());
    file_put_contents($directory.'/'.$phase.'.html', '<!doctype html><html lang="id"><meta charset="utf-8"><title>QA modal '.ucfirst($phase).'</title><body style="font-family:Arial,sans-serif;margin:24px;">'.$html.'</body></html>');
    copy($xlsx->baseResponse->getFile()->getPathname(), $directory.'/'.$phase.'.xlsx');
    $book->disconnectWorksheets();
})->with(MonitoringBudgetDetails::PHASES);
