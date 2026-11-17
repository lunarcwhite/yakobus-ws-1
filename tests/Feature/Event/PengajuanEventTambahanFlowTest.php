<?php

use App\Enums\StatusActiveEvent;
use App\Enums\StatusApproval;
use App\Enums\StatusPengajuanEventTambahan as Status;
use App\Models\AnggaranProgramKerja;
use App\Models\Employee;
use App\Models\PengajuanEventTambahan;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\Event\PengajuanEventTambahanService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

beforeEach(require __DIR__.'/../../Fixtures/EventTambahanSchema.php');

beforeEach(function () {
    $this->fixture = \Tests\Feature\Scorecard\budgetSyncFixture('UNIT');
    $this->unit = $this->fixture['user'];
    $this->unit->organizations()->sync([$this->fixture['org']->id]);
    $this->project = $this->fixture['pk'];
    $this->service = app(PengajuanEventTambahanService::class);
    Role::firstOrCreate(['name' => 'PIC_EVENT', 'guard_name' => 'web']);
    $this->actingAs($this->unit);
    $this->head = User::create(['name' => 'Kepala Unit', 'email' => 'head@example.test']);
    $this->head->assignRole(Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']));
    $this->head->organizations()->attach($this->fixture['org']->id);
    $this->ed = User::create(['name' => 'ED', 'email' => 'ed@example.test']);
    $this->ed->assignRole(Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']));
    $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test']);
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']));
    $employee = Employee::create(['nama' => 'PIC Event', 'user_id' => $this->unit->id]);
    DB::table('status_warna_kegiatans')->insert(['id' => 1, 'status' => 'MERAH - Blocking']);
    foreach (['satuan_kuantitas' => 'satuan_kuantitas', 'satuan_frekuensis' => 'satuan_frekuensi', 'satuan_volumes' => 'satuan_volume'] as $table => $field) {
        DB::table($table)->insert(['id' => 1, $field => 'Satuan']);
    }
    $this->input = ['data_event' => [
        'nama_kegiatan' => 'Kegiatan Tambahan', 'alasan' => 'Kebutuhan baru siswa',
        'tanggal_mulai_kegiatan' => '2026-11-16', 'tanggal_selesai_kegiatan' => '2026-11-20',
        'jam_mulai' => '09:00', 'jam_selesai' => '11:00', 'frekuensi' => 0,
        'pelaksanaan_termasuk_hari_weekend' => false, 'lokasi_kegiatan' => 'Aula',
        'id_status_warna_kegiatan' => 1, 'peserta' => [],
    ], 'tanpa_anggaran' => true, 'anggaran' => []];
    $this->budget = [
        'id_item_anggaran' => $this->fixture['lines']['spp']->id_item_anggaran,
        'id_sumber_dana' => $this->fixture['lines']['spp']->id_sumber_dana,
        'q1_kuantitas' => 2, 'q2_frekuensi' => 3, 'q3_volume' => 1,
        'id_satuan_kuantitas' => 1, 'id_satuan_frekuensi' => 1, 'id_satuan_volume' => 1,
        'harga_satuan' => '123.12345', 'total_budget_line' => 999999,
    ];
});

test('complete no budget flow creates exactly one continuous event only after ED and requires proposal', function () {
    $before = TanggalPelaksanaanKegiatan::count();
    $grade = DB::table('jenjang')->insertGetId(['jenjang' => 'SMP']);
    $group = DB::table('satuan_peserta')->insertGetId(['satuan_peserta' => 'Siswa']);
    $this->input['data_event']['peserta'] = [['id_jenjang' => $grade, 'id_satuan_peserta' => $group, 'jumlah_peserta' => null]];
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    expect(TanggalPelaksanaanKegiatan::count())->toBe($before);
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    expect(TanggalPelaksanaanKegiatan::count())->toBe($before);
    $this->service->reviewEd($this->ed, $request->id, true);
    $this->service->reviewEd($this->ed, $request->id, true);
    $event = $request->fresh()->event;
    expect(TanggalPelaksanaanKegiatan::count())->toBe($before + 1)
        ->and($this->unit->fresh()->hasRole('PIC_EVENT'))->toBeFalse()
        ->and($event->id_employee)->toBeNull()
        ->and($event->tanggalFrekuensiPelaksanaanProject()->whereNotNull('id_employee')->exists())->toBeFalse()
        ->and($event->is_event_tambahan)->toBeTrue()
        ->and($event->approvalProposal()->exists())->toBeFalse()
        ->and($event->anggaranProgramKerja()->count())->toBe(0)
        ->and($event->sasaranPeserta()->sole()->id_jenjang)->toBe($grade)
        ->and($event->sasaranPeserta()->sole()->jumlah_peserta)->toBeNull()
        ->and($event->tanggalFrekuensiPelaksanaanProject()->sole()->tanggal_selesai)->toBe('2026-11-20')
        ->and($request->fresh()->status)->toBe(Status::DISETUJUI)
        ->and($request->riwayat()->count())->toBe(4);
});

test('budget is isolated until approval and ED snapshot survives later planning edits', function () {
    $this->input['tanpa_anggaran'] = false;
    $this->input['anggaran'] = [$this->budget];
    $before = AnggaranProgramKerja::sum('total_budget_line');
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    expect(AnggaranProgramKerja::sum('total_budget_line'))->toEqual($before);
    $this->service->reviewEd($this->ed, $request->id, true);
    $line = $request->fresh()->event->anggaranProgramKerja()->sole();
    // Simulate PIC assignment during Planning before testing budget editing permissions.
    $request->fresh()->event->update(['id_employee' => Employee::where('user_id', $this->unit->id)->sole()->id]);
    $this->unit->assignRole('PIC_EVENT');
    $this->actingAs($this->unit->fresh());
    $manager = new \App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\AnggaranProgramKerjaRelationManager;
    (new ReflectionProperty($manager, 'ownerRecord'))->setValue($manager, $request->fresh()->event);
    expect($manager->isReadOnly())->toBeFalse();
    expect((float) $line->total_budget_line)->toBe(738.7407)->and($line->input_phase)->toBe('Planning');
    $line->update(['harga_satuan' => 200]);
    $snapshot = $request->riwayat()->where('aksi', 'setujui_ed')->sole()->snapshot;
    DB::table('item_anggaran')->where('id', $this->budget['id_item_anggaran'])->update(['nama_item_anggaran' => 'Nama item baru']);
    expect((float) $snapshot['anggaran'][0]['total_budget_line'])->toBe(738.7407)
        ->and($request->riwayat()->where('aksi', 'setujui_ed')->sole()->snapshot['labels']['items'][$this->budget['id_item_anggaran']])->toBe('Item spp')
        ->and($this->project->fresh()->status_approval)->toBe(StatusApproval::DIAPPROVE_PLH);
    $history = $request->riwayat()->where('aksi', 'setujui_ed')->sole();
    expect(fn () => $history->update(['catatan' => 'Diganti']))->toThrow(DomainException::class);
    expect(fn () => $history->delete())->toThrow(DomainException::class);
});

test('ED rejection requires note and every resubmission returns through head', function () {
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    expect(fn () => $this->service->reviewEd($this->ed, $request->id, false, ' '))->toThrow(ValidationException::class);
    $this->service->reviewEd($this->ed, $request->id, false, 'Perbaiki alasan');
    $this->input['data_event']['alasan'] = 'Alasan revisi';
    $this->service->saveDraft($this->unit, $this->project->id, $this->input, $request->id, 1);
    $this->service->submit($this->unit, $request->id);
    expect($request->fresh()->status)->toBe(Status::MENUNGGU_KEPALA_UNIT)
        ->and($request->fresh()->version)->toBe(2)
        ->and($request->riwayat()->where('aksi', 'tolak_ed')->sole()->snapshot['data_event']['alasan'])->toBe('Kebutuhan baru siswa');
    expect(fn () => $this->service->reviewEd($this->ed, $request->id, true))->toThrow(ValidationException::class);
});

test('stale edits locked requests unauthorized roles and cross unit mutations are rejected', function () {
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    expect(fn () => $this->service->saveDraft($this->unit, $this->project->id, $this->input, $request->id, 0))->toThrow(ValidationException::class);
    $this->service->submit($this->unit, $request->id);
    expect(fn () => $this->service->saveDraft($this->unit, $this->project->id, $this->input, $request->id, 1))->toThrow(AuthorizationException::class);
    expect(fn () => $this->service->reviewEd($this->unit, $request->id, true))->toThrow(AuthorizationException::class);
    $this->head->organizations()->sync([$this->fixture['otherOrg']->id]);
    expect(fn () => $this->service->reviewUnit($this->head, $request->id, true))->toThrow(AuthorizationException::class);
    expect($request->fresh()->status)->toBe(Status::MENUNGGU_KEPALA_UNIT);
});

test('generation failure rolls back event budget and approval and retry succeeds', function () {
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    $before = TanggalPelaksanaanKegiatan::count();
    $this->mock(\App\Utils\Event\GenerateOccuranceDatesProject::class)->shouldReceive('execute')->once()->andThrow(new RuntimeException('generator unavailable'));
    expect(fn () => $this->service->reviewEd($this->ed, $request->id, true))->toThrow(RuntimeException::class);
    expect(TanggalPelaksanaanKegiatan::count())->toBe($before)->and($request->fresh()->status)->toBe(Status::MENUNGGU_ED);
    app()->forgetInstance(\App\Utils\Event\GenerateOccuranceDatesProject::class);
    $this->service->reviewEd($this->ed, $request->id, true);
    expect(TanggalPelaksanaanKegiatan::count())->toBe($before + 1);
});

test('all frequency variants generate schedules in transaction', function (int $frequency, int $count) {
    $this->input['data_event'] = array_replace($this->input['data_event'], [
        'frekuensi' => $frequency, 'tanggal_selesai_kegiatan' => '2027-02-16', 'hari1' => 'Senin', 'hari2' => 'Kamis',
    ]);
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    $this->service->reviewEd($this->ed, $request->id, true);
    expect($request->fresh()->event->tanggalFrekuensiPelaksanaanProject()->count())->toBe($count);
})->with([[0, 1], [1, 67], [2, 14], [3, 4], [4, 27], [5, 2], [6, 2], [7, 7]]);

test('admin cancellation and archive preserve origin and financial dependencies', function () {
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    $this->service->reviewEd($this->ed, $request->id, true);
    expect(fn () => $this->service->remove($this->unit, $request->id, 'Hapus'))->toThrow(AuthorizationException::class);
    $event = $request->fresh()->event;
    $this->service->remove($this->admin, $request->id, 'Dibatalkan pimpinan', true);
    expect($event->fresh()->is_active)->toBe(StatusActiveEvent::NON_ACTIVE)
        ->and($event->fresh()->is_event_tambahan)->toBeTrue()
        ->and($event->pengajuanEventTambahan()->sole()->trashed())->toBeTrue()
        ->and($request->riwayat()->latest('id')->first()->aksi)->toBe('hapus_pengajuan');
});

test('real Filament queue and detail render request history and decision forms', function () {
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $queue = \Livewire\Livewire::test(\App\Filament\Resources\PengajuanEventTambahans\Pages\ListPengajuanEventTambahans::class)
        ->assertSuccessful()->assertSee('Kegiatan Tambahan')->assertSee('Draf')->assertSee('16 Nov 2026')->assertSee('20 Nov 2026');
    $detail = \Livewire\Livewire::test(\App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan::class, ['record' => $request->id])
        ->assertSuccessful()->assertSee('Riwayat pengajuan')->assertSee('Kebutuhan baru siswa')
        ->assertSee('Detail Pengajuan Event Tambahan')->assertSee('Jadwal pelaksanaan')
        ->assertSee('Target peserta')->assertSee('Total budget pengajuan')
        ->mountAction('revisiEventTambahan')->assertHasNoActionErrors();
    $directory = storage_path('framework/testing/event-tambahan');
    \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
    file_put_contents($directory.'/detail.html', $detail->html());
    file_put_contents($directory.'/queue.html', $queue->html());
});

test('project relation list renders only its own submissions and project entry action creates request', function () {
    $this->input['data_event']['frekuensi'] = 1;
    $this->unit->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('ViewAny:ProgramKerja', 'web'));
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    \Livewire\Livewire::test(\App\Filament\Resources\ProgramKerjas\RelationManagers\PengajuanEventTambahanRelationManager::class, [
        'ownerRecord' => $this->project, 'pageClass' => \App\Filament\Resources\ProgramKerjas\Pages\ViewProgramKerja::class,
    ])->assertSuccessful()->assertSee('Kegiatan Tambahan');
    $action = \App\Filament\Actions\EventTambahanAction::make()->record($this->project);
    expect($action->isVisible())->toBeTrue();
    expect($action->getUrl())->toBe(\App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('ajukan-event-tambahan', ['record' => $this->project]));
    \Livewire\Livewire::test(\App\Filament\Resources\ProgramKerjas\Pages\AjukanEventTambahan::class, ['record' => $this->project->id])
        ->assertSuccessful()->fillForm(\App\Filament\Components\Schema\EventTambahanBudgetFormData::fromInput($this->input))->callAction('submitRequest')->assertHasNoFormErrors()->assertRedirect();
    expect(PengajuanEventTambahan::where('status', Status::MENUNGGU_KEPALA_UNIT)->count())->toBe(1)
        ->and(TanggalPelaksanaanKegiatan::count())->toBe(1);
});

test('invalid event and budget data fail explicitly without creating request', function (string $path, mixed $value) {
    $this->input['tanpa_anggaran'] = false;
    $this->input['anggaran'] = [$this->budget];
    data_set($this->input, $path, $value);
    expect(fn () => $this->service->saveDraft($this->unit, $this->project->id, $this->input))->toThrow(ValidationException::class);
    expect(PengajuanEventTambahan::count())->toBe(0)->and(TanggalPelaksanaanKegiatan::count())->toBe(1);
})->with([
    ['data_event.frekuensi', 'abc'], ['data_event.frekuensi', null],
    ['data_event.frekuensi', true], ['data_event.frekuensi', 1.0],
    ['data_event.frekuensi', '+1'], ['data_event.frekuensi', ' 1 '],
    ['data_event.tanggal_selesai_kegiatan', '2026-11-15'],
    ['anggaran.0.q1_kuantitas', null], ['anggaran.0.q2_frekuensi', 0], ['anggaran.0.q3_volume', -1],
    ['anggaran.0.q1_kuantitas', true],
    ['anggaran.0.harga_satuan', '1.123456'], ['anggaran.0.harga_satuan', -10],
    ['anggaran.0.id_satuan_kuantitas', 999], ['anggaran.0.id_item_anggaran', 999],
    ['anggaran.0.id_sumber_dana', null], ['tanpa_anggaran', true],
]);

test('real Filament budget form executes totals and options then submits and ED approves', function () {
    foreach (['ViewAny:TanggalPelaksanaanKegiatan', 'View:TanggalPelaksanaanKegiatan'] as $permission) {
        $this->ed->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($permission, 'web'));
    }
    $this->input['tanpa_anggaran'] = false;
    $this->input['anggaran'] = [$this->budget];
    $this->input['data_event']['frekuensi'] = 4;
    $this->input['data_event']['hari1'] = 'Senin';
    $this->input['data_event']['hari2'] = 'Kamis';
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    \Livewire\Livewire::test(\App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan::class, ['record' => $request->id])
        ->mountAction('revisiEventTambahan')->assertSee('738')->assertSee('Hari pertama')
        ->setActionData(\App\Filament\Components\Schema\EventTambahanBudgetFormData::fromInput($this->input) + ['version' => 1])->callMountedAction(['submit' => true])
        ->assertHasNoActionErrors();
    expect($request->fresh()->status)->toBe(Status::MENUNGGU_KEPALA_UNIT);
    $this->actingAs($this->head);
    \Livewire\Livewire::test(\App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan::class, ['record' => $request->id])
        ->callAction('setujui_unit', data: ['catatan' => 'Kebutuhan sah'])->assertHasNoActionErrors();
    expect($request->fresh()->status)->toBe(Status::MENUNGGU_ED);
    $this->actingAs($this->ed);
    \Livewire\Livewire::test(\App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan::class, ['record' => $request->id])
        ->callAction('setujui_ed', data: ['catatan' => 'Disetujui'])->assertHasNoActionErrors()->assertActionHidden('bukaEvent');
    expect($request->fresh()->event->is_event_tambahan)->toBeTrue();
});

test('safe physical deletion preserves approval snapshot and cannot recreate event on retry', function () {
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    $this->service->reviewEd($this->ed, $request->id, true);
    $eventId = $request->fresh()->id_tanggal_pelaksanaan_kegiatan;
    $event = $request->fresh()->event;
    expect(fn () => $event->delete())->toThrow(ValidationException::class);
    $replica = $event->replicate();
    expect(array_key_exists('is_event_tambahan', $replica->getAttributes()))->toBeFalse()
        ->and($event->is_event_tambahan)->toBeTrue();
    expect(fn () => $event->update(['is_event_tambahan' => false]))->toThrow(ValidationException::class);
    $this->service->deleteEvent($this->admin, $eventId, 'Event tidak dipakai');
    expect(TanggalPelaksanaanKegiatan::find($eventId))->toBeNull()
        ->and($request->fresh()->id_tanggal_pelaksanaan_kegiatan)->toBeNull()
        ->and($request->riwayat()->where('aksi', 'hapus_event')->sole()->snapshot['event_id'])->toBe($eventId);
    expect(fn () => $this->service->reviewEd($this->ed, $request->id, true))->toThrow(ValidationException::class);
});

test('safe physical deletion refuses proposal and preserves every record', function () {
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    $this->service->reviewEd($this->ed, $request->id, true);
    $eventId = $request->fresh()->id_tanggal_pelaksanaan_kegiatan;
    DB::table('approval_proposal')->insert(['id_program_kerja' => $this->project->id, 'id_tanggal_pelaksanaan_kegiatan' => $eventId]);
    expect(fn () => $this->service->deleteEvent($this->admin, $eventId, 'Tidak boleh'))->toThrow(ValidationException::class);
    expect(TanggalPelaksanaanKegiatan::find($eventId))->not->toBeNull()
        ->and($request->fresh()->status)->toBe(Status::DISETUJUI)
        ->and(DB::table('approval_proposal')->where('id_tanggal_pelaksanaan_kegiatan', $eventId)->count())->toBe(1);
    $this->actingAs($this->admin);
    \Livewire\Livewire::test(\App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan::class, ['record' => $request->id])
        ->callAction('hapusEvent', data: ['catatan' => 'Uji penolakan aman'])
        ->assertNotified('Pengajuan belum dapat diproses');
    expect($request->fresh()->event)->not->toBeNull();
});

test('approved addition reaches calendar and planning reports while draft and Design stay isolated', function () {
    $this->actingAs($this->admin);
    $this->input['tanpa_anggaran'] = false;
    $this->input['anggaran'] = [$this->budget];
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $api = app(\App\Http\Controllers\Api\PenjadwalanProjectApiController::class);
    $calendarRequest = \Illuminate\Http\Request::create('/api/projects', 'GET', ['start_date' => '2026-11-18', 'end_date' => '2026-11-18']);
    expect(collect($api->getProject($calendarRequest)->getData(true)['data'])->pluck('nama')->all())->not->toContain('Kegiatan Tambahan');
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    $this->service->reviewEd($this->ed, $request->id, true);
    $event = $request->fresh()->event;
    // Calendar classification is supplied in Planning, as with regular events.
    $event->update(['id_status_warna_kegiatan' => 1]);
    $rows = collect($api->getProject($calendarRequest)->getData(true)['data']);
    expect($rows)->toHaveCount(1)->and($rows->first()['nama'])->toBe('Kegiatan Tambahan')
        ->and($rows->first()['is_event_tambahan'])->toBeTrue()
        ->and($rows->first()['tanggalSelesai'])->toBe('2026-11-20')
        ->and(\App\Utils\Budget\BudgetPhaseCalculator::getDesignBudget($event))->toBe(0.0)
        ->and(\App\Utils\Budget\BudgetPhaseCalculator::getPlanningBudget($event))->toBe(738.7407)
        ->and(\App\Utils\Budget\BudgetPhaseCalculator::getPlanningBudget($event, true, true))->toBe(0.0);
    $scorecard = \App\Utils\Scorecard\BudgetScorecardDetailHelper::getDetailData('planning', [
        'tahun_pelajaran' => $this->fixture['tp']->id, 'budget_filter' => 'exclude_all', 'strict_planning' => false,
    ]);
    expect($scorecard['sources_total'])->toEqualWithDelta(1738.86415, 0.00001);
    $projectApi = app(\App\Http\Controllers\Api\ProjectApiController::class)->getAllProjectTanggalPelaksanaan(\Illuminate\Http\Request::create('/api/project/all/schedule'))->getData(true);
    expect(collect($projectApi['data'][0]['tanggal_pelaksanaan'])->firstWhere('nama_kegiatan', 'Kegiatan Tambahan')['is_event_tambahan'])->toBeTrue();
    $params = ['budget_phase' => 'planning', 'tahun_ajaran' => $this->fixture['tp']->id, 'organization' => $this->fixture['org']->id, 'budget_filter' => 'exclude_all'];
    $preview = $this->get(route('program-kerja.cetak-rekap', $params))->assertOk();
    $preview->assertViewHas('subTotalSemuaProject', fn ($total) => abs((float) $total - 1738.86415) < 0.00001);
    $directory = storage_path('framework/testing/event-tambahan');
    \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
    $pdf = $this->get(route('program-kerja.cetak-rekap', $params + ['cetak' => 'pdf']))->assertOk()->getContent();
    expect($pdf)->toStartWith('%PDF-');
    file_put_contents($directory.'/planning.pdf', $pdf);
    $excel = $this->get(route('program-kerja.cetak-rekap', $params + ['cetak' => 'excel']))->assertOk();
    copy($excel->baseResponse->getFile()->getPathname(), $directory.'/planning.xlsx');
    $rows = collect(\PhpOffice\PhpSpreadsheet\IOFactory::load($directory.'/planning.xlsx')->getActiveSheet()->toArray(null, true, false));
    $projectRow = $rows->first(fn ($row) => ($row[2] ?? null) === $this->project->nama_program_kerja);
    expect((float) $projectRow[3])->toEqualWithDelta(1738.86415, 0.00001);
    $this->service->remove($this->admin, $request->id, 'Dibatalkan untuk uji hilir');
    expect(collect($api->getProject($calendarRequest)->getData(true)['data']))->toHaveCount(0)
        ->and(\App\Utils\Budget\BudgetPhaseCalculator::getPlanningBudget($event))->toBe(0.0);
});

test('ED addition approval ignores 105 percent while the proposal budget check retains the threshold', function (string $additional, bool $exceeds) {
    $this->fixture['org']->update(['anggaran_organization' => 1000]);
    $this->fixture['lines']['spp']->update(['harga_satuan' => 1000]);
    $this->input['tanpa_anggaran'] = false;
    $this->input['anggaran'] = [array_replace($this->budget, ['q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'harga_satuan' => $additional])];
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    $this->service->reviewEd($this->ed, $request->id, true);
    $check = \App\Utils\Budget\UnitBudgetCalculationHelper::checkExceedsLimit($this->fixture['org']->id);
    expect($request->fresh()->status)->toBe(Status::DISETUJUI)->and($check['exceeds'])->toBe($exceeds)
        ->and($this->fixture['org']->fresh()->anggaran_organization)->toEqual(1000)
        ->and($request->fresh()->event->approvalProposal()->exists())->toBeFalse();
})->with([['50', false], ['50.00001', true]]);

test('Kepala Unit rejection requires notes and revised submission returns to its queue', function () {
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    expect(fn () => $this->service->reviewUnit($this->head, $request->id, false, ' '))->toThrow(ValidationException::class);
    $this->service->reviewUnit($this->head, $request->id, false, 'Perjelas jadwal');
    expect($request->fresh()->status)->toBe(Status::DITOLAK_KEPALA_UNIT);
    $this->service->saveDraft($this->unit, $this->project->id, $this->input, $request->id, 1);
    $this->service->submit($this->unit, $request->id);
    expect($request->fresh()->status)->toBe(Status::MENUNGGU_KEPALA_UNIT)
        ->and($request->riwayat()->where('aksi', 'tolak')->sole()->catatan)->toBe('Perjelas jadwal')
        ->and(TanggalPelaksanaanKegiatan::count())->toBe(1);
});

test('only an assigned PIC Project can submit using the PIC role', function () {
    $pic = User::create(['name' => 'PIC Project', 'email' => 'pic-project@example.test']);
    $pic->assignRole(Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']));
    expect($this->service->canSubmit($pic, $this->project))->toBeFalse();
    $employee = Employee::create(['nama' => 'PIC Project', 'user_id' => $pic->id]);
    $pic = $pic->fresh();
    expect($this->service->canSubmit($pic, $this->project))->toBeFalse();
    $role = DB::table('peran')->insertGetId(['peran' => 'PIC Project']);
    $this->project->aktor()->create(['id_employee' => $employee->id, 'id_peran' => $role]);
    expect($this->service->canSubmit($pic, $this->project))->toBeTrue();
    $this->actingAs($pic);
    $request = $this->service->saveDraft($pic, $this->project->id, $this->input);
    $this->service->submit($pic, $request->id);
    expect($request->fresh()->status)->toBe(Status::MENUNGGU_KEPALA_UNIT)
        ->and(\App\Filament\Resources\PengajuanEventTambahans\PengajuanEventTambahanResource::getEloquentQuery()->whereKey($request->id)->exists())->toBeTrue();
});

test('approved addition can submit through the existing proposal handler after planning is complete', function () {
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    $this->service->reviewEd($this->ed, $request->id, true);
    $event = $request->fresh()->event;
    $event->linimasaProgramKerja()->create([
        'rencana_mulai' => '2026-11-12', 'rencana_selesai' => '2026-11-13',
        'id_employee' => Employee::where('user_id', $this->unit->id)->sole()->id, 'input_phase' => 'Planning', 'aktual_selesai' => '2026-11-13',
    ]);
    $this->actingAs($this->unit->fresh());
    $page = new \App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewTanggalPelaksanaanKegiatan;
    (new ReflectionProperty($page, 'record'))->setValue($page, $event);
    $actions = collect((new ReflectionMethod($page, 'getHeaderActions'))->invoke($page))->flatMap(fn ($action) => $action instanceof \Filament\Actions\ActionGroup ? array_values($action->getFlatActions()) : [$action]);
    $submit = $actions->first(fn ($action) => $action->getName() === 'submit_event')->record($event);
    expect($submit->isVisible())->toBeTrue()->and($submit->isDisabled())->toBeFalse();
    $submit->evaluate($submit->getActionFunction(), ['record' => $event]);
    expect($event->fresh()->approvalProposal->status_approved)->toBe(\App\Enums\StatusApprovalProposal::DIAJUKAN)
        ->and($request->fresh()->status)->toBe(Status::DISETUJUI)
        ->and($event->fresh()->is_event_tambahan)->toBeTrue();
});

test('submission has no PIC field and ignores supplied PIC before ED approval', function () {
    $this->unit->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('ViewAny:ProgramKerja', 'web'));
    \Livewire\Livewire::test(\App\Filament\Resources\ProgramKerjas\Pages\AjukanEventTambahan::class, ['record' => $this->project->id])
        ->assertFormFieldDoesNotExist('data_event.id_employee');
    $this->input['data_event']['id_employee'] = Employee::where('user_id', $this->unit->id)->sole()->id;
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    expect($request->data_event)->not->toHaveKey('id_employee');
    // Previously stored drafts must also stop assigning PIC when approved.
    $request->update(['data_event' => $this->input['data_event']]);
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    $this->service->reviewEd($this->ed, $request->id, true);
    expect($request->fresh()->event->id_employee)->toBeNull()
        ->and($this->unit->fresh()->hasRole('PIC_EVENT'))->toBeFalse();
});

test('additional event follows Design inputs without location classification or participant group', function () {
    $this->unit->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('ViewAny:ProgramKerja', 'web'));
    \Livewire\Livewire::test(\App\Filament\Resources\ProgramKerjas\Pages\AjukanEventTambahan::class, ['record' => $this->project->id])
        ->assertFormFieldDoesNotExist('data_event.lokasi_kegiatan')
        ->assertFormFieldDoesNotExist('data_event.id_status_warna_kegiatan');
    unset($this->input['data_event']['lokasi_kegiatan'], $this->input['data_event']['id_status_warna_kegiatan']);
    $grade = DB::table('jenjang')->insertGetId(['jenjang' => 'SMA']);
    $this->input['data_event']['peserta'] = [['id_jenjang' => $grade, 'jumlah_peserta' => 12]];
    $this->input['data_event']['jam_mulai'] = '23:00';
    $this->input['data_event']['jam_selesai'] = '01:00';
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    $this->service->reviewEd($this->ed, $request->id, true);
    $event = $request->fresh()->event;
    expect($event->lokasi_kegiatan)->toBeNull()->and($event->id_status_warna_kegiatan)->toBeNull()
        ->and($event->sasaranPeserta()->sole()->jumlah_peserta)->toBe(12);
    $this->actingAs($this->unit);
    \Livewire\Livewire::test(\App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan::class, ['record' => $request->id])->assertSuccessful();
});

test('same day event still requires finish time after start time', function () {
    $this->input['data_event']['tanggal_selesai_kegiatan'] = $this->input['data_event']['tanggal_mulai_kegiatan'];
    $this->input['data_event']['jam_selesai'] = '08:00';
    expect(fn () => $this->service->saveDraft($this->unit, $this->project->id, $this->input))->toThrow(ValidationException::class);
});

test('header submit sends saved request to head without editing and becomes unavailable after submission', function (Status $status) {
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $request->update(['status' => $status]);
    if (in_array($status, [Status::DITOLAK_KEPALA_UNIT, Status::DITOLAK_ED], true)) {
        $request->riwayat()->create(['actor_id' => $status === Status::DITOLAK_ED ? $this->ed->id : $this->head->id, 'aksi' => $status === Status::DITOLAK_ED ? 'tolak_ed' : 'tolak', 'status_sesudah' => $status->value, 'catatan' => 'Perbaiki rincian', 'version' => 1, 'snapshot' => $this->service->input($request), 'created_at' => now()]);
    }
    $before = $request->data_event;
    \Livewire\Livewire::test(\App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan::class, ['record' => $request->id])
        ->assertActionVisible('ajukanKeKepalaUnit')
        ->assertActionVisible('revisiEventTambahan')
        ->callAction('ajukanKeKepalaUnit')->assertHasNoActionErrors()
        ->assertNotified('Pengajuan diteruskan ke Kepala Unit')
        ->assertActionHidden('ajukanKeKepalaUnit');
    expect($request->fresh()->status)->toBe(Status::MENUNGGU_KEPALA_UNIT)
        ->and($request->fresh()->data_event)->toBe($before)
        ->and($request->fresh()->version)->toBe(1)
        ->and($request->riwayat()->where('aksi', 'ajukan')->count())->toBe(1);
})->with([Status::DRAF, Status::DITOLAK_KEPALA_UNIT, Status::DITOLAK_ED]);

test('reviewer cannot submit using the header action', function () {
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->actingAs($this->head);
    \Livewire\Livewire::test(\App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan::class, ['record' => $request->id])
        ->assertActionHidden('ajukanKeKepalaUnit');
    expect($request->fresh()->status)->toBe(Status::DRAF);
});

test('decision actions confirm success and render a status color matching the decision', function (string $stage, bool $approve, string $title, Status $status, string $color) {
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    if ($stage === 'ed') {
        $this->service->reviewUnit($this->head, $request->id, true);
    }
    $this->actingAs($stage === 'unit' ? $this->head : $this->ed);
    \Livewire\Livewire::test(\App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan::class, ['record' => $request->id])
        ->callAction(($approve ? 'setujui_' : 'tolak_').$stage, data: ['catatan' => 'Hasil pemeriksaan'])
        ->assertHasNoActionErrors()->assertNotified($title)
        ->assertSee($status->label())->assertSee('data-color="'.$color.'"', false);
    expect($request->fresh()->status)->toBe($status);
    $list = \Livewire\Livewire::test(\App\Filament\Resources\PengajuanEventTambahans\Pages\ListPengajuanEventTambahans::class);
    $column = $list->instance()->getTable()->getColumn('status')->record($request->fresh());
    expect($column->getColor($request->fresh()->status))->toBe($color);
})->with([
    ['unit', false, 'Pengajuan ditolak oleh Kepala Unit', Status::DITOLAK_KEPALA_UNIT, 'danger'],
    ['unit', true, 'Pengajuan disetujui dan diteruskan ke ED', Status::MENUNGGU_ED, 'warning'],
    ['ed', false, 'Pengajuan ditolak oleh ED', Status::DITOLAK_ED, 'danger'],
    ['ed', true, 'Penambahan event disetujui', Status::DISETUJUI, 'success'],
]);

test('rejection reason reaches author notification and detail then disappears after resubmission', function (string $stage) {
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    $hub = app(\App\Services\Notification\NotificationHubService::class);
    expect($hub->getItems($this->unit, 'revision')->where('type_label', 'Event Tambahan Ditolak'))->toBeEmpty();
    $reason = 'Perjelas jadwal dan rincian biaya <b>sebelum diajukan</b>';
    if ($stage === 'ed') {
        $this->service->reviewUnit($this->head, $request->id, true);
        $this->service->reviewEd($this->ed, $request->id, false, $reason);
    } else {
        $this->service->reviewUnit($this->head, $request->id, false, $reason);
    }
    $this->actingAs($this->unit);
    $items = $hub->getItems($this->unit, 'revision')->where('type_label', 'Event Tambahan Ditolak');
    expect($items)->toHaveCount(1)->and($items->first()['rejection_reason'])->toBe($reason)
        ->and($items->first()['url'])->toBe(\App\Filament\Resources\PengajuanEventTambahans\PengajuanEventTambahanResource::getUrl('view', ['record' => $request]));
    \Livewire\Livewire::test(\App\Livewire\Topbar\UnifiedNotificationCenter::class)->call('openDrawer')
        ->assertSee('Alasan penolakan')->assertSee($reason)->assertDontSee($reason, false);
    \Livewire\Livewire::test(\App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan::class, ['record' => $request->id])
        ->assertSee('Alasan penolakan')->assertSee($reason)->assertDontSee($reason, false);
    $other = User::create(['name' => 'Pengaju lain', 'email' => 'other-rejection@example.test']);
    $other->assignRole('UNIT');
    $other->organizations()->sync([$this->fixture['otherOrg']->id]);
    $this->actingAs($other);
    expect($hub->getEventTambahanRejectedItems($other))->toBeEmpty();
    $this->actingAs($this->unit);
    $this->service->saveDraft($this->unit, $this->project->id, $this->input, $request->id, 1);
    expect($request->fresh()->latestRejection()->catatan)->toBe($reason);
    $this->service->submit($this->unit, $request->id);
    expect($hub->getItems($this->unit, 'revision')->where('type_label', 'Event Tambahan Ditolak'))->toBeEmpty()
        ->and($request->fresh()->latestRejection())->toBeNull();
    if ($stage === 'ed') {
        $this->service->reviewUnit($this->head, $request->id, true);
        $this->service->reviewEd($this->ed, $request->id, false, 'Alasan penolakan terbaru');
    } else {
        $this->service->reviewUnit($this->head, $request->id, false, 'Alasan penolakan terbaru');
    }
    expect($request->fresh()->latestRejection()->catatan)->toBe('Alasan penolakan terbaru')
        ->and($hub->getItems($this->unit, 'revision')->where('type_label', 'Event Tambahan Ditolak')->sole()['rejection_reason'])->toBe('Alasan penolakan terbaru');
})->with(['unit', 'ed']);

test('planning navigation requires an approved active event and destination permissions', function () {
    $this->unit->assignRole(Role::findOrCreate('PIC', 'web'));
    $peranId = DB::table('peran')->insertGetId(['peran' => 'PIC Project']);
    $employeeId = Employee::where('user_id', $this->unit->id)->sole()->id;
    $this->project->aktor()->create(['id_employee' => $employeeId, 'id_peran' => $peranId]);
    session(['active_role' => 'PIC']);
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    $this->service->reviewEd($this->ed, $request->id, true);
    $event = $request->fresh()->event;
    $pageClass = \App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan::class;
    \Livewire\Livewire::test($pageClass, ['record' => $request->id])->assertActionHidden('bukaEvent');
    foreach (['ViewAny:TanggalPelaksanaanKegiatan', 'View:TanggalPelaksanaanKegiatan'] as $permission) {
        $this->unit->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($permission, 'web'));
    }
    $page = \Livewire\Livewire::test($pageClass, ['record' => $request->id])->assertActionVisible('bukaEvent');
    expect($page->instance()->getAction('bukaEvent')->getUrl())->toBe(\App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', ['record' => $event]));
    $event->update(['is_active' => StatusActiveEvent::NON_ACTIVE]);
    \Livewire\Livewire::test($pageClass, ['record' => $request->id])->assertActionHidden('bukaEvent');
    $event->update(['is_active' => StatusActiveEvent::ACTIVE]);
    $request->update(['status' => Status::DIBATALKAN]);
    \Livewire\Livewire::test($pageClass, ['record' => $request->id])->assertActionHidden('bukaEvent');
    $request->update(['status' => Status::DISETUJUI, 'id_tanggal_pelaksanaan_kegiatan' => null]);
    \Livewire\Livewire::test($pageClass, ['record' => $request->id])->assertActionHidden('bukaEvent');
});

test('planning navigation respects destination unit scope even with page permissions', function () {
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    $this->service->reviewEd($this->ed, $request->id, true);
    $actor = User::create(['name' => 'Unit lain', 'email' => 'foreign-planning@example.test']);
    $actor->assignRole('UNIT');
    $actor->organizations()->sync([$this->fixture['otherOrg']->id]);
    foreach (['ViewAny:TanggalPelaksanaanKegiatan', 'View:TanggalPelaksanaanKegiatan'] as $permission) {
        $actor->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($permission, 'web'));
    }
    $this->actingAs($actor);
    $page = new \App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan;
    $page->record = $request->fresh();
    $actions = collect((new ReflectionMethod($page, 'getHeaderActions'))->invoke($page));
    $action = $actions->first(fn ($action) => $action instanceof \Filament\Actions\Action && $action->getName() === 'bukaEvent');
    expect($action->record($request->fresh())->isVisible())->toBeFalse();
    $this->actingAs($this->admin);
    $request->delete();
    expect($action->record($request->fresh())->isVisible())->toBeFalse();
});

test('continue planning is limited to the assigned PIC project or PIC event role', function (string $role, bool $assigned, bool $visible) {
    $request = $this->service->saveDraft($this->unit, $this->project->id, $this->input);
    $this->service->submit($this->unit, $request->id);
    $this->service->reviewUnit($this->head, $request->id, true);
    $this->service->reviewEd($this->ed, $request->id, true);
    $actor = User::create(['name' => 'Pemegang peran', 'email' => 'planning-role@example.test']);
    $actor->assignRole(Role::findOrCreate($role, 'web'));
    $actor->organizations()->sync([$this->fixture['org']->id]);
    $employee = Employee::create(['nama' => 'PIC Uji', 'user_id' => $actor->id]);
    foreach (['ViewAny:TanggalPelaksanaanKegiatan', 'View:TanggalPelaksanaanKegiatan'] as $permission) {
        $actor->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($permission, 'web'));
    }
    if ($assigned) {
        if ($role === 'PIC') {
            $peran = \App\Models\Peran::firstOrCreate(['peran' => 'PIC Project']);
            $this->project->aktor()->create(['id_employee' => $employee->id, 'id_peran' => $peran->id]);
        } else {
            $request->fresh()->event->update(['id_employee' => $employee->id]);
        }
    }
    $this->actingAs($actor);
    $page = new \App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan;
    $page->record = $request->fresh();
    $actions = collect((new ReflectionMethod($page, 'getHeaderActions'))->invoke($page));
    $action = $actions->first(fn ($action) => $action instanceof \Filament\Actions\Action && $action->getName() === 'bukaEvent');
    expect($action->record($request->fresh())->isVisible())->toBe($visible);
    if ($visible) {
        $actor->assignRole(Role::findOrCreate('KEPALA_UNIT', 'web'));
        session(['active_role' => 'KEPALA_UNIT']);
        expect($action->record($request->fresh())->isVisible())->toBeFalse();
    }
})->with([
    ['PIC', true, true], ['PIC', false, false],
    ['PIC_EVENT', true, true], ['PIC_EVENT', false, false],
    ['UNIT', true, false], ['KEPALA_UNIT', true, false], ['PLH', true, false], ['SUPER_ADMIN', true, false],
]);
