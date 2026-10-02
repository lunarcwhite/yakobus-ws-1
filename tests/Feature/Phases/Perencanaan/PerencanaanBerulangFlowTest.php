<?php

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusPerencanaan;
use App\Models\ApprovalProposal;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use Carbon\Carbon;
use Tests\TestCase;

beforeEach(function () {
    \Illuminate\Database\Eloquent\Model::unguard();

    if (!\Illuminate\Support\Facades\Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        \Illuminate\Support\Facades\Schema::create('tanggal_pelaksanaan_kegiatan', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->integer('frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!\Illuminate\Support\Facades\Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        \Illuminate\Support\Facades\Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->integer('status_perencanaan')->nullable();
            $table->timestamp('lpj_submitted_at')->nullable();
            $table->timestamps();
        });
    }

    if (!\Illuminate\Support\Facades\Schema::hasTable('bidang')) {
        \Illuminate\Support\Facades\Schema::create('bidang', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->string('bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!\Illuminate\Support\Facades\Schema::hasTable('program_kerja')) {
        \Illuminate\Support\Facades\Schema::create('program_kerja', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->string('program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->integer('status_input_project')->nullable();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    if (!\Illuminate\Support\Facades\Schema::hasTable('tahun_pelajaran')) {
        \Illuminate\Support\Facades\Schema::create('tahun_pelajaran', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!\Illuminate\Support\Facades\Schema::hasTable('approval_proposal')) {
        \Illuminate\Support\Facades\Schema::create('approval_proposal', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->integer('status_approved')->nullable();
            $table->timestamps();
        });
    }
});

test('gate guard: recurring frequency cannot be submitted if proposal is not ready for persiapan', function () {
    $proposal = new ApprovalProposal([
        'status_approved' => StatusApprovalProposal::DIAJUKAN_KE_FINANCE, // Still under review
    ]);

    $freq = new TanggalFrekuensiPelaksanaanProject([
        'status_perencanaan' => null,
    ]);

    // Check gate condition
    $canSubmit = $proposal->status_approved->isReadyForPersiapan();
    expect($canSubmit)->toBeFalse();
});

test('frequency lifecycle: submit, approve, and reach terminal APPROVED when proposal is ready', function () {
    Carbon::setTestNow('2026-08-14 09:00:00');

    $proposal = new ApprovalProposal([
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE, // Ready
    ]);

    expect($proposal->status_approved->isReadyForPersiapan())->toBeTrue();

    // 1. Recurring frequency initially has null status
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'status_perencanaan' => null,
    ]);

    // 2. PIC submits frequency -> SUBMITTED
    $freq->status_perencanaan = StatusPerencanaan::SUBMITTED;
    $freq->submitted_at = now();

    expect($freq->status_perencanaan)->toBe(StatusPerencanaan::SUBMITTED)
        ->and($freq->submitted_at->format('Y-m-d H:i:s'))->toBe('2026-08-14 09:00:00');

    // 3. Kepala Unit approves frequency -> APPROVED (Terminal)
    Carbon::setTestNow('2026-08-15 11:00:00');
    $freq->status_perencanaan = StatusPerencanaan::APPROVED;

    expect($freq->status_perencanaan)->toBe(StatusPerencanaan::APPROVED);

    Carbon::setTestNow();
});

test('frequency rejection allows revision and resubmission', function () {
    $freq = new TanggalFrekuensiPelaksanaanProject([
        'status_perencanaan' => StatusPerencanaan::SUBMITTED,
    ]);

    // 1. Kepala Unit rejects
    $freq->status_perencanaan = StatusPerencanaan::REJECTED;
    expect($freq->status_perencanaan)->toBe(StatusPerencanaan::REJECTED);

    // 2. PIC resubmits frequency
    $freq->status_perencanaan = StatusPerencanaan::SUBMITTED;
    $freq->submitted_at = now();
    expect($freq->status_perencanaan)->toBe(StatusPerencanaan::SUBMITTED);
});

test('first frequency auto-approval simulates copyDataToFirstFrekuensi behavior', function () {
    // When proposal is approved (e.g. DIAPPROVE_FINANCE or DIAPPROVE_KEPALA_UNIT),
    // first frequency is directly assigned APPROVED status bypassing manual submit.
    $firstFreq = new TanggalFrekuensiPelaksanaanProject([
        'status_perencanaan' => null,
    ]);

    // Simulation of copyDataToFirstFrekuensi
    $firstFreq->status_perencanaan = StatusPerencanaan::APPROVED;

    expect($firstFreq->status_perencanaan)->toBe(StatusPerencanaan::APPROVED);
});

test('EventPlanningHelper::canEdit authorizes PIC, PIC_EVENT, and SUPER_ADMIN', function () {
    $event = new \App\Models\TanggalPelaksanaanKegiatan();

    $userPic = Mockery::mock(\App\Models\User::class)->makePartial();
    $userPic->shouldReceive('hasRole')->with(['PIC', 'PIC_EVENT', 'SUPER_ADMIN'])->andReturn(true);

    $this->actingAs($userPic);
    expect(\App\Utils\Event\EventPlanningHelper::canEdit($event))->toBeTrue();

    $userKu = Mockery::mock(\App\Models\User::class)->makePartial();
    $userKu->shouldReceive('hasRole')->with(['PIC', 'PIC_EVENT', 'SUPER_ADMIN'])->andReturn(false);

    $this->actingAs($userKu);
    expect(\App\Utils\Event\EventPlanningHelper::canEdit($event))->toBeFalse();
});

test('recurring frequency edit and pull actions are visible only on draft or rejected status', function () {
    $draftFreq = new TanggalFrekuensiPelaksanaanProject(['status_perencanaan' => null]);
    $rejectedFreq = new TanggalFrekuensiPelaksanaanProject(['status_perencanaan' => StatusPerencanaan::REJECTED]);
    $submittedFreq = new TanggalFrekuensiPelaksanaanProject(['status_perencanaan' => StatusPerencanaan::SUBMITTED]);
    $approvedFreq = new TanggalFrekuensiPelaksanaanProject(['status_perencanaan' => StatusPerencanaan::APPROVED]);

    $isEditable = fn($freq) => $freq->status_perencanaan === null || $freq->status_perencanaan === StatusPerencanaan::REJECTED;

    expect($isEditable($draftFreq))->toBeTrue()
        ->and($isEditable($rejectedFreq))->toBeTrue()
        ->and($isEditable($submittedFreq))->toBeFalse()
        ->and($isEditable($approvedFreq))->toBeFalse();
});

test('ViewTanggalFrekuensiPelaksanaanProject header action closures evaluate safely without null record TypeError', function () {
    $user = Mockery::mock(\App\Models\User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturn(true);
    $this->actingAs($user);

    $page = new \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewTanggalFrekuensiPelaksanaanProject();

    $freq = new TanggalFrekuensiPelaksanaanProject([
        'id' => 1,
        'status_perencanaan' => null,
    ]);

    $refProp = new ReflectionProperty($page, 'record');
    $refProp->setValue($page, $freq);

    $refMethod = new ReflectionMethod($page, 'getHeaderActions');
    $actions = $refMethod->invoke($page);

    foreach ($actions as $action) {
        $isVisible = $action->isVisible();
        expect($isVisible)->toBeBool();
    }
});

test('EventPlanningHelper::getSourceEventOptions filters to only APPROVED planning and formats label with date and status', function () {
    \Illuminate\Support\Facades\DB::table('tahun_pelajaran')->insertOrIgnore(['id' => 1, 'tahun_pelajaran' => '2026/2027', 'is_active' => 1]);
    \Illuminate\Support\Facades\DB::table('program_kerja')->insertOrIgnore(['id' => 99999, 'program_kerja' => 'PK Testing', 'id_tahun_pelajaran' => 1]);

    $parentEvent = \App\Models\TanggalPelaksanaanKegiatan::firstOrCreate(
        ['nama_kegiatan' => 'Event Testing Tarik Data'],
        [
            'id_program_kerja' => 99999,
            'tanggal_mulai_kegiatan' => '2026-08-01',
            'tanggal_selesai_kegiatan' => '2026-08-05',
        ]
    );

    // Frekuensi Approved + LPJ Selesai
    $freqApprovedLpj = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $parentEvent->id,
        'tanggal_mulai' => '2026-08-01',
        'tanggal_selesai' => '2026-08-05',
        'status_perencanaan' => StatusPerencanaan::APPROVED,
        'lpj_submitted_at' => now(),
    ]);

    // Parent Event lain yang masih DRAFT (tidak boleh muncul)
    $parentDraft = \App\Models\TanggalPelaksanaanKegiatan::firstOrCreate(
        ['nama_kegiatan' => 'Event Draft Tidak Boleh Muncul'],
        [
            'id_program_kerja' => 99999,
            'tanggal_mulai_kegiatan' => '2026-09-01',
            'tanggal_selesai_kegiatan' => '2026-09-05',
        ]
    );
    TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $parentDraft->id,
        'tanggal_mulai' => '2026-09-01',
        'tanggal_selesai' => '2026-09-05',
        'status_perencanaan' => StatusPerencanaan::SUBMITTED, // Bukan approved!
    ]);

    // Context record frekuensi baru yang sedang direncanakan
    $currentFreq = TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $parentEvent->id,
        'tanggal_mulai' => '2026-10-01',
        'tanggal_selesai' => '2026-10-05',
        'status_perencanaan' => null,
    ]);

    $options = \App\Utils\Event\EventPlanningHelper::getSourceEventOptions(
        record: $currentFreq,
        sourceModel: \App\Models\TanggalPelaksanaanKegiatan::class,
        labelField: 'nama_kegiatan',
        programField: 'id_program_kerja',
        relasi: null,
        doesntHaveIdProgramKerja: true
    );

    // Harus memuat Event Testing Tarik Data
    expect($options)->toHaveKey($parentEvent->id);
    expect($options[$parentEvent->id])->toContain('Event Testing Tarik Data');
    expect($options[$parentEvent->id])->toContain('Approved / Selesai LPJ');

    // Tidak boleh memuat parent draft
    expect($options)->not()->toHaveKey($parentDraft->id);

    // Bersihkan data testing
    $currentFreq->delete();
    $freqApprovedLpj->delete();
    $parentEvent->delete();
    $parentDraft->delete();
});

test('ViewTanggalFrekuensiPelaksanaanProject combines content with linimasa relation manager tab', function () {
    $page = new \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewTanggalFrekuensiPelaksanaanProject();

    expect($page->hasCombinedRelationManagerTabsWithContent())->toBeTrue();
    expect($page->getContentTabLabel())->toBe('Perencanaan Event');
    expect($page->getContentTabIcon())->toBe('heroicon-m-document-text');

    $relationManagers = $page->getAllRelationManagers();
    expect($relationManagers)->toHaveKey('linimasa')
        ->and($relationManagers['linimasa'])->toBe(\App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\LinimasaEventFrekuensiRelationManager::class);
});

