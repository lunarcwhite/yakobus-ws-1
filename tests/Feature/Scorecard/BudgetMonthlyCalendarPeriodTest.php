<?php

namespace Tests\Feature\Scorecard;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Filament\Widgets\Anggaran\AnggaranPerBulanChart;
use App\Models\AnggaranProgramKerja;
use App\Models\HonorEkskur;
use App\Models\HonorNonEkskur;
use App\Models\PengajuanHonor;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\RincianItemPencairanAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\BudgetStat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../../Fixtures/BudgetSyncSchema.php';

beforeEach(fn () => createBudgetSyncSchema());

test('monthly budget keeps actual event years and out of academic period amounts in chronological chart series', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    foreach (['2026-04-01' => 77900000, '2026-05-04' => 3680000, '2027-05-03' => 21800000,
        '2026-06-01' => 15000000, '2027-06-11' => 17005000] as $date => $amount) {
        $event = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $f['pk']->id,
            'nama_kegiatan' => 'Kegiatan '.$date, 'tanggal_mulai_kegiatan' => $date, 'frekuensi' => 0]);
        $line = AnggaranProgramKerja::create(['id_program_kerja' => $f['pk']->id,
            'id_tanggal_pelaksanaan_kegiatan' => $event->id, 'id_item_anggaran' => $f['lines']['spp']->id_item_anggaran,
            'id_sumber_dana' => $f['lines']['spp']->id_sumber_dana, 'harga_satuan' => $amount,
            'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1]);
        if ($date === '2026-04-01') {
            $submission = PengajuanPencairanAnggaran::create(['id_tanggal_pelaksanaan_kegiatan' => $event->id,
                'jenis_pencairan_anggaran' => 'Transfer Langsung', 'total_pencairan' => 936400,
                'created_at' => '2026-09-01', 'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE]);
            RincianItemPencairanAnggaran::create(['id_pencairan_anggaran' => $submission->id,
                'id_anggaran' => $line->id, 'jumlah_pengajuan' => 936400]);
        }
    }
    $filters = ['tahun_pelajaran' => $f['tp']->id];
    $months = BudgetStat::getBudgetPhasesPerMonth($filters);
    expect($months->pluck('name')->all())->toBe(['April 2026', 'May 2026', 'June 2026', 'September 2026', 'May 2027', 'June 2027'])
        ->and($months->keyBy('name')['April 2026']['persiapan'])->toBe(936400.0)
        ->and($months->keyBy('name')['May 2026']['perencanaan'])->toBe(3680000.0)
        ->and($months->keyBy('name')['May 2027']['perencanaan'])->toBe(21800000.0)
        ->and($months->where('outside_academic_period', true)->pluck('name')->all())->toBe(['April 2026', 'May 2026', 'June 2026']);
    foreach (['desain', 'perencanaan', 'persiapan', 'pelaksanaan', 'pelaporan'] as $phase) {
        expect($months->sum($phase))->toEqualWithDelta(BudgetStat::getBudgetPhasesPerCategory($filters)->sum($phase), 0.000001);
    }
    $component = \Livewire\Livewire::test(AnggaranPerBulanChart::class, ['pageFilters' => $filters])->assertSuccessful();
    $options = $component->get('options');
    expect($options['xaxis']['categories'])->toBe(['April 2026 *', 'May 2026 *', 'June 2026 *', 'September 2026', 'May 2027', 'June 2027'])
        ->and($options['series'][2]['data'][0])->toBe(['x' => 'April 2026 *', 'y' => 936400.0]);
    $widget = new AnggaranPerBulanChart;
    $widget->pageFilters = $filters;
    expect((new \ReflectionMethod($widget, 'getSubheading'))->invoke($widget))->toContain('Bukan arus kas bulanan', '* Di luar periode tahun pelajaran');

    $this->travelTo(\Carbon\Carbon::parse('2027-05-10'));
    $scorecard = \App\Utils\Scorecard\ScorecardDetailHelper::getDetailData('budget_pelaporan');
    expect(collect($scorecard['monthly'])->where('is_current', true)->pluck('name')->all())->toBe(['May 2027']);
    $this->travelBack();

    // A calendar display change must not exclude the early events from official totals.
    $detail = \App\Utils\Scorecard\BudgetScorecardDetailHelper::getDetailData('planning', $filters);
    $controller = app(\App\Http\Controllers\Cetak\CetakProgramKerjaController::class);
    $request = \Illuminate\Http\Request::create($detail['cta_url']);
    $data = $controller->cetakRekap($request)->getData();
    expect((float) $data['subTotalSemuaProject'])->toEqualWithDelta($months->sum('perencanaan'), 0.000001);
    $directory = storage_path('framework/testing/budget-monthly-period');
    \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
    $xlsx = \Maatwebsite\Excel\Facades\Excel::raw(new \App\Exports\RekapProgramKerjaExport($data), \Maatwebsite\Excel\Excel::XLSX);
    file_put_contents($directory.'/planning.xlsx', $xlsx);
    $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($directory.'/planning.xlsx')->getActiveSheet();
    $project = collect($sheet->toArray(null, true, false))->first(fn ($row) => $row[2] === $f['pk']->nama_program_kerja);
    expect((float) $project[3])->toEqualWithDelta($months->sum('perencanaan'), 0.000001);
    $request->merge(['cetak' => 'pdf']);
    $pdf = $controller->cetakRekap($request)->getContent();
    expect($pdf)->toStartWith('%PDF-');
    file_put_contents($directory.'/planning.pdf', $pdf);
});

test('monthly honor uses submission year separately from the event year and keeps missing years explicit', function () {
    $f = budgetSyncFixture();
    $this->actingAs($f['user']);
    foreach ([2026 => 135, 2027 => 235, '' => 35] as $year => $amount) {
        $honorId = DB::table('rincian_honor')->insertGetId(['id_tanggal_pelaksanaan_kegiatan' => $f['event']->id,
            'id_anggaran_program_kerja' => $f['lines']['spp']->id, 'jumlah_honor' => $amount, 'bulan' => '9']);
        PengajuanHonor::create(['honorable_type' => HonorNonEkskur::class, 'honorable_id' => $honorId,
            'id_organization' => $f['org']->id, 'bulan' => '9', 'tahun' => $year === '' ? null : $year,
            'total_amount' => $amount, 'status_approval' => StatusApprovalProposal::DIAJUKAN_KE_FINANCE]);
        $honor = Model::unguarded(fn () => HonorEkskur::withoutEvents(fn () => HonorEkskur::create([
            'id_program_kerja' => $f['pk']->id, 'id_organization' => $f['org']->id, 'bulan' => 9, 'fee' => 100])));
        PengajuanHonor::create(['honorable_type' => HonorEkskur::class, 'honorable_id' => $honor->id,
            'source' => 'Ekskur', 'id_organization' => $f['org']->id, 'bulan' => '9',
            'tahun' => $year === '' ? null : $year, 'fee' => 100, 'total_amount' => 100,
            'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE]);
    }
    foreach ([2026, null] as $year) {
        PengajuanHonor::create(['source' => 'Bina Prestasi Akademik', 'id_organization' => $f['org']->id,
            'bulan' => '9', 'tahun' => $year, 'fee' => 200, 'total_amount' => 200, 'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE]);
    }
    $filters = ['tahun_pelajaran' => $f['tp']->id];
    $months = BudgetStat::getBudgetPhasesPerMonth($filters)->keyBy('name');
    expect($months->keys()->all())->toBe(['September 2026', 'September 2027', 'September (tahun belum diisi)'])
        ->and($months['September 2026']['persiapan'])->toBe(435.0)
        ->and($months['September 2027']['persiapan'])->toBe(335.0)
        ->and($months['September (tahun belum diisi)']['persiapan'])->toBe(335.0)
        ->and($months->sum('persiapan'))->toBe(1105.0)
        ->and($months->sum('pelaporan'))->toBe(700.0);
});
