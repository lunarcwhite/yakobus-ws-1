<?php

use App\Enums\StatusApproval;
use App\Enums\StatusApprovalProposal;
use App\Filament\Pages\Honor\ApprovalHonorKepalaUnit;
use App\Models\Employee;
use App\Models\HonorNonEkskur;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    \Illuminate\Database\Eloquent\Model::unguard();

    foreach ([
        'organization' => function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->nullable();
            $table->timestamps();
        },
        'users' => function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        },
        'user_organization' => function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
        },
        'roles' => function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        },
        'model_has_roles' => function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        },
        'employee' => function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        },
        'program_kerja' => function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja');
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->integer('status_approval')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->softDeletes();
            $table->timestamps();
        },
        'tanggal_pelaksanaan_kegiatan' => function (Blueprint $table) {
            $table->id();
            $table->string('nama_kegiatan')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->integer('is_active')->nullable();
            $table->timestamps();
        },
        'rincian_honor' => function (Blueprint $table) {
            $table->id();
            $table->string('bulan')->nullable();
            $table->string('kegiatan')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_employee')->nullable();
            $table->date('tanggal')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->decimal('jumlah_honor', 18, 2)->nullable();
            $table->string('bukti')->nullable();
            $table->timestamps();
        },
        'pengajuan_honors' => function (Blueprint $table) {
            $table->id();
            $table->string('honorable_type')->nullable();
            $table->unsignedBigInteger('honorable_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->integer('status_approval')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_ku_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->decimal('total_amount', 18, 2)->nullable();
            $table->string('kegiatan')->nullable();
            $table->string('source')->nullable();
            $table->string('nama_employee')->nullable();
            $table->timestamps();
        },
    ] as $tableName => $schema) {
        if (! Schema::hasTable($tableName)) {
            Schema::create($tableName, $schema);
        }
    }

    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
});

it('separates each approval status into its own tab with scoped counts and read-only non-pending tabs', function () {
    $orgA = Organization::create(['nama_organization' => 'Unit SD']);
    $orgB = Organization::create(['nama_organization' => 'Unit SMP']);

    $kuA = User::factory()->create();
    $kuA->assignRole('KEPALA_UNIT');
    $kuA->organizations()->attach($orgA->id);

    $employee = Employee::create(['nama' => 'Pelatih']);

    $prokerA = ProgramKerja::withoutEvents(fn () => ProgramKerja::create([
        'nama_program_kerja' => 'Program SD',
        'id_organization' => $orgA->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]));
    $prokerB = ProgramKerja::withoutEvents(fn () => ProgramKerja::create([
        'nama_program_kerja' => 'Program SMP',
        'id_organization' => $orgB->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH,
    ]));

    $eventA = TanggalPelaksanaanKegiatan::withoutEvents(fn () => TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event SD',
        'id_program_kerja' => $prokerA->id,
        'is_active' => \App\Enums\StatusActiveEvent::ACTIVE->value,
    ]));
    $eventB = TanggalPelaksanaanKegiatan::withoutEvents(fn () => TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Event SMP',
        'id_program_kerja' => $prokerB->id,
        'is_active' => \App\Enums\StatusActiveEvent::ACTIVE->value,
    ]));

    $createHonor = function (TanggalPelaksanaanKegiatan $event, Organization $org, StatusApprovalProposal $status, ?string $submittedAt, string $kegiatan) use ($employee): HonorNonEkskur {
        $honor = HonorNonEkskur::withoutEvents(fn () => HonorNonEkskur::create([
            'bulan' => '12',
            'kegiatan' => $kegiatan,
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'id_employee' => $employee->id,
            'nama_employee' => 'PELATIH',
            'jumlah_honor' => 150000,
        ]));

        PengajuanHonor::withoutEvents(fn () => PengajuanHonor::create([
            'honorable_type' => HonorNonEkskur::class,
            'honorable_id' => $honor->id,
            'id_organization' => $org->id,
            'status_approval' => $status,
            'submitted_at' => $submittedAt,
            'total_amount' => 150000,
            'kegiatan' => $kegiatan,
            'source' => 'Non-Ekskur',
            'nama_employee' => 'PELATIH',
        ]));

        return $honor;
    };

    $pending = $createHonor($eventA, $orgA, StatusApprovalProposal::DIAJUKAN, now()->toDateTimeString(), 'Honor Pending');
    $draftOnly = $createHonor($eventA, $orgA, StatusApprovalProposal::DIAJUKAN, null, 'Honor Draft Belum Submit');
    $approvedUnit = $createHonor($eventA, $orgA, StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT, now()->toDateTimeString(), 'Honor Approved Unit');
    $approvedFinance = $createHonor($eventA, $orgA, StatusApprovalProposal::DIAPPROVE_FINANCE, now()->toDateTimeString(), 'Honor Approved Finance');
    $rejectedUnit = $createHonor($eventA, $orgA, StatusApprovalProposal::DIREJECT_KEPALA_UNIT, null, 'Honor Rejected Unit');
    $rejectedFinance = $createHonor($eventA, $orgA, StatusApprovalProposal::DIREJECT_FINANCE, now()->toDateTimeString(), 'Honor Rejected Finance');

    // Other unit record must never leak into unit A's tabs
    $createHonor($eventB, $orgB, StatusApprovalProposal::DIAJUKAN, now()->toDateTimeString(), 'Honor Unit Lain');

    $this->actingAs($kuA);

    $page = new ApprovalHonorKepalaUnit;
    $tabs = $page->getTabs();

    expect(array_keys($tabs))->toBe([
        'Pending',
        'Approved Unit',
        'Approved Finance',
        'Rejected Unit',
        'Rejected Finance',
    ])
        ->and($tabs['Pending']->getBadge())->toBe(1)
        ->and($tabs['Approved Unit']->getBadge())->toBe(1)
        ->and($tabs['Approved Finance']->getBadge())->toBe(1)
        ->and($tabs['Rejected Unit']->getBadge())->toBe(1)
        ->and($tabs['Rejected Finance']->getBadge())->toBe(1);

    $dummyLivewire = Mockery::mock(\Filament\Tables\Contracts\HasTable::class, \Filament\Actions\Contracts\HasActions::class);
    $dummyLivewire->shouldIgnoreMissing();

    $expectedIds = [
        'Pending' => [$pending->id],
        'Approved Unit' => [$approvedUnit->id],
        'Approved Finance' => [$approvedFinance->id],
        'Rejected Unit' => [$rejectedUnit->id],
        'Rejected Finance' => [$rejectedFinance->id],
    ];

    foreach ($expectedIds as $tabName => $ids) {
        $page->selectTab($tabName);
        $table = $page->table(Table::make($dummyLivewire));
        $actualIds = $table->getQuery()->pluck('id')->all();

        expect($actualIds)->toBe($ids)
            ->and($actualIds)->not->toContain($draftOnly->id);

        $approveAction = $table->getAction('approve');
        $rejectAction = $table->getAction('reject');

        if ($tabName === 'Pending') {
            expect($approveAction->isVisible())->toBeTrue()
                ->and($rejectAction->isVisible())->toBeTrue();
        } else {
            expect($approveAction->isVisible())->toBeFalse()
                ->and($rejectAction->isVisible())->toBeFalse();
        }
    }

    // Invalid tab name is ignored safely
    $page->selectTab('Approved Unit');
    $page->selectTab('NonExistentTab');
    expect($page->activeTab)->toBe('Approved Unit');
});
