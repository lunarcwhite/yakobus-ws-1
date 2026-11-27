<?php

/** Optional real-MySQL integration/concurrency check. Never targets the configured application database. */
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Employee;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\Event\PengajuanEventTambahanService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Symfony\Component\Process\Process;

$original = config('database.connections.mysql');
$worker = ($argv[1] ?? null) === '--worker';
$database = $worker ? ($argv[2] ?? '') : 'yakobus_event_add_test_'.bin2hex(random_bytes(8));
if (! preg_match('/^yakobus_event_add_test_[a-f0-9]{16}$/D', $database) || $database === $original['database']) {
    throw new RuntimeException('Unsafe integration database target.');
}
config([
    'database.connections.event_add_mysql' => array_replace($original, ['database' => $database]),
    'database.default' => 'event_add_mysql', 'cache.default' => 'array',
    'session.driver' => 'array', 'queue.default' => 'sync', 'mail.default' => 'array',
]);

if ($worker) {
    $actor = User::findOrFail((int) $argv[3]);
    auth()->setUser($actor);
    DB::table('event_add_test_signals')->insert(['worker' => (int) $argv[5]]);
    app(PengajuanEventTambahanService::class)->reviewEd($actor, (int) $argv[4], true);
    echo 'approved';
    exit(0);
}

if (($argv[1] ?? null) !== '--run') {
    throw new InvalidArgumentException('Use --run to create and clean an isolated MySQL test database.');
}
$server = new PDO('mysql:host='.$original['host'].';port='.$original['port'].';charset=utf8mb4', $original['username'], $original['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$created = false;
$processes = [];
try {
    $server->exec('CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4');
    $created = true;
    $schema = require __DIR__.'/EventTambahanSchema.php';
    $schema();
    Schema::table('anggaran_program_kerja', function (Blueprint $table) {
        $table->decimal('harga_satuan', 18, 5)->change();
        $table->decimal('total_budget_line', 18, 5)->change();
    });
    Schema::create('event_add_test_signals', fn (Blueprint $table) => $table->unsignedInteger('worker')->primary());
    $fixture = \Tests\Feature\Scorecard\budgetSyncFixture('UNIT');
    $unit = $fixture['user'];
    $unit->organizations()->sync([$fixture['org']->id]);
    $head = User::create(['name' => 'Head Test', 'email' => 'head@integration.invalid']);
    $head->assignRole(Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']));
    $head->organizations()->attach($fixture['org']->id);
    $ed = User::create(['name' => 'ED Test', 'email' => 'ed@integration.invalid']);
    $ed->assignRole(Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']));
    Role::firstOrCreate(['name' => 'PIC_EVENT', 'guard_name' => 'web']);
    $employee = Employee::create(['nama' => 'PIC Test', 'user_id' => $unit->id]);
    DB::table('status_warna_kegiatans')->insert(['id' => 1, 'status' => 'MERAH - Blocking']);
    foreach (['satuan_kuantitas' => 'satuan_kuantitas', 'satuan_frekuensis' => 'satuan_frekuensi', 'satuan_volumes' => 'satuan_volume'] as $table => $field) {
        DB::table($table)->insert(['id' => 1, $field => 'Satuan']);
    }
    $service = app(PengajuanEventTambahanService::class);
    auth()->setUser($unit);
    $request = $service->saveDraft($unit, $fixture['pk']->id, ['data_event' => [
        'nama_kegiatan' => 'Concurrent Additional Event', 'alasan' => 'Integration verification',
        'tanggal_mulai_kegiatan' => '2026-11-16', 'tanggal_selesai_kegiatan' => '2026-11-20',
        'jam_mulai' => '09:00', 'jam_selesai' => '10:00', 'frekuensi' => 1,
        'pelaksanaan_termasuk_hari_weekend' => false, 'lokasi_kegiatan' => 'Test fixture',
        'id_employee' => $employee->id, 'id_status_warna_kegiatan' => 1,
    ], 'tanpa_anggaran' => false, 'anggaran' => [[
        'id_item_anggaran' => $fixture['lines']['spp']->id_item_anggaran,
        'id_sumber_dana' => $fixture['lines']['spp']->id_sumber_dana,
        'q1_kuantitas' => 2, 'q2_frekuensi' => 3, 'q3_volume' => 1,
        'id_satuan_kuantitas' => 1, 'id_satuan_frekuensi' => 1, 'id_satuan_volume' => 1,
        'harga_satuan' => '123.12345',
    ]]]);
    $service->submit($unit, $request->id);
    $service->reviewUnit($head, $request->id, true);
    $before = TanggalPelaksanaanKegiatan::count();
    // Both workers announce readiness, then block behind this real InnoDB row lock.
    DB::beginTransaction();
    DB::table('pengajuan_event_tambahan')->where('id', $request->id)->lockForUpdate()->first();
    foreach ([1, 2] as $number) {
        $process = new Process([PHP_BINARY, __FILE__, '--worker', $database, (string) $ed->id, (string) $request->id, (string) $number], dirname(__DIR__, 2));
        $process->setTimeout(30)->start();
        $processes[] = $process;
    }
    $deadline = microtime(true) + 20;
    while ((int) $server->query('SELECT COUNT(*) FROM `'.$database.'`.event_add_test_signals')->fetchColumn() < 2) {
        foreach ($processes as $process) {
            if (! $process->isRunning()) {
                throw new RuntimeException('Approval worker stopped before lock contention: '.$process->getOutput().$process->getErrorOutput());
            }
        }
        if (microtime(true) > $deadline) {
            throw new RuntimeException('Workers did not reach the lock in time.');
        }
        usleep(50000);
    }
    usleep(200000);
    DB::commit();
    foreach ($processes as $process) {
        $process->wait();
        if (! $process->isSuccessful() || trim($process->getOutput()) !== 'approved') {
            throw new RuntimeException('Approval worker failed: '.$process->getOutput().$process->getErrorOutput());
        }
    }
    $fresh = $request->fresh();
    if (TanggalPelaksanaanKegiatan::count() !== $before + 1 || $fresh->event?->tanggalFrekuensiPelaksanaanProject()->count() !== 5 || $fresh->riwayat()->where('aksi', 'setujui_ed')->count() !== 1) {
        throw new RuntimeException('Concurrent approval produced incorrect event/history/schedule counts.');
    }
    $line = $fresh->event->anggaranProgramKerja()->sole();
    if (! \Brick\Math\BigDecimal::of($line->total_budget_line)->isEqualTo('738.74070') || $line->input_phase !== 'Planning') {
        throw new RuntimeException('Operational decimal budget was not materialized correctly.');
    }
    echo 'PASS MySQL '.$server->getAttribute(PDO::ATTR_SERVER_VERSION).': migration, two contending approval processes, exactly one event, five occurrences, one decimal budget line and one ED decision.'.PHP_EOL;
} finally {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }
    foreach ($processes as $process) {
        if ($process->isRunning()) {
            $process->stop();
        }
    }
    DB::disconnect('event_add_mysql');
    if ($created) {
        // Target was validated against a strict generated-name pattern and the configured database above.
        $server->exec('DROP DATABASE `'.$database.'`');
        echo 'Isolated integration database cleaned.'.PHP_EOL;
    }
}
