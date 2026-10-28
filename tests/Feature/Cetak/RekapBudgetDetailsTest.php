<?php

use App\Http\Controllers\Cetak\CetakProgramKerjaController;
use App\Models\HonorNonEkskur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

require_once __DIR__.'/../../Fixtures/RekapBudgetFixture.php';

beforeEach(function () {
    \Tests\Feature\Scorecard\createBudgetSyncSchema();
    \Carbon\Carbon::setLocale('id');
});

function rekapLevelView(array $fixture, array $params = [])
{
    return app(CetakProgramKerjaController::class)->cetakRekap(Request::create('/program-kerja/cetak-rekap', 'GET', [
        'tahun_ajaran' => $fixture['tp']->id, 'budget_filter' => 'show_all', ...$params,
    ]));
}

test('presentation levels preserve totals and filters for every phase source and approval choice', function (string $phase, string $source, bool $approved) {
    $f = rekapSummaryFixture();
    $this->actingAs($f['user']);
    $params = ['budget_phase' => $phase, 'budget_filter' => $source, 'approved_preparation' => $approved, 'approved_reporting' => $approved];
    $base = rekapLevelView($f, $params)->getData();
    expect($base['detailLevel'])->toBe('project')->and($base['recapDetails'])->toBeNull();
    foreach (['event', 'frequency'] as $level) {
        $view = rekapLevelView($f, [...$params, 'detail_level' => $level]);
        $data = $view->getData();
        expect($data['subTotalSemuaProject'])->toBe($base['subTotalSemuaProject'])
            ->and($data['recapDetails']['total'])->toBe($base['phaseBreakdown']['total'] ?? $base['subTotalSemuaProject'])
            ->and($data['recapDetails']['projects'][0]['total'])->toBe((float) $base['programKerjas'][0]->custom_total_budget);
        expect($view->render())->toContain('data-recap-level="project"', 'name="detail_level"');
        if (in_array($phase, ['design', 'planning'], true) && $level === 'frequency') {
            expect($view->render())->toContain('nominal tidak dibagi atau dikalikan dengan jumlah frekuensi');
        }
    }
})->with(['design', 'planning', 'preparation', 'reporting'])->with(['show_all', 'exclude_all', 'only_bos'])->with([true, false]);

test('7 KAIH reporting exposes only eligible frequency and gives exact approved and all totals', function () {
    $f = rekapSummaryFixture();
    $this->actingAs($f['user']);
    DB::table('tanggal_pelaksanaan_kegiatan')->where('id', $f['event']->id)->update(['frekuensi' => 3]);
    DB::table('tanggal_frekuensi_pelaksanaan_projects')->where('id_tanggal_pelaksanaan_kegiatan', $f['event']->id)->update(['tanggal_selesai' => DB::raw('tanggal_mulai')]);
    foreach ([true => 1085500.0, false => 2263500.0] as $approved => $total) {
        $data = rekapLevelView($f, ['detail_level' => 'frequency', 'budget_phase' => 'reporting', 'approved_reporting' => $approved])->getData();
        $event = $data['recapDetails']['projects'][0]['events'][0];
        expect($event['total'])->toBe($total)->and($event['groups'])->toHaveCount($approved ? 1 : 2);
        $rows = $event['groups']->flatMap(fn ($g) => $g['rows']);
        expect($rows->sum('amount'))->toBe($total)->and($rows->pluck('reference')->unique())->toHaveCount($rows->count());
        expect($event['groups'][0]['scope'])->toContain('10 Sep 2026');
        if (! $approved) expect($event['groups'][1]['scope'])->toContain('28 Sep 2026');
    }
});

test('event requests and monthly honor stay outside frequency groups and are counted exactly once', function () {
    $f = rekapSummaryFixture();
    $this->actingAs($f['user']);
    $request = DB::table('pengajuan_pencairan_anggarans')->insertGetId(['id_tanggal_pelaksanaan_kegiatan' => $f['event']->id, 'id_tgl_frekuensi' => null, 'jenis_pencairan_anggaran' => 'Transfer PIC', 'status_approval' => 2, 'total_pencairan' => 100]);
    DB::table('rincian_item_pencairan_anggarans')->insert(['id_pencairan_anggaran' => $request, 'id_anggaran' => $f['lines']['spp']->id, 'jumlah_pengajuan' => 100]);
    $honor = DB::table('rincian_honor')->insertGetId(['id_tanggal_pelaksanaan_kegiatan' => $f['event']->id, 'id_anggaran_program_kerja' => $f['lines']['spp']->id]);
    DB::table('pengajuan_honors')->insert(['honorable_type' => HonorNonEkskur::class, 'honorable_id' => $honor, 'status_approval' => 0, 'total_amount' => 55, 'bulan' => '9', 'tahun' => '2026']);
    DB::table('tanggal_frekuensi_pelaksanaan_projects')->insert(['id_tanggal_pelaksanaan_kegiatan' => $f['event']->id, 'tanggal_mulai' => '2026-11-20']);
    $data = rekapLevelView($f, ['detail_level' => 'frequency', 'budget_phase' => 'preparation'])->getData();
    $event = $data['recapDetails']['projects'][0]['events'][0];
    $rows = $event['groups']->flatMap(fn ($g) => $g['rows']);
    expect($event['total'])->toBe(855.0)->and($rows->whereNull('frequency_id')->sum('amount'))->toBe(155.0)
        ->and($rows)->toHaveCount(4)->and($rows->pluck('reference')->unique())->toHaveCount(4);
    expect($data['recapDetails']['total'])->toBe(855.0);
});

test('project ekskur and central monthly honor reconcile once outside event frequencies', function () {
    $f = rekapSummaryFixture();
    $this->actingAs($f['user']);
    DB::table('fee_transports')->insert(['jumlah' => 60000]);
    $honor = DB::table('honor')->insertGetId(['id_program_kerja' => $f['pk']->id, 'id_organization' => $f['org']->id, 'fee' => 150000, 'tanggal_pertemuan' => '2026-09-10', 'bulan' => 9]);
    $submission = DB::table('pengajuan_honors')->insertGetId(['honorable_type' => \App\Models\HonorEkskur::class, 'honorable_id' => $honor, 'id_organization' => $f['org']->id, 'status_approval' => 1, 'fee' => 150000, 'transport' => 60000, 'total_amount' => 210000, 'bulan' => '9', 'tahun' => '2026']);
    DB::table('honor')->where('id', $honor)->update(['id_pengajuan_honor' => $submission]);
    DB::table('pengajuan_honors')->insert(['id_organization' => $f['org']->id, 'source' => 'Bina Prestasi Akademik', 'status_approval' => 1, 'total_amount' => 1000, 'bulan' => '9', 'tahun' => '2026']);
    foreach (['event', 'frequency'] as $level) {
        $data = rekapLevelView($f, ['detail_level' => $level, 'budget_phase' => 'preparation'])->getData();
        $details = $data['recapDetails'];
        expect($details['projects'][0]['events'][0]['total'])->toBe(700.0)
            ->and($details['projects'][0]['project_honor'])->toBe(210000.0)
            ->and($details['central']->sum('amount'))->toBe(1000.0)
            ->and($details['total'])->toBe(211700.0);
    }
});

test('detailed Excel has summary and numeric leaf-only detail sheets and literal project titles', function (string $level) {
    $f = rekapSummaryFixture();
    $this->actingAs($f['user']);
    DB::table('program_kerja')->where('id', $f['pk']->id)->update(['nama_program_kerja' => '=1+1']);
    $response = $this->get(route('program-kerja.cetak-rekap', ['tahun_ajaran' => $f['tp']->id, 'budget_filter' => 'show_all', 'budget_phase' => 'preparation', 'detail_level' => $level, 'cetak' => 'excel']))->assertOk();
    $book = IOFactory::load($response->baseResponse->getFile()->getPathname());
    expect($book->getSheetNames())->toBe(['Ringkasan Project', 'Rincian '.($level === 'frequency' ? 'Frekuensi' : 'Event')]);
    $literal = false;
    foreach ($book->getSheet(0)->getRowIterator() as $row) {
        foreach ($row->getCellIterator() as $cell) {
            if ($cell->getValue() === '=1+1') { expect($cell->getDataType())->toBe('s'); $literal = true; }
        }
    }
    expect($literal)->toBeTrue();
    $sheet = $book->getSheet(1); $sum = 0.0;
    for ($row = 5; $row < $sheet->getHighestRow(); $row++) {
        $cell = $sheet->getCell('H'.$row);
        expect($cell->getDataType())->toBe('n'); $sum += (float) $cell->getValue();
    }
    expect($sum)->toBe(700.0)->and((float) $sheet->getCell('H'.$sheet->getHighestRow())->getValue())->toBe(700.0);
    $book->disconnectWorksheets();
})->with(['event', 'frequency']);

test('level dropdown belongs to the export form and PDF uses the identical detail payload', function () {
    $f = rekapSummaryFixture(); $this->actingAs($f['user']);
    $view = rekapLevelView($f, ['detail_level' => 'frequency', 'budget_phase' => 'reporting']);
    $dom = new DOMDocument; @$dom->loadHTML($view->render()); $xpath = new DOMXPath($dom);
    expect($xpath->query('//form[@id="filterForm"]//select[@name="detail_level"]/option[@selected]')->item(0)->getAttribute('value'))->toBe('frequency');
    $pdf = $this->get(route('program-kerja.cetak-rekap', ['tahun_ajaran' => $f['tp']->id, 'budget_filter' => 'show_all', 'budget_phase' => 'reporting', 'detail_level' => 'frequency', 'cetak' => 'pdf']))->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(substr($pdf->getContent(), 0, 4))->toBe('%PDF');
    expect(view('pdf.rekap-program-kerja', $view->getData())->render())->toContain('data-recap-level="frequency"', 'Realisasi #');
});

test('invalid level is rejected instead of silently changing presentation', function ($level) {
    $f = rekapSummaryFixture(); $this->actingAs($f['user']);
    $this->get(route('program-kerja.cetak-rekap', ['detail_level' => $level]))->assertStatus(422);
})->with(['execution', 'unknown', 'array' => [['frequency']]]);

test('all detail outputs reject an unavailable unit selection', function (string $format) {
    $f = rekapSummaryFixture(); $this->actingAs($f['user']);
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    $f['user']->syncRoles([$role]); session(['active_role' => 'KEPALA_UNIT']);
    $this->get(route('program-kerja.cetak-rekap', ['organization' => $f['org']->id, 'detail_level' => 'frequency', 'cetak' => $format]))->assertForbidden();
})->with(['html', 'pdf', 'excel']);

test('frequency hierarchy follows selected historical year and rereads updated LPJ amounts', function () {
    $f = rekapSummaryFixture(); $this->actingAs($f['user']);
    DB::table('tahun_pelajaran')->where('id', $f['tp']->id)->update(['is_active' => false]);
    DB::table('tahun_pelajaran')->insert(['tahun_pelajaran' => '2027/2028', 'is_active' => true]);
    $params = ['detail_level' => 'frequency', 'budget_phase' => 'reporting'];
    expect(rekapLevelView($f, $params)->getData()['recapDetails']['total'])->toBe(1085500.0);
    DB::table('realisasi_anggarans')->where('id_tgl_frekuensi', $f['freq']->id)->update(['total' => 123.45678]);
    expect(rekapLevelView($f, $params)->getData()['recapDetails']['total'])->toBe(123.45678);
});

test('detail query count stays bounded when more event records are included', function () {
    $f = rekapSummaryFixture(); $this->actingAs($f['user']);
    $params = ['detail_level' => 'frequency', 'budget_phase' => 'reporting', 'only_budgeted' => false];
    rekapLevelView($f, $params);
    DB::enableQueryLog(); DB::flushQueryLog();
    rekapLevelView($f, $params);
    $one = count(DB::getQueryLog()); DB::disableQueryLog();
    for ($i = 0; $i < 8; $i++) {
        DB::table('tanggal_pelaksanaan_kegiatan')->insert(['id_program_kerja' => $f['pk']->id, 'nama_kegiatan' => 'Extra '.$i, 'frekuensi' => 3, 'is_active' => true]);
    }
    DB::enableQueryLog(); DB::flushQueryLog();
    $data = rekapLevelView($f, $params)->getData();
    expect($data['recapDetails']['projects'][0]['events'])->toHaveCount(9)
        ->and(count(DB::getQueryLog()))->toBeLessThanOrEqual($one + 2);
    DB::disableQueryLog();
});

test('conflicting request frequency is rejected rather than assigned to an invented event date', function () {
    $f = rekapSummaryFixture(); $this->actingAs($f['user']);
    $otherEvent = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId(['id_program_kerja' => $f['pk']->id, 'nama_kegiatan' => 'Other event', 'is_active' => true]);
    $frequency = DB::table('tanggal_frekuensi_pelaksanaan_projects')->insertGetId(['id_tanggal_pelaksanaan_kegiatan' => $otherEvent, 'tanggal_mulai' => '2026-09-12']);
    DB::table('pengajuan_pencairan_anggarans')->where('id_tanggal_pelaksanaan_kegiatan', $f['event']->id)->update(['id_tgl_frekuensi' => $frequency]);
    rekapLevelView($f, ['detail_level' => 'frequency', 'budget_phase' => 'preparation']);
})->throws(DomainException::class, 'Frekuensi transaksi tidak sesuai event sumber');

test('empty selections still render hierarchy and both Excel sheets without fabricated rows', function () {
    $f = rekapSummaryFixture(); $this->actingAs($f['user']);
    $params = ['detail_level' => 'frequency', 'budget_phase' => 'reporting', 'organization' => $f['otherOrg']->id];
    $view = rekapLevelView($f, $params); $data = $view->getData();
    expect($data['recapDetails']['projects'])->toBeEmpty()->and($data['recapDetails']['total'])->toBe(0.0)
        ->and($view->render())->toContain('Tidak ada project pada filter aktif.');
    $response = $this->get(route('program-kerja.cetak-rekap', ['tahun_ajaran' => $f['tp']->id, ...$params, 'cetak' => 'excel']))->assertOk();
    $book = IOFactory::load($response->baseResponse->getFile()->getPathname());
    expect($book->getSheetCount())->toBe(2)->and((float) $book->getSheet(1)->getCell('H5')->getValue())->toBe(0.0);
    $book->disconnectWorksheets();
});

test('detail builder rejects an unauthorized project even when it has no event records', function () {
    $f = rekapSummaryFixture(); $this->actingAs($f['user']);
    $data = rekapLevelView($f, ['budget_phase' => 'reporting'])->getData();
    $data['programKerjas'][0]->setRelation('tanggalPelaksanaanKegiatan', collect());
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    $f['user']->syncRoles([$role]); session(['active_role' => 'KEPALA_UNIT']);
    app(\App\Services\Budget\RekapBudgetDetails::class)->build($data['programKerjas'], collect(), 'reporting', 'frequency', false, false, true, true, collect(), collect());
})->throws(\Symfony\Component\HttpKernel\Exception\HttpException::class);

test('project table nests each event and frequency under its own parent in HTML and PDF', function (string $level, string $channel) {
    $f = rekapSummaryFixture(); $this->actingAs($f['user']);
    // Add a second authorized project to catch details appended after the entire project list.
    $second = DB::table('program_kerja')->insertGetId([
        'nama_program_kerja' => 'Second project', 'id_organization' => $f['org']->id,
        'id_tahun_pelajaran' => $f['tp']->id, 'status_approval' => $f['pk']->getRawOriginal('status_approval'),
    ]);
    $secondEvent = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
        'id_program_kerja' => $second, 'nama_kegiatan' => 'Second event', 'is_active' => true,
    ]);
    $view = rekapLevelView($f, ['detail_level' => $level, 'budget_phase' => 'reporting', 'only_budgeted' => false]);
    $html = $channel === 'pdf' ? view('pdf.rekap-program-kerja', $view->getData())->render() : $view->render();
    $dom = new DOMDocument; @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
    $table = '//table[contains(concat(" ",normalize-space(@class)," ")," recap-project-table ")]';
    expect($xpath->query($table))->toHaveCount(1);
    $rows = $xpath->query($table.'/tbody/tr[@data-recap-level]');
    $currentProject = null; $currentEvent = null; $counts = [];
    foreach ($rows as $row) {
        $type = $row->getAttribute('data-recap-level');
        $id = $row->getAttribute('data-project-id');
        $counts[$type] = ($counts[$type] ?? 0) + 1;
        if ($type === 'project') {
            $currentProject = $id; $currentEvent = null;
        } else {
            expect($id)->toBe($currentProject);
            if ($type === 'event') $currentEvent = $row->getAttribute('data-event-id');
            else expect($row->getAttribute('data-event-id'))->toBe($currentEvent);
        }
        $columns = 0;
        foreach ($xpath->query('./td|./th', $row) as $cell) $columns += $cell->hasAttribute('colspan') ? (int) $cell->getAttribute('colspan') : 1;
        expect($columns)->toBe(9);
    }
    expect($counts['project'])->toBe(2);
    if ($level === 'project') expect($counts)->not->toHaveKey('event');
    else {
        expect($counts['event'])->toBe(2);
        if ($level === 'frequency') expect($counts['frequency'])->toBe(1)->and($counts['transaction'])->toBe(1);
        else expect($counts)->not->toHaveKey('frequency');
    }
    expect($xpath->query('//section[contains(@class,"recap-hierarchy")]'))->toHaveCount(0);
})->with(['project', 'event', 'frequency'])->with(['html', 'pdf']);

test('main Excel sheet nests numeric detail rows and keeps the project subtotal unchanged', function (string $level) {
    $f = rekapSummaryFixture(); $this->actingAs($f['user']);
    $response = $this->get(route('program-kerja.cetak-rekap', [
        'tahun_ajaran' => $f['tp']->id, 'budget_filter' => 'show_all', 'budget_phase' => 'reporting',
        'detail_level' => $level, 'cetak' => 'excel',
    ]))->assertOk();
    // The export's last sheet installs a process-wide binder for its text identifiers.
    // Reset it before reading: numeric XLSX cells without an explicit type use this binder.
    \PhpOffice\PhpSpreadsheet\Cell\Cell::setValueBinder(new \PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder);
    $book = IOFactory::load($response->baseResponse->getFile()->getPathname());
    $sheet = $book->getSheet(0); $parent = null; $event = null; $frequency = null; $subtotal = null;
    expect($sheet->getShowSummaryBelow())->toBeFalse();
    for ($row = 1; $row <= $sheet->getHighestRow(); $row++) {
        $label = (string) $sheet->getCell('C'.$row)->getValue();
        if ($label === $f['pk']->nama_program_kerja) $parent = $row;
        if (str_starts_with($label, 'Event #'.$f['event']->id.' — ')) {
            $event = $row;
            expect($sheet->getCell('D'.$row)->getDataType())->toBe('n')
                ->and((float) $sheet->getCell('D'.$row)->getValue())->toBe(1085500.0)
                ->and($sheet->getRowDimension($row)->getOutlineLevel())->toBe(1);
        }
        if (str_starts_with($label, 'Frekuensi #'.$f['freq']->id.' / ')) {
            $frequency = $row;
            expect($sheet->getRowDimension($row)->getOutlineLevel())->toBe(2);
        }
        if ($sheet->getCell('A'.$row)->getValue() === 'SUBTOTAL PROJECT') $subtotal = $row;
    }
    expect($parent)->not->toBeNull()->and($event)->toBe($parent + 1)->and($subtotal)->toBeGreaterThan($event)
        ->and((float) $sheet->getCell('D'.$subtotal)->getValue())->toBe(1085500.0);
    if ($level === 'frequency') expect($frequency)->toBe($event + 1);
    else expect($frequency)->toBeNull();
    $book->disconnectWorksheets();
})->with(['event', 'frequency']);
