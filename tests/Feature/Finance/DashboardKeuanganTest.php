<?php

namespace Tests\Feature\Finance;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\Keuangan\FinanceBudgetedEventsWidget;
use App\Filament\Widgets\Keuangan\FinanceDashboardIntroWidget;
use App\Filament\Widgets\Scorecard\ScorecardStatsWidget;
use Filament\Widgets\AccountWidget;
use App\Filament\Widgets\Keuangan\FinanceLpjApprovalWidget;
use App\Models\User;
use App\Utils\Finance\DashboardFinanceMetrics;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    session()->forget(['simulated_org_id', 'tahun_pelajaran_aktif']);
    financeDashboardResetTables();
    financeDashboardCreateSchema();
    financeDashboardSeedBase();
});

afterEach(function () {
    financeDashboardResetTables();
});

test('dashboard selects finance widgets only for the active finance role', function () {
    $financeUser = financeDashboardUser('KEUANGAN');
    Auth::setUser($financeUser);
    $method = new \ReflectionMethod(Dashboard::class, 'getHeaderWidgets');
    expect($method->invoke(new Dashboard()))->toBe([AccountWidget::class, ScorecardStatsWidget::class, FinanceDashboardIntroWidget::class, FinanceBudgetedEventsWidget::class, FinanceLpjApprovalWidget::class]);

    $financeUser->assignRole('KEPALA_UNIT');
    session(['active_role' => 'KEPALA_UNIT']);
    expect($method->invoke(new Dashboard()))->not->toContain(FinanceLpjApprovalWidget::class);
    session()->forget('active_role');

    $otherUser = financeDashboardUser('KEPALA_UNIT');
    Auth::setUser($otherUser);
    expect($method->invoke(new Dashboard()))->not->toContain(FinanceLpjApprovalWidget::class)
        ->and(FinanceLpjApprovalWidget::canView())->toBeFalse();
});

test('disbursement metrics count full requests and include paid transfers by recorded payment date', function () {
    $financeUser = financeDashboardUser('KEUANGAN');
    Auth::setUser($financeUser);

    $fixtures = financeDashboardCreateEvents(5);
    $approvedCashFull = financeDashboardPayout($fixtures[0], 100_000, 'Cash', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);
    $approvedCashPartial = financeDashboardPayout($fixtures[1], 150_000, 'Cash', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);
    $approvedTransferPaid = financeDashboardPayout($fixtures[2], 200_000, 'Transfer Langsung', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);
    $approvedTransferUnpaid = financeDashboardPayout($fixtures[3], 50_000, 'Transfer PIC', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);
    $pendingCash = financeDashboardPayout($fixtures[4], 20_000, 'Cash', StatusApprovalPencairanAnggaran::PENDING);

    DB::table('pengajuan_anggaran_diambil')->insert([
        financeDashboardTakeout($approvedCashFull['id'], 100_000),
        financeDashboardTakeout($approvedCashPartial['id'], 80_000),
        financeDashboardTakeout($pendingCash['id'], 20_000),
    ]);

    financeDashboardTransferPayment($approvedTransferPaid['id'], '2026-10-01');
    financeDashboardTransferPayment($approvedTransferUnpaid['id'], null);

    $metrics = DashboardFinanceMetrics::getDisbursementMetrics();

    expect($metrics['request_count'])->toBe(4)
        ->and($metrics['fully_paid_count'])->toBe(2)
        ->and($metrics['fully_paid_percentage'])->toBe(50.0)
        ->and($metrics['requested_amount'])->toBe(500000.0)
        ->and($metrics['paid_amount'])->toBe(380000.0)
        ->and($metrics['realization_percentage'])->toBe(76.0);
});

test('disbursement metrics honor the simulated organization context', function () {
    $financeUser = financeDashboardUser('KEUANGAN');
    Auth::setUser($financeUser);
    DB::table('organization')->insert([
        'id' => 2,
        'nama_organization' => 'Unit Finance Test 2',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $firstUnitEvent = financeDashboardCreateEvents(1, 1)[0];
    $secondUnitEvent = financeDashboardCreateEvents(1, 2)[0];
    $firstPayout = financeDashboardPayout($firstUnitEvent, 100_000, 'Cash', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);
    $secondPayout = financeDashboardPayout($secondUnitEvent, 900_000, 'Cash', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);
    DB::table('pengajuan_anggaran_diambil')->insert([
        financeDashboardTakeout($firstPayout['id'], 100_000),
        financeDashboardTakeout($secondPayout['id'], 900_000),
    ]);

    session(['simulated_org_id' => 1]);
    $metrics = DashboardFinanceMetrics::getDisbursementMetrics();

    expect($metrics['request_count'])->toBe(1)
        ->and($metrics['fully_paid_count'])->toBe(1)
        ->and($metrics['requested_amount'])->toBe(100000.0)
        ->and($metrics['paid_amount'])->toBe(100000.0);
});

test('finance widgets show budgeted events and submitted LPJ but exclude non-budgeted events', function () {
    $financeUser = financeDashboardUser('KEUANGAN');
    Auth::setUser($financeUser);

    $fixtures = financeDashboardCreateEvents(3);
    $budgeted = $fixtures[0];
    $nonBudgeted = $fixtures[1];
    $unsubmitted = $fixtures[2];

    DB::table('anggaran_program_kerja')->insert([
        'id_program_kerja' => $budgeted['program_id'],
        'id_tanggal_pelaksanaan_kegiatan' => $budgeted['event_id'],
        'total_budget_line' => 100_000,
        'input_phase' => 'Planning',
    ]);

    DB::table('anggaran_program_kerja')->insert([
        'id_program_kerja' => $unsubmitted['program_id'],
        'id_tanggal_pelaksanaan_kegiatan' => $unsubmitted['event_id'],
        'total_budget_line' => 50_000, 'input_phase' => 'Planning',
    ]);
    DB::table('tanggal_frekuensi_pelaksanaan_projects')->where('id', $budgeted['frequency_id'])->update(['lpj_submitted_at' => now()]);

    DB::table('approval_proposal')->insert([
        ['id_program_kerja' => $budgeted['program_id'], 'id_tanggal_pelaksanaan_kegiatan' => $budgeted['event_id'], 'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value, 'created_at' => now(), 'updated_at' => now()],
        ['id_program_kerja' => $nonBudgeted['program_id'], 'id_tanggal_pelaksanaan_kegiatan' => $nonBudgeted['event_id'], 'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value, 'created_at' => now(), 'updated_at' => now()],
    ]);

    $transfer = financeDashboardPayout($budgeted, 50_000, 'Transfer PIC', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);
    $payout = financeDashboardPayout($budgeted, 100_000, 'Cash', StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE);
    DB::table('pengajuan_anggaran_diambil')->insert(financeDashboardTakeout($payout['id'], 100_000));
    DB::table('approval_lpj')->insert([
        'id_tgl_frekuensi' => $budgeted['frequency_id'],
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
        'status_lpj' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('approval_lpj')->insert([
        'id_tgl_frekuensi' => $nonBudgeted['frequency_id'],
        'status_approved' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
        'status_lpj' => 1, 'created_at' => now(), 'updated_at' => now(),
    ]);

    Livewire::test(FinanceDashboardIntroWidget::class)
        ->assertSee('Proposal & pertanggungjawaban')
        ->assertSee('Approval proposal')
        ->assertSee('Approval LPJ');

    Livewire::test(Dashboard::class)
        ->assertSeeLivewire(AccountWidget::class)
        ->assertSeeLivewire(ScorecardStatsWidget::class)
        ->assertSeeLivewire(FinanceBudgetedEventsWidget::class)
        ->assertSeeLivewire(FinanceLpjApprovalWidget::class);

    $monitoring = Livewire::test(FinanceBudgetedEventsWidget::class)
        ->assertSee('Event Finance 1')
        ->assertDontSee('Event Finance 2')
        ->assertSee('Rp 100.000');
    // Supporting columns remain available; selecting one must not change the data scope.
    $columns = $monitoring->get('tableColumns');
    foreach ($columns as &$column) {
        if ($column['name'] === 'programKerja.nama_program_kerja') {
            expect($column['isToggled'])->toBeFalse();
            $column['isToggled'] = true;
        }
    }
    unset($column);
    $monitoring->call('applyTableColumnManager', $columns)
        ->assertSee('Project Finance')->assertSee('Event Finance 1')->assertDontSee('Event Finance 2');

    Livewire::test(FinanceLpjApprovalWidget::class)
        ->assertSee('LPJ Kegiatan Beranggaran')
        ->assertSee('Event Finance 1')
        ->assertSee('Event Finance 3')
        ->assertSee('Belum diajukan')
        ->assertDontSee('Event Finance 2')
        ->assertSee('Rp 100.000')
        ->assertSee('Rp 50.000')
        ->assertSee('Rp 150.000');
});

test('LPJ dashboard groups single-date schedules and keeps periodic frequencies', function () {
    Auth::setUser(financeDashboardUser('KEUANGAN'));
    [$single, $periodic] = financeDashboardCreateEvents(2);
    foreach ([$single, $periodic] as $event) {
        DB::table('anggaran_program_kerja')->insert([
            'id_program_kerja' => $event['program_id'],
            'id_tanggal_pelaksanaan_kegiatan' => $event['event_id'],
            'total_budget_line' => 100_000, 'input_phase' => 'Planning',
        ]);
    }
    DB::table('tanggal_pelaksanaan_kegiatan')->where('id', $periodic['event_id'])->update(['frekuensi' => 3]);
    foreach ([$single, $periodic] as $event) {
        DB::table('tanggal_frekuensi_pelaksanaan_projects')->insert([
            'id_tanggal_pelaksanaan_kegiatan' => $event['event_id'],
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2026-09-02',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    $component = Livewire::test(FinanceLpjApprovalWidget::class);
    $records = $component->instance()->getTableRecords();
    expect($records->where('id_tanggal_pelaksanaan_kegiatan', $single['event_id']))->toHaveCount(1)
        ->and($records->where('id_tanggal_pelaksanaan_kegiatan', $periodic['event_id']))->toHaveCount(2);

    $endDate = $component->instance()->getTable()->getColumn('tanggal_selesai');
    expect($endDate->record($records->firstWhere('id', $single['frequency_id']))->getState())->toBe('2026-09-02')
        ->and($endDate->record($records->firstWhere('id', $periodic['frequency_id']))->getState())->toBe('2026-08-02');
});

function financeDashboardResetTables(): void
{
    foreach ([
        'pengajuan_anggaran_transfer',
        'transfer_pencairan_anggaran',
        'pengajuan_anggaran_diambil',
        'pengajuan_pencairan_anggarans',
        'approval_lpj',
        'approval_proposal',
        'update_anggaran_program_kerja',
        'anggaran_program_kerja',
        'tanggal_frekuensi_pelaksanaan_projects',
        'tanggal_pelaksanaan_kegiatan',
        'program_kerja',
        'organization',
        'tahun_pelajaran',
        'model_has_roles',
        'roles',
        'users',
    ] as $table) {
        Schema::dropIfExists($table);
    }
}

function financeDashboardCreateSchema(): void
{
    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password')->nullable();
        $table->rememberToken();
        $table->timestamps();
    });
    Schema::create('roles', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('guard_name')->default('web');
        $table->timestamps();
    });
    Schema::create('model_has_roles', function (Blueprint $table) {
        $table->unsignedBigInteger('role_id');
        $table->string('model_type');
        $table->unsignedBigInteger('model_id');
        $table->primary(['role_id', 'model_id', 'model_type']);
    });
    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });
    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->timestamps();
    });
    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tahun_pelajaran');
        $table->unsignedBigInteger('id_organization');
        $table->string('nama_program_kerja');
        $table->integer('status_approval')->default(0);
        $table->softDeletes();
        $table->timestamps();
    });
    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->string('nama_kegiatan');
        $table->date('tanggal_mulai_kegiatan')->nullable();
        $table->date('tanggal_selesai_kegiatan')->nullable();
        $table->integer('frekuensi')->nullable();
        $table->integer('is_active')->nullable();
        $table->timestamps();
    });
    Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->timestamp('lpj_submitted_at')->nullable();
        $table->timestamps();
    });
    Schema::create('anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
        $table->decimal('total_budget_line', 18, 5)->nullable();
        $table->string('input_phase')->nullable();
        $table->timestamps();
    });
    Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_tgl_event');
        $table->decimal('total_budget_line', 18, 5)->nullable();
        $table->timestamps();
    });
    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->integer('status_approved');
        $table->timestamps();
    });
    Schema::create('approval_lpj', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi');
        $table->boolean('status_lpj')->default(true);
        $table->integer('status_approved')->default(0);
        $table->timestamp('stamp_waktu_under_review')->nullable();
        $table->timestamp('stamp_waktu_approved')->nullable();
        $table->timestamp('stamp_waktu_executive_director')->nullable();
        $table->text('catatan')->nullable();
        $table->timestamps();
    });
    Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->text('keterangan_kebutuhan_anggaran')->nullable();
        $table->date('tanggal_dibutuhkan')->nullable();
        $table->string('jenis_pencairan_anggaran');
        $table->decimal('total_pencairan', 18, 5)->default(0);
        $table->integer('status_approval')->default(0);
        $table->timestamp('submitted_at')->nullable();
        $table->timestamp('approved_at')->nullable();
        $table->timestamp('rejected_at')->nullable();
        $table->timestamps();
    });
    Schema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
        $table->date('tanggal_diambil')->nullable();
        $table->string('nama_yang_mengambil')->nullable();
        $table->string('no_kwitansi')->nullable();
        $table->decimal('jumlah_anggaran_yang_diambil', 18, 5)->nullable();
        $table->text('keterangan')->nullable();
        $table->timestamps();
    });
    Schema::create('transfer_pencairan_anggaran', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_pencairan_anggaran');
        $table->timestamps();
    });
    Schema::create('pengajuan_anggaran_transfer', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_transfer_pencairan_anggaran');
        $table->date('tanggal_pembayaran')->nullable();
        $table->string('bank_sumber')->nullable();
        $table->timestamps();
    });
}

function financeDashboardSeedBase(): void
{
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
    DB::table('tahun_pelajaran')->insert([
        'id' => 1,
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('organization')->insert([
        'id' => 1,
        'nama_organization' => 'Unit Keuangan Test',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function financeDashboardUser(string $roleName): User
{
    $userId = DB::table('users')->insertGetId([
        'name' => 'Finance Dashboard Test',
        'email' => strtolower($roleName).'@finance-dashboard.test',
        'password' => 'test-password',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $user = User::findOrFail($userId);
    $user->assignRole($roleName);

    return $user;
}

function financeDashboardCreateEvents(int $count, int $organizationId = 1): array
{
    $events = [];

    for ($index = 1; $index <= $count; $index++) {
        $programId = DB::table('program_kerja')->insertGetId([
            'id_tahun_pelajaran' => 1,
            'id_organization' => $organizationId,
            'nama_program_kerja' => 'Project Finance',
            'status_approval' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $eventId = DB::table('tanggal_pelaksanaan_kegiatan')->insertGetId([
            'id_program_kerja' => $programId,
            'nama_kegiatan' => "Event Finance {$index}",
            'tanggal_mulai_kegiatan' => '2026-08-01',
            'tanggal_selesai_kegiatan' => '2026-08-02',
            'frekuensi' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $frequencyId = DB::table('tanggal_frekuensi_pelaksanaan_projects')->insertGetId([
            'id_tanggal_pelaksanaan_kegiatan' => $eventId,
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2026-08-02',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $events[] = [
            'program_id' => $programId,
            'event_id' => $eventId,
            'frequency_id' => $frequencyId,
        ];
    }

    return $events;
}

function financeDashboardPayout(array $event, int $amount, string $type, StatusApprovalPencairanAnggaran $status): array
{
    $payoutId = DB::table('pengajuan_pencairan_anggarans')->insertGetId([
        'id_tgl_frekuensi' => $event['frequency_id'],
        'id_tanggal_pelaksanaan_kegiatan' => $event['event_id'],
        'jenis_pencairan_anggaran' => $type,
        'total_pencairan' => $amount,
        'status_approval' => $status->value,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return ['id' => $payoutId];
}

function financeDashboardTakeout(int $payoutId, int $amount): array
{
    return [
        'id_pengajuan_pencairan_anggaran' => $payoutId,
        'jumlah_anggaran_yang_diambil' => $amount,
        'tanggal_diambil' => '2026-10-01',
        'nama_yang_mengambil' => 'PIC Test',
        'no_kwitansi' => 'KW-'.$payoutId,
        'created_at' => now(),
        'updated_at' => now(),
    ];
}

function financeDashboardTransferPayment(int $payoutId, ?string $paymentDate): void
{
    $transferId = DB::table('transfer_pencairan_anggaran')->insertGetId([
        'id_pencairan_anggaran' => $payoutId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('pengajuan_anggaran_transfer')->insert([
        'id_transfer_pencairan_anggaran' => $transferId,
        'tanggal_pembayaran' => $paymentDate,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}
