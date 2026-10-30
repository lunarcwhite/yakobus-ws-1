<?php

use App\Models\LinimasaEventFrekuensi as Timeline;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

beforeEach(require __DIR__.'/../../../Fixtures/RecurringEventPlanSchema.php');

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    config(['activitylog.enabled' => true]);
    foreach (['is_active' => 'boolean', 'id_employee' => 'unsignedBigInteger', 'status_persiapan' => 'integer',
        'submitted_at' => 'timestamp', 'pelaksanaan_submitted_at' => 'timestamp'] as $column => $type) {
        Schema::table('tanggal_frekuensi_pelaksanaan_projects', fn (Blueprint $t) => $t->$type($column)->nullable());
    }
    foreach ([
        '2026_05_03_214614_create_panitia_event_frekuensi_persiapans_table.php',
        '2026_05_03_223138_create_daftar_materi_event_frekuensi_persiapans_table.php',
        '2026_05_03_225909_create_daftar_sdm_event_frekuensi_persiapans_table.php',
        '2026_05_03_232701_create_kebutuhan_event_frekuensi_persiapans_table.php',
        '2026_05_04_013821_create_rundown_tanggal_frekuensi_persiapans_table.php',
        '0001_01_01_000000_create_users_table.php',
        '2025_11_06_063800_create_permission_tables.php',
    ] as $file) {
        (require database_path('migrations/'.$file))->up();
    }
    // These historical migrations declare named classes rather than returning instances.
    foreach (['2025_12_21_174014_create_activity_log_table.php' => 'CreateActivityLogTable',
        '2025_12_21_174015_add_event_column_to_activity_log_table.php' => 'AddEventColumnToActivityLogTable',
        '2025_12_21_174016_add_batch_uuid_column_to_activity_log_table.php' => 'AddBatchUuidColumnToActivityLogTable'] as $file => $class) {
        require_once database_path('migrations/'.$file);
        (new $class)->up();
    }
    DB::table('tahun_pelajaran')->insert(['id' => 1, 'is_active' => 1]);
    DB::table('program_kerja')->insert(['id' => 35, 'id_tahun_pelajaran' => 1]);
    DB::table('tanggal_pelaksanaan_kegiatan')->insert(['id' => 382, 'id_program_kerja' => 35,
        'nama_kegiatan' => 'Forum Pertemuan Bulanan dengan Tim Kurikulum Semester 1', 'frekuensi' => 3]);
    foreach ([19328 => '2026-07-13', 19329 => '2026-08-10'] as $id => $date) {
        DB::table('tanggal_frekuensi_pelaksanaan_projects')->insert(['id' => $id,
            'id_tanggal_pelaksanaan_kegiatan' => 382, 'tanggal_mulai' => $date, 'tanggal_selesai' => $date,
            'id_employee' => 24, 'is_active' => 1, 'status_perencanaan' => 2,
            'submitted_at' => '2026-10-26 15:19:29', 'updated_at' => '2026-10-30 08:23:37']);
    }
    // Explicit audited pairs: keep the fixture independent of command configuration.
    $repairs = [5130 => [533, '2026-07-11', '2026-11-30'], 5134 => [537, '2026-06-29', '2026-08-07'],
        5183 => [539, '2026-07-10', '2026-08-03'], 5184 => [540, '2026-07-10', '2026-08-03'],
        5185 => [541, '2026-07-10', '2026-08-03'], 5186 => [542, '2026-07-10', '2026-08-03'],
        5140 => [543, '2026-07-11', '2026-11-30'], 5177 => [555, '2026-07-10', '2026-08-03'],
        5178 => [556, '2026-07-10', '2026-08-03'], 5182 => [560, '2026-07-10', '2026-08-03']];
    $ids = [5128, 5129, 5130, 5131, 5132, 5133, 5134, 5135, 5140, 5143, 5151, 5177, 5178, 5179, 5180, 5181, 5182, 5183, 5184, 5185, 5186];
    foreach ($ids as $id) {
        $data = ['id' => $id, 'id_tgl_frekuensi' => 19329, 'id_employee' => 24, 'kegiatan' => 'Tugas '.$id,
            'output' => 'Output '.$id, 'input_phase' => 'Preparation', 'status' => 0,
            'rencana_mulai' => '2026-08-10', 'rencana_selesai' => '2026-08-24'];
        if (isset($repairs[$id])) {
            [$source, $start, $end] = $repairs[$id];
            $data['rencana_mulai'] = $start;
            $data['rencana_selesai'] = $end;
            if ($id === 5134) {
                $data += ['url_file' => 'august/evidence.pdf', 'aktual_selesai' => '2026-10-26'];
                $data['status'] = 1;
                Storage::disk('public')->put($data['url_file'], 'August evidence');
            }
            $july = array_replace($data, ['id' => $source, 'id_tgl_frekuensi' => 19328,
                'rencana_mulai' => '2026-06-13', 'rencana_selesai' => '2026-07-09']);
            DB::table('linimasa_event_frekuensis')->insert($july);
        }
        if ($id === 5135) $data['kegiatan'] = 'ASKA belum';
        if ($id === 5133) $data['input_phase'] = 'Design';
        DB::table('linimasa_event_frekuensis')->insert($data);
    }
    foreach ([1444 => ['Update kehadiran peserta', 'Implementation and Monitoring'],
        1445 => ['Update realisasi rundown', 'Implementation and Monitoring'],
        2732 => ['Update Output Kunci', 'Implementation and Monitoring'],
        5091 => ['Submit LPJ Event', 'Reporting and Evaluation']] as $id => [$name, $phase]) {
        DB::table('linimasa_event_frekuensis')->insert(['id' => $id, 'id_tgl_frekuensi' => 19328,
            'id_employee' => 24, 'kegiatan' => $name, 'input_phase' => $phase,
            'status' => 1, 'url_file' => 'july/proof.pdf', 'aktual_selesai' => '2026-10-26', 'output' => 'Output Juli']);
    }
    DB::table('daftar_materi_event_frekuensis')->insert(['id' => 337, 'id_tgl_frekuensi' => 19329, 'materi' => 'Rencana disetujui']);
    // No nested FK fixtures required for the real preparation migration.
    Schema::disableForeignKeyConstraints();
    DB::table('daftar_materi_event_frekuensi_persiapans')->insert(['id' => 228, 'id_tgl_frekuensi' => 19329, 'id_original' => 337, 'materi' => 'Persiapan disetujui']);
    Schema::enableForeignKeyConstraints();
    $this->operator = User::withoutEvents(fn () => User::create(['name' => 'Admin koreksi', 'email' => 'reconcile@example.test', 'password' => bcrypt('test')]));
    Role::create(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    $this->operator->assignRole('SUPER_ADMIN');
    $this->args = ['--database' => DB::connection()->getDatabaseName(), '--plan' => 'review.json'];
    $this->dryRun = function () {
        $code = Artisan::call('event:reconcile-forum-august', $this->args + ['--dry-run' => true]);
        expect(Artisan::output())->not->toContain('SQLSTATE');
        expect($code)->toBe(0, Artisan::output());
        return hash('sha256', Storage::disk('local')->get('reconciliations/review.json'));
    };
    $this->apply = fn ($hash, $extra = []) => Artisan::call('event:reconcile-forum-august', array_replace($this->args + [
        '--apply' => true, '--expect' => $hash, '--operator' => $this->operator->id, '--reason' => 'Koreksi hasil penarikan lama; approval tetap.'], $extra));
});

test('forum dry run leaves business records and audit untouched and refuses ambiguous mode or database', function () {
    $before = DB::table('linimasa_event_frekuensis')->orderBy('id')->get()->toJson();
    ($this->dryRun)();
    expect(DB::table('linimasa_event_frekuensis')->orderBy('id')->get()->toJson())->toBe($before);
    expect(Activity::where('log_name', 'data_reconciliation')->count())->toBe(0);
    $plan = json_decode(Storage::disk('local')->get('reconciliations/review.json'), true);
    expect($plan['operations'])->toHaveCount(14);
    expect(Artisan::call('event:reconcile-forum-august', $this->args))->toBe(1);
    expect(Artisan::call('event:reconcile-forum-august', array_replace($this->args, ['--dry-run' => true, '--database' => 'other'])))->toBe(1);
    expect(Artisan::call('event:reconcile-forum-august', $this->args + ['--dry-run' => true]))->toBe(1);
});

test('forum apply preserves approval evidence source custom edits and preparation and is idempotent', function () {
    $hash = ($this->dryRun)();
    $parent = DB::table('tanggal_frekuensi_pelaksanaan_projects')->get()->toJson();
    $source = DB::table('linimasa_event_frekuensis')->where('id_tgl_frekuensi', 19328)->get()->toJson();
    $protected = DB::table('linimasa_event_frekuensis')->whereIn('id', [5133, 5135, 5151, 5143, 5179, 5180, 5181])->get()->toJson();
    expect(($this->apply)($hash))->toBe(0, Artisan::output());
    expect(DB::table('tanggal_frekuensi_pelaksanaan_projects')->get()->toJson())->toBe($parent);
    expect(DB::table('linimasa_event_frekuensis')->where('id_tgl_frekuensi', 19328)->get()->toJson())->toBe($source);
    expect(DB::table('linimasa_event_frekuensis')->whereIn('id', [5133, 5135, 5151, 5143, 5179, 5180, 5181])->get()->toJson())->toBe($protected);
    expect(DB::table('linimasa_event_frekuensis')->where('id_tgl_frekuensi', 19329)->count())->toBe(25);
    $proof = Timeline::findOrFail(5134);
    expect([$proof->rencana_mulai, $proof->rencana_selesai, $proof->url_file, $proof->aktual_selesai, $proof->status])
        ->toBe(['2026-07-11', '2026-08-06', 'august/evidence.pdf', '2026-10-26', 1]);
    Storage::disk('public')->assertExists('august/evidence.pdf');
    $new = Timeline::where('id_tgl_frekuensi', 19329)->where('kegiatan', 'Update kehadiran peserta')->sole();
    expect([$new->status, $new->url_file, $new->aktual_selesai, $new->rencana_mulai, $new->slug])
        ->toBe([0, null, null, '2026-08-10', '19329/pelaksanaan?relation=kehadiran_peserta']);
    expect(DB::table('daftar_materi_event_frekuensi_persiapans')->where('id', 228)->value('materi'))->toBe('Persiapan disetujui');
    $journal = Activity::where('log_name', 'data_reconciliation')->sole();
    expect($journal->causer_id)->toBe($this->operator->id);
    expect($journal->properties['approval_preserved'])->toBeTrue();
    expect(($this->apply)($hash))->toBe(0, Artisan::output());
    expect(Activity::where('log_name', 'data_reconciliation')->count())->toBe(1);
    expect(Timeline::where('id_tgl_frekuensi', 19329)->count())->toBe(25);
});

test('forum apply rejects hash tampering drift non admin and disabled audit without modifying data', function () {
    $hash = ($this->dryRun)();
    expect(($this->apply)('wrong'))->toBe(1);
    $this->operator->removeRole('SUPER_ADMIN');
    expect(($this->apply)($hash))->toBe(1);
    $this->operator->assignRole('SUPER_ADMIN');
    config(['activitylog.enabled' => false]);
    expect(($this->apply)($hash))->toBe(1);
    config(['activitylog.enabled' => true]);
    DB::table('linimasa_event_frekuensis')->where('id', 5135)->update(['kegiatan' => 'Edit terbaru']);
    expect(($this->apply)($hash))->toBe(1);
    expect(Timeline::findOrFail(5130)->rencana_selesai)->toBe('2026-11-30');
    expect(Timeline::where('id_tgl_frekuensi', 19329)->count())->toBe(21);
    expect(Activity::where('log_name', 'data_reconciliation')->count())->toBe(0);
});

test('forum apply rolls all corrections back when mandatory audit fails', function () {
    $hash = ($this->dryRun)();
    Activity::creating(function ($entry) {
        if ($entry->log_name === 'data_reconciliation') throw new RuntimeException('Audit storage unavailable');
    });
    expect(($this->apply)($hash))->toBe(1);
    expect(Artisan::output())->toContain('Audit storage unavailable');
    expect(Timeline::findOrFail(5130)->rencana_selesai)->toBe('2026-11-30');
    expect(Timeline::where('id_tgl_frekuensi', 19329)->count())->toBe(21);
    Storage::disk('public')->assertExists('august/evidence.pdf');
});

test('forum rejects altered operations even with a matching file hash', function () {
    ($this->dryRun)();
    $disk = Storage::disk('local');
    $plan = json_decode($disk->get('reconciliations/review.json'), true);
    $plan['operations'][0]['data']['rencana_selesai'] = '2027-01-01';
    $json = json_encode($plan);
    $disk->put('reconciliations/review.json', $json);
    expect(($this->apply)(hash('sha256', $json)))->toBe(1);
    expect(Artisan::output())->toContain('aturan koreksi tetap');
    expect(Timeline::findOrFail(5130)->rencana_selesai)->toBe('2026-11-30');
});

test('forum refuses reconciliation once August execution has been submitted', function () {
    DB::table('tanggal_frekuensi_pelaksanaan_projects')->where('id', 19329)->update(['pelaksanaan_submitted_at' => '2026-10-30 09:00:00']);
    expect(Artisan::call('event:reconcile-forum-august', $this->args + ['--dry-run' => true]))->toBe(1);
    expect(Artisan::output())->toContain('Pelaksanaan/LPJ sudah submitted');
    Storage::disk('local')->assertMissing('reconciliations/review.json');
});

test('forum corrected timeline is consumed by the consolidated project PDF without changing completion', function () {
    $hash = ($this->dryRun)();
    expect(($this->apply)($hash))->toBe(0, Artisan::output());
    foreach (['2026_04_09_095210_create_kegiatan_output_kuncis_table.php', '2026_04_12_185510_create_tujuan_events_table.php'] as $file) {
        (require database_path('migrations/'.$file))->up();
    }
    $frequency = App\Models\TanggalFrekuensiPelaksanaanProject::withoutGlobalScopes()->findOrFail(19329);
    foreach (['outputKunciFrekuensiKegiatan', 'tujuanEventFrekuensi', 'rincianPeserta', 'sasaranPeserta', 'aktorPanitia', 'rundownEventPersiapan'] as $relation) {
        $frequency->setRelation($relation, collect());
    }
    $frequency->load('linimasaProgramKerja', 'daftarMateriPersiapan');
    $record = new App\Models\ProgramKerja(['id' => 35, 'nama_program_kerja' => 'Forum Kurikulum',
        'tanggal_mulai_program_kerja' => '2026-07-01', 'tanggal_selesai_program_kerja' => '2026-12-31']);
    foreach (['aktor', 'outcome', 'tanggalPelaksanaanKegiatan', 'anggaranProgramKerja', 'realisasiAnggaran', 'feedbackRefleksiProgramKerja'] as $relation) {
        $record->setRelation($relation, collect());
    }
    $record->setRelation('organization', null);
    $record->setRelation('tanggalFrekuensiPelaksanaanProject', collect([$frequency]));
    $data = ['record' => $record, 'title' => 'Laporan Project'];
    $html = view('pdf.project-report', $data)->render();
    // One actual completion remains late: all 25 tasks, including the four additions, enter the report denominator.
    expect($html)->toContain('0/25 (0%)', '10 Aug 2026');
    $pdf = Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.project-report', $data)->setPaper('a4', 'landscape');
    expect($pdf->output())->toStartWith('%PDF-');
});

test('forum two short commands use configured database and record console audit without impersonating a user', function () {
    expect(Artisan::call('event:reconcile-forum-august', ['--apply' => true]))->toBe(1);
    expect(Artisan::output())->toContain('Jalankan --dry-run terlebih dahulu');
    $exit = Artisan::call('event:reconcile-forum-august', ['--dry-run' => true]);
    $output = Artisan::output();
    expect($exit)->toBe(0, $output);
    expect($output)->toContain('Database aktif: '.DB::connection()->getDatabaseName());
    $savedPlan = Storage::disk('local')->get('reconciliations/forum-19329-'.hash('sha256', DB::connection()->getDatabaseName()).'.json');
    expect(Artisan::call('event:reconcile-forum-august', ['--dry-run' => true]))->toBe(0, Artisan::output());
    expect(Storage::disk('local')->get('reconciliations/forum-19329-'.hash('sha256', DB::connection()->getDatabaseName()).'.json'))->toBe($savedPlan);
    expect(Timeline::where('id_tgl_frekuensi', 19329)->count())->toBe(21);
    expect(Activity::where('log_name', 'data_reconciliation')->count())->toBe(0);
    // Even if a user is present in the process, the CLI action must not be attributed to that user.
    $this->actingAs($this->operator);
    expect(Artisan::call('event:reconcile-forum-august', ['--apply' => true]))->toBe(0, Artisan::output());
    $journal = Activity::where('log_name', 'data_reconciliation')->sole();
    expect($journal->causer_id)->toBeNull();
    expect($journal->properties['execution_context'])->toBe('console_system');
    expect($journal->properties['approval_preserved'])->toBeTrue();
    expect(auth()->id())->toBe($this->operator->id);
    expect(Timeline::where('id_tgl_frekuensi', 19329)->count())->toBe(25);
    expect(Artisan::call('event:reconcile-forum-august', ['--apply' => true]))->toBe(0, Artisan::output());
    expect(Activity::where('log_name', 'data_reconciliation')->count())->toBe(1);
});

test('forum short apply rejects edited saved operations and changed live data', function () {
    expect(Artisan::call('event:reconcile-forum-august', ['--dry-run' => true]))->toBe(0);
    $path = 'reconciliations/forum-19329-'.hash('sha256', DB::connection()->getDatabaseName()).'.json';
    $original = Storage::disk('local')->get($path);
    $plan = json_decode($original, true);
    $plan['operations'][0]['data']['rencana_selesai'] = '2027-01-01';
    Storage::disk('local')->put($path, json_encode($plan));
    expect(Artisan::call('event:reconcile-forum-august', ['--apply' => true]))->toBe(1);
    expect(Artisan::output())->toContain('aturan koreksi tetap');
    Storage::disk('local')->put($path, $original);
    DB::table('linimasa_event_frekuensis')->where('id', 5135)->update(['kegiatan' => 'Edit terbaru']);
    expect(Artisan::call('event:reconcile-forum-august', ['--apply' => true]))->toBe(1);
    expect(Artisan::output())->toContain('Data berubah sejak dry-run');
    expect(Timeline::where('id_tgl_frekuensi', 19329)->count())->toBe(21);
    expect(Activity::where('log_name', 'data_reconciliation')->count())->toBe(0);
});
