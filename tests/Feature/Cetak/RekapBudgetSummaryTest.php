<?php

use App\Http\Controllers\Cetak\CetakProgramKerjaController;
use App\Services\Budget\RekapBudgetSummary;
use App\Utils\Budget\BudgetPhaseCalculator as Calculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../../Fixtures/BudgetSyncSchema.php';

beforeEach(function () {
    \Tests\Feature\Scorecard\createBudgetSyncSchema();
});

function rekapSummaryFixture(): array
{
    $f = \Tests\Feature\Scorecard\budgetSyncFixture();
    $second = DB::table('tanggal_frekuensi_pelaksanaan_projects')->insertGetId(['id_tanggal_pelaksanaan_kegiatan' => $f['event']->id, 'tanggal_mulai' => '2026-09-28']);
    foreach ([$f['freq']->id => [12, 1085500], $second => [6, 1178000]] as $id => [$status, $amount]) {
        DB::table('approval_lpj')->insert(['id_tgl_frekuensi' => $id, 'status_approved' => $status]);
        DB::table('realisasi_anggarans')->insert(['id_tgl_frekuensi' => $id, 'id_item_anggaran' => $f['lines']['spp']->id_item_anggaran, 'total' => $amount]);
    }
    foreach (['Cash' => 600, 'Transfer Langsung' => 400] as $type => $amount) {
        $id = DB::table('pengajuan_pencairan_anggarans')->insertGetId(['id_tanggal_pelaksanaan_kegiatan' => $f['event']->id, 'id_tgl_frekuensi' => $f['freq']->id, 'jenis_pencairan_anggaran' => $type, 'status_approval' => 2, 'total_pencairan' => $amount]);
        DB::table('rincian_item_pencairan_anggarans')->insert(['id_pencairan_anggaran' => $id, 'id_anggaran' => $f['lines']['spp']->id, 'jumlah_pengajuan' => $amount]);
        if ($type === 'Cash') {
            DB::table('pengajuan_anggaran_diambil')->insert(['id_pengajuan_pencairan_anggaran' => $id, 'jumlah_anggaran_yang_diambil' => 300]);
        }
    }

    return $f;
}

test('batch retains scalar phase amounts and 7 KAIH approval scope', function (string $phase, bool $approved, bool $excludeBos, bool $onlyBos) {
    $f = rekapSummaryFixture();
    $this->actingAs($f['user']);
    $rows = app(RekapBudgetSummary::class)->load([$f['event']->id], $phase, $excludeBos, $onlyBos, false, $approved, $approved);
    $expected = match ($phase) {
        'design' => Calculator::getDesignBudget($f['event'], $excludeBos, $onlyBos),
        'planning' => Calculator::getPlanningBudget($f['event'], $excludeBos, false, $onlyBos),
        'preparation' => Calculator::getPersiapanBudgetTotal($f['event'], $excludeBos, $onlyBos, $approved, false),
        'reporting' => Calculator::getRealisasiBudgetTotal($f['event'], $excludeBos, $onlyBos, $approved),
    };
    expect($rows[$f['event']->id]['selected'])->toEqualWithDelta($expected, 0.000001);
    if ($phase === 'reporting' && ! $onlyBos) {
        expect($rows[$f['event']->id]['components']['lpj'])->toBe($approved ? 1085500.0 : 2263500.0);
    }
})->with(['design', 'planning', 'preparation', 'reporting'])->with([true, false])->with([[false, false], [true, false], [false, true]]);

test('batch reads fresh values after mutation and keeps query count bounded as events increase', function () {
    $f = rekapSummaryFixture();
    $this->actingAs($f['user']);
    $service = app(RekapBudgetSummary::class);
    expect($service->load([], 'reporting', false, false, false, true, true))->toBeEmpty();
    $run = fn ($ids) => $service->load($ids, 'reporting', false, false, false, true, true);
    $run([$f['event']->id]); // Warm only metadata, never monetary values.
    DB::enableQueryLog(); DB::flushQueryLog();
    $run([$f['event']->id]);
    $one = count(DB::getQueryLog());
    DB::disableQueryLog();
    $ids = [$f['event']->id];
    for ($i = 0; $i < 8; $i++) {
        $ids[] = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId(['id_program_kerja' => $f['pk']->id, 'nama_kegiatan' => 'Batch '.$i, 'is_active' => true]);
    }
    DB::enableQueryLog(); DB::flushQueryLog();
    expect($run($ids))->toHaveCount(9);
    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual($one + 1);
    DB::disableQueryLog();
    DB::table('realisasi_anggarans')->where('id_tgl_frekuensi', $f['freq']->id)->update(['total' => 123.45678]);
    expect($run($ids)[$f['event']->id]['selected'])->toBe(123.45678)
        ->and($f['event']->getAttributes())->not->toHaveKey('lpj_selected');
});

test('all-source recap preserves unlinked request and honor amounts without assigning an invented source', function () {
    $f = rekapSummaryFixture();
    $this->actingAs($f['user']);
    $id = DB::table('pengajuan_pencairan_anggarans')->insertGetId(['id_tanggal_pelaksanaan_kegiatan' => $f['event']->id, 'jenis_pencairan_anggaran' => 'Transfer Langsung', 'status_approval' => 2, 'total_pencairan' => 100]);
    DB::table('rincian_item_pencairan_anggarans')->insert(['id_pencairan_anggaran' => $id, 'id_anggaran' => null, 'jumlah_pengajuan' => 100]);
    $honor = DB::table('rincian_honor')->insertGetId(['id_tanggal_pelaksanaan_kegiatan' => $f['event']->id, 'id_anggaran_program_kerja' => null]);
    DB::table('pengajuan_honors')->insert(['honorable_type' => \App\Models\HonorNonEkskur::class, 'honorable_id' => $honor, 'status_approval' => 1, 'total_amount' => 55]);
    $rows = app(RekapBudgetSummary::class)->load([$f['event']->id], 'preparation', false, false, false, true, true);
    expect($rows[$f['event']->id]['selected'])->toBe(855.0)
        ->and($rows[$f['event']->id]['spp'])->toBe(700.0)
        ->and($rows[$f['event']->id]['selected'])->toBe(Calculator::getPersiapanBudgetTotal($f['event'], false, false, true, false));
});

test('batch enforces unit access even if supplied an unauthorized event ID', function () {
    $f = rekapSummaryFixture();
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    $f['user']->syncRoles([$role]);
    $this->actingAs($f['user']);
    session(['active_role' => 'KEPALA_UNIT']);
    expect(app(RekapBudgetSummary::class)->load([$f['event']->id], 'reporting', false, false, false, true, true))->toBeEmpty();
});

test('recap exposes partial cash and unpaid non-cash separately in HTML PDF and numeric Excel', function () {
    $f = rekapSummaryFixture();
    $this->actingAs($f['user']);
    $request = Request::create('/program-kerja/cetak-rekap', 'GET', ['budget_phase' => 'preparation', 'budget_filter' => 'show_all', 'tahun_ajaran' => $f['tp']->id]);
    $view = app(CetakProgramKerjaController::class)->cetakRekap($request);
    $data = $view->getData();
    expect($data['phaseBreakdown'])->toMatchArray(['cash' => 300.0, 'non_cash' => 400.0, 'event_honor' => 0.0, 'total' => 700.0]);
    expect($view->render())->toContain('Komponen Preparation sesuai filter', 'Approved Preparation aktif', 'bukan total sudah ditransfer');
    expect(view('pdf.rekap-program-kerja', $data)->render())->toContain('Komponen Preparation sesuai filter', 'bukan total sudah ditransfer');
    $bytes = \Maatwebsite\Excel\Facades\Excel::raw(new \App\Exports\RekapProgramKerjaExport($data), \Maatwebsite\Excel\Excel::XLSX);
    $path = tempnam(sys_get_temp_dir(), 'rekap-budget-');
    try {
        file_put_contents($path, $bytes);
        $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $sheet = $book->getActiveSheet();
        $found = [];
        foreach ($sheet->toArray() as $i => $row) {
            if (in_array($row[0], ['Cash sudah diambil', 'Pengajuan non-Cash (bukan total sudah ditransfer)'], true)) {
                $cell = $sheet->getCell('D'.($i + 1));
                expect($cell->getDataType())->toBe('n');
                $found[$row[0]] = (float) $cell->getValue();
            }
        }
        expect(array_values($found))->toBe([300.0, 400.0]);
        $book->disconnectWorksheets();
    } finally {
        unlink($path);
    }
});
