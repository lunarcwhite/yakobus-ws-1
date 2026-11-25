<?php

namespace Tests\Feature\Evaluasi;

use App\Filament\Pages\EvaluasiKuartal\DashboardEvaluasiKuartal;
use App\Models\Organization;
use App\Models\QuartalDate;
use App\Models\TahunPelajaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

beforeEach(function () {
    Model::unguard();

    if (!Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('permissions')) {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('model_has_permissions')) {
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (!Schema::hasTable('role_has_permissions')) {
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->index(['permission_id', 'role_id']);
        });
    }

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('quartal_dates')) {
        Schema::create('quartal_dates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_quartal')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('status_active')->default(false);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->decimal('anggaran_awal', 15, 2)->default(0);
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->integer('jumlah_siswa')->default(0);
            $table->decimal('anggaran_per_siswa', 15, 2)->default(0);
            $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
            $table->string('kategori')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_tampilkan')->default(true);
            $table->timestamp('tanggal_kunci_design_phase')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('siswas')) {
        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sumber_danas')) {
        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_sumber_dana')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->integer('status_approval')->default(0);
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_outcome')) {
        Schema::create('output_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->string('target')->nullable();
            $table->string('output_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->integer('frekuensi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('approval_proposal')) {
        Schema::create('approval_proposal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->dateTime('stamp_diajukan_ke_kepala_unit')->nullable();
            $table->integer('status_approved')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->dateTime('pelaksanaan_submitted_at')->nullable();
            $table->dateTime('lpj_submitted_at')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kegiatan_output_kuncis')) {
        Schema::create('kegiatan_output_kuncis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->string('target')->nullable();
            $table->string('output_kunci')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('linimasa_program_kerjas')) {
        Schema::create('linimasa_program_kerjas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('kegiatan')->nullable();
            $table->date('rencana_selesai')->nullable();
            $table->dateTime('aktual_selesai')->nullable();
            $table->integer('status')->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->decimal('total_pencairan', 15, 2)->default(0);
            $table->integer('status_approval')->default(0);
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_item_pencairan_anggarans')) {
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->double('jumlah_pengajuan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->decimal('total', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->string('input_phase')->nullable();
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->decimal('q1_kuantitas', 15, 2)->default(1);
            $table->decimal('q2_frekuensi', 15, 2)->default(1);
            $table->decimal('q3_volume', 15, 2)->default(1);
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->decimal('q1_kuantitas', 15, 2)->default(1);
            $table->decimal('q2_frekuensi', 15, 2)->default(1);
            $table->decimal('q3_volume', 15, 2)->default(1);
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('activity_log')) {
        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->string('log_name')->nullable();
            $table->text('description')->nullable();
            $table->nullableMorphs('subject', 'subject');
            $table->nullableMorphs('causer', 'causer');
            $table->string('event')->nullable();
            $table->json('properties')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_kunci_frekuensi_kegiatans')) {
        Schema::create('output_kunci_frekuensi_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->string('target')->nullable();
            $table->text('output_kunci')->nullable();
            $table->string('attachment')->nullable();
            $table->text('aktual')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_peserta_event_frekuensis')) {
        Schema::create('rincian_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('nama_peserta')->nullable();
            $table->boolean('kehadiran')->default(false);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_event_frekuensis')) {
        Schema::create('sasaran_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
            $table->integer('jumlah_peserta')->default(0);
            $table->integer('realisasi_peserta')->nullable();
            $table->timestamps();
        });
    }
});

it('verifies access control: guests cannot access and Super Admin can access', function () {
    Auth::logout();
    expect(DashboardEvaluasiKuartal::canAccess())->toBeFalse();

    Role::findOrCreate('SUPER_ADMIN');
    $user = User::create([
        'name' => 'Super Admin',
        'email' => 'admin_evaluasi@test.com',
    ]);
    $user->assignRole('SUPER_ADMIN');
    Auth::login($user);

    expect(DashboardEvaluasiKuartal::canAccess())->toBeTrue();
});

it('mounts DashboardEvaluasiKuartal page and renders all 5 KPI pillars and comparative table', function () {
    Role::findOrCreate('SUPER_ADMIN');
    $user = User::create([
        'name' => 'Super Admin',
        'email' => 'admin_mount@test.com',
    ]);
    $user->assignRole('SUPER_ADMIN');
    Auth::login($user);

    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
        'status_active' => true,
    ]);

    $org = Organization::create([
        'nama_organization' => 'Unit SD',
        'nama_organization_full' => 'Sekolah Dasar Santo Yakobus',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    Livewire::test(DashboardEvaluasiKuartal::class)
        ->assertSuccessful()
        ->assertSee('Rapor Kinerja')
        ->assertSee('Pengajuan Proposal')
        ->assertSee('Stabilitas Anggaran')
        ->assertSee('Capaian Program Berbasis Output')
        ->assertSee('Dihitung dari event yang sudah submit pelaksanaan')
        ->assertSee('Kedisiplinan Linimasa')
        ->assertSee('Kepatuhan LPJ')
        ->assertSee('Matriks Kinerja')
        ->assertSee('Unit SD');
});

it('offers all matrix groups while starting Finance on LPJ and retaining complete data', function () {
    Role::findOrCreate('KEUANGAN');
    $user = User::create(['name' => 'Finance visual', 'email' => 'finance-matrix@test.com']);
    $user->assignRole('KEUANGAN');
    Auth::login($user);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id, 'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2026-09-30', 'status_active' => true,
    ]);
    $org = Organization::create(['nama_organization' => 'Unit Matriks', 'is_active' => true, 'is_tampilkan' => true]);
    Model::withoutEvents(function () use ($org, $tp) {
        $project = \App\Models\ProgramKerja::create(['nama_program_kerja' => 'Project Matriks', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);
        \App\Models\TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Event Matriks', 'id_program_kerja' => $project->id, 'tanggal_mulai_kegiatan' => '2026-08-10', 'tanggal_selesai_kegiatan' => '2026-08-11']);
    });

    $test = Livewire::test(DashboardEvaluasiKuartal::class)
        ->set('filters.budgeted_only', false)
        ->assertSuccessful()->assertSee('Semua indikator')->assertSee('Unit Matriks')
        ->assertActionExists('export_excel');
    $dom = new \DOMDocument;
    @$dom->loadHTML($test->html());
    $xpath = new \DOMXPath($dom);
    $section = $xpath->query('//div[contains(@class,"evaluasi-section-table")]')->item(0);
    expect($section->getAttribute('x-data'))->toContain("matrixGroup: 'lpj'");
    foreach (['proposal', 'budget', 'output', 'linimasa', 'lpj'] as $group) {
        expect($xpath->query('//table[@class="evaluasi-table"]/thead//th[@data-matrix-group="'.$group.'"]')->length)->toBe(4)
            ->and($xpath->query('//table[@class="evaluasi-table"]/tbody/tr/td[@data-matrix-group="'.$group.'"]')->length)->toBe(3);
    }
});

it('presents budget increases as warnings in the card, matrix and modal', function () {
    Role::findOrCreate('SUPER_ADMIN');
    $user = User::create(['name' => 'Admin visual', 'email' => 'visual-evaluasi@test.com']);
    $user->assignRole('SUPER_ADMIN');
    Auth::login($user);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create(['id_tahun_pelajaran' => $tp->id, 'nama_quartal' => 'Q1', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2026-09-30', 'status_active' => true]);
    $org = Organization::create(['nama_organization' => 'Unit Visual', 'is_active' => true, 'is_tampilkan' => true]);
    Model::withoutEvents(function () use ($org, $tp) {
        $project = \App\Models\ProgramKerja::create(['nama_program_kerja' => 'Project Visual', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);
        $event = \App\Models\TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Event Tambah Pagu', 'id_program_kerja' => $project->id, 'tanggal_mulai_kegiatan' => '2026-08-10', 'tanggal_selesai_kegiatan' => '2026-08-11']);
        \App\Models\TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Event Tanpa Anggaran', 'id_program_kerja' => $project->id, 'tanggal_mulai_kegiatan' => '2026-08-12', 'tanggal_selesai_kegiatan' => '2026-08-12']);
        // Events are disabled for this display fixture, so provide the physical totals explicitly.
        \App\Models\UpdateAnggaranProgramKerja::create(['id_tgl_event' => $event->id, 'harga_satuan' => 100000, 'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1, 'total_budget_line' => 100000]);
        \App\Models\AnggaranProgramKerja::create(['id_tanggal_pelaksanaan_kegiatan' => $event->id, 'harga_satuan' => 150000, 'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1, 'total_budget_line' => 150000]);
    });
    $component = Livewire::test(DashboardEvaluasiKuartal::class)->assertSuccessful();
    expect($component->get('summaryData')['total_events'])->toBe(1);
    $component->set('filters.budgeted_only', false);
    expect($component->get('summaryData')['total_events'])->toBe(2);
    $component->set('filters.budgeted_only', true);
    $html = $component->html();
    $dom = new \DOMDocument();
    @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    $xpath = new \DOMXPath($dom);
    $increase = $xpath->query('//div[contains(@class,"breakdown-row") and contains(@title,"Planning lebih besar dari Design")]')->item(0);
    expect($increase)->not->toBeNull()->and($increase->getAttribute('class'))->toContain('text-warning');
    $matrixIncrease = $xpath->query('//tr[td[contains(.,"Unit Visual")]]/td[8]')->item(0);
    expect($matrixIncrease)->not->toBeNull()->and($matrixIncrease->getAttribute('class'))->toContain('text-warning');
    $data = \App\Utils\Evaluasi\EvaluasiKuartalHelper::getDrillDownData('budget', 'increased', 'Q1', null, $tp->id, null, true);
    expect($data['items'])->toHaveCount(1)->and($data['items'][0]['status_color'])->toBe('warning');
    $modal = view('filament.pages.evaluasi-kuartal.detail-modal', ['data' => $data])->render();
    expect($modal)->toContain('badge-warning')->toContain('+Rp 50.000');
    $directory = storage_path('framework/testing/pola3-visual');
    \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
    file_put_contents($directory . '/dashboard.html', $html);
    file_put_contents($directory . '/modal.html', $modal);
    $excel = \App\Utils\Evaluasi\EvaluasiKuartalHelper::generateExcelFile('Q1', [$org->id], $tp->id);
    $workbook = \PhpOffice\PhpSpreadsheet\IOFactory::load($excel);
    $sheet = $workbook->getSheetByName('Rekapitulasi Per Unit');
    expect((int) $sheet->getCell('J6')->getValue())->toBe(1);
    copy($excel, $directory . '/evaluasi.xlsx');
    unlink($excel);
});

it('handles reactive filter changes and has export action', function () {
    Role::findOrCreate('SUPER_ADMIN');
    $user = User::create([
        'name' => 'Super Admin',
        'email' => 'admin_export@test.com',
    ]);
    $user->assignRole('SUPER_ADMIN');
    Auth::login($user);

    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
        'status_active' => true,
    ]);

    $component = Livewire::test(DashboardEvaluasiKuartal::class);
    $component->assertSuccessful();
    $component->assertActionExists('export_excel');
    expect($component->get('filters.budgeted_only'))->toBeTrue();
    $component->set('filters.budgeted_only', false);
    expect($component->get('filters.budgeted_only'))->toBeFalse();

    // Filter update
    $component->set('filters.quartal', 'Q2');
    expect($component->get('filters.quartal'))->toBe('Q2');
});

it('exports excel successfully with storage path and deleteFileAfterSend', function () {
    Role::findOrCreate('SUPER_ADMIN');
    $user = User::create(['name' => 'Admin Export Excel', 'email' => 'admin-export-excel@test.com']);
    $user->assignRole('SUPER_ADMIN');
    Auth::login($user);

    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
        'status_active' => true,
    ]);

    $component = Livewire::test(DashboardEvaluasiKuartal::class);
    $action = $component->instance()->getAction('export_excel');
    expect($action)->not->toBeNull();

    $response = $action->call();
    expect($response)->toBeInstanceOf(\Symfony\Component\HttpFoundation\BinaryFileResponse::class);
    $filePath = $response->getFile()->getPathname();
    expect(str_replace('\\', '/', $filePath))->toStartWith(str_replace('\\', '/', storage_path('app/exports')));
    expect(file_exists($filePath))->toBeTrue();

    $workbook = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    expect($workbook->getSheetNames())->toBe([
        'Rekapitulasi Per Unit',
        'Ringkasan KPI 5 Pilar',
        'Detail Per Event',
        'Detail Proposal',
        'Detail Anggaran',
        'Detail Output & Partisipasi',
        'Detail Linimasa',
        'Detail LPJ (H+30)',
    ]);
    @unlink($filePath);
});

it('enforces unit ACL and active filters across all sheets when exporting via DashboardEvaluasiKuartal', function () {
    Role::findOrCreate('KEPALA_UNIT');
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
        'status_active' => true,
    ]);

    $orgSma = Organization::create(['nama_organization' => 'Unit SMA', 'is_active' => true, 'is_tampilkan' => true]);
    $orgTk = Organization::create(['nama_organization' => 'Unit TK', 'is_active' => true, 'is_tampilkan' => true]);

    $prokerSma = \App\Models\ProgramKerja::create(['nama_program_kerja' => 'Proker SMA', 'id_organization' => $orgSma->id, 'id_tahun_pelajaran' => $tp->id]);
    $prokerTk = \App\Models\ProgramKerja::create(['nama_program_kerja' => 'Proker TK', 'id_organization' => $orgTk->id, 'id_tahun_pelajaran' => $tp->id]);

    $evSma = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerSma->id,
        'nama_kegiatan' => 'Event Beranggaran SMA',
        'tanggal_mulai_kegiatan' => '2026-08-10',
        'tanggal_selesai_kegiatan' => '2026-08-11',
    ]);
    \App\Models\AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evSma->id,
        'harga_satuan' => 200000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'total_budget_line' => 200000,
    ]);

    $evTk = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerTk->id,
        'nama_kegiatan' => 'Event Rahasia TK',
        'tanggal_mulai_kegiatan' => '2026-08-10',
        'tanggal_selesai_kegiatan' => '2026-08-11',
    ]);
    \App\Models\AnggaranProgramKerja::create([
        'id_tanggal_pelaksanaan_kegiatan' => $evTk->id,
        'harga_satuan' => 300000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'total_budget_line' => 300000,
    ]);

    $userSma = User::create(['name' => 'Kepala Unit SMA', 'email' => 'ku-export-acl@test.com']);
    $userSma->assignRole('KEPALA_UNIT');
    $userSma->organizations()->attach($orgSma->id);
    Auth::login($userSma);

    $component = Livewire::test(DashboardEvaluasiKuartal::class);
    $response = $component->instance()->getAction('export_excel')->call();
    $filePath = $response->getFile()->getPathname();

    $workbook = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $detailEventSheet = $workbook->getSheetByName('Detail Per Event');
    $detailPropSheet = $workbook->getSheetByName('Detail Proposal');
    $detailBudgetSheet = $workbook->getSheetByName('Detail Anggaran');

    expect($detailEventSheet->getCell('D5')->getValue())->toBe('Event Beranggaran SMA');
    expect($detailEventSheet->getCell('D6')->getValue())->toBe('1 Event');
    expect($detailPropSheet->getCell('D5')->getValue())->toBe('Event Beranggaran SMA');
    expect($detailBudgetSheet->getCell('D5')->getValue())->toBe('Event Beranggaran SMA');

    // Pastikan tidak ada record Unit TK bocor di sheet mana pun
    foreach ($workbook->getAllSheets() as $sheet) {
        foreach ($sheet->toArray() as $row) {
            expect(implode(' ', array_map('strval', $row)))->not->toContain('Event Rahasia TK');
        }
    }

    @unlink($filePath);
});

it('initializes the budget filter for old sessions while retaining explicit choices', function () {
    Role::findOrCreate('SUPER_ADMIN');
    $user = User::create(['name' => 'Admin Filter', 'email' => 'filter-session@test.com']);
    $user->assignRole('SUPER_ADMIN');
    Auth::login($user);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $key = md5(DashboardEvaluasiKuartal::class) . '_filters';
    session()->put($key, ['quartal' => 'Q2', 'tahun_pelajaran' => (string) $tp->id, 'budgeted_only' => false]);

    $page = Livewire::test(DashboardEvaluasiKuartal::class)->assertSuccessful();
    expect($page->get('filters.budgeted_only'))->toBeTrue()
        ->and($page->get('filters.quartal'))->toBe('Q2');
    $page->set('filters.budgeted_only', false);
    $reopened = Livewire::test(DashboardEvaluasiKuartal::class)->assertSuccessful();
    expect($reopened->get('filters.budgeted_only'))->toBeFalse()
        ->and($reopened->get('filters.quartal'))->toBe('Q2');
});

it('strictly confines view to single unit for KEPALA_UNIT while PLH and SUPER_ADMIN see all units', function () {
    Role::findOrCreate('KEPALA_UNIT');
    Role::findOrCreate('PLH');

    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
        'status_active' => true,
    ]);

    $orgSma = Organization::create([
        'nama_organization' => 'Unit SMA',
        'nama_organization_full' => 'SMA Santo Yakobus',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    $orgTk = Organization::create([
        'nama_organization' => 'Unit TK',
        'nama_organization_full' => 'TK Santo Yakobus',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    // Create an event for SMA and TK so they appear in rekap
    $prokerSma = \App\Models\ProgramKerja::create([
        'nama_program_kerja' => 'Proker SMA',
        'id_organization' => $orgSma->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);
    \App\Models\TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerSma->id,
        'nama_kegiatan' => 'Event SMA',
        'tanggal_mulai_kegiatan' => '2026-08-01',
        'tanggal_selesai_kegiatan' => '2026-08-02',
    ]);

    $prokerTk = \App\Models\ProgramKerja::create([
        'nama_program_kerja' => 'Proker TK',
        'id_organization' => $orgTk->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);
    \App\Models\TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prokerTk->id,
        'nama_kegiatan' => 'Event TK',
        'tanggal_mulai_kegiatan' => '2026-08-05',
        'tanggal_selesai_kegiatan' => '2026-08-06',
    ]);

    // 1. Non-admin: Kepala Unit SMA
    $userSma = User::create([
        'name' => 'Kepala Unit SMA',
        'email' => 'ku_sma@test.com',
    ]);
    $userSma->assignRole('KEPALA_UNIT');
    $userSma->organizations()->attach($orgSma->id);
    Auth::login($userSma);

    Livewire::test(DashboardEvaluasiKuartal::class)
        ->assertSuccessful()
        ->assertSee('Unit SMA')
        ->assertDontSee('Unit TK');

    // 2. Global executive: PLH (Executive Director)
    $userPlh = User::create([
        'name' => 'Executive Director',
        'email' => 'plh@test.com',
    ]);
    $userPlh->assignRole('PLH');
    Auth::login($userPlh);

    Livewire::test(DashboardEvaluasiKuartal::class)
        ->assertSuccessful()
        ->assertSee('Unit SMA')
        ->assertSee('Unit TK');

    // 3. Multi-select filtering: PLH selects only SMA
    $compSmaOnly = Livewire::test(DashboardEvaluasiKuartal::class)
        ->set('filters.budgeted_only', false)
        ->set('filters.id_organization', [(string) $orgSma->id])
        ->assertSuccessful();

    $rekapSmaOnly = $compSmaOnly->get('rekapPerUnit');
    expect(array_keys($rekapSmaOnly))->toBe([$orgSma->id]);
    expect(collect($rekapSmaOnly)->pluck('nama')->all())->toBe(['Unit SMA']);

    // 4. Multi-select filtering: PLH selects both SMA and TK
    $compBoth = Livewire::test(DashboardEvaluasiKuartal::class)
        ->set('filters.budgeted_only', false)
        ->set('filters.id_organization', [(string) $orgSma->id, (string) $orgTk->id])
        ->assertSuccessful();

    $rekapBoth = $compBoth->get('rekapPerUnit');
    expect(array_keys($rekapBoth))->toEqualCanonicalizing([$orgSma->id, $orgTk->id]);
});

it('mounts viewDetail action and renders modal with audit source, accountability reason, and drill-down items', function () {
    Role::findOrCreate('SUPER_ADMIN');
    $user = User::create([
        'name' => 'Super Admin',
        'email' => 'admin_modal@test.com',
    ]);
    $user->assignRole('SUPER_ADMIN');
    Auth::login($user);

    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
        'status_active' => true,
    ]);

    $org = Organization::create([
        'nama_organization' => 'Unit SD',
        'nama_organization_full' => 'Sekolah Dasar Santo Yakobus',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    $proker = \App\Models\ProgramKerja::create([
        'nama_program_kerja' => 'Proker Lomba Robotik',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $pic = \App\Models\Employee::create(['nama' => 'Siti Rahma']);
    $event = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'id_employee' => $pic->id,
        'nama_kegiatan' => 'Kompetisi Robotik Nasional',
        'tanggal_mulai_kegiatan' => '2026-08-10',
        'tanggal_selesai_kegiatan' => '2026-08-11',
    ]);

    \App\Models\ApprovalProposal::create([
        'id_program_kerja' => $proker->id,
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'stamp_diajukan_ke_kepala_unit' => '2026-07-15 08:30:00', // 26 days before (> 14 days)
    ]);

    $component = Livewire::test(DashboardEvaluasiKuartal::class);
    $component->assertSuccessful();
    $component->assertActionExists('viewDetail');

    // Mount action for proposal pillar
    $component->mountAction('viewDetail', [
        'key' => 'proposal',
        'filter_type' => 'all',
        'heading' => 'Audit Pengajuan Proposal',
        'subheading' => 'Transparansi selisih tanggal pengajuan proposal',
    ]);

    $component->assertActionMounted('viewDetail');

    // Verify modal view rendering directly with audit source and accountability reasons
    $drillDownData = \App\Utils\Evaluasi\EvaluasiKuartalHelper::getDrillDownData('proposal', 'all', 'Q1', null, $tp->id);
    $modalHtml = view('filament.pages.evaluasi-kuartal.detail-modal', ['data' => $drillDownData])->render();

    expect($modalHtml)->toContain('Transparansi & Akuntabilitas Sumber Data');
    expect($modalHtml)->toContain('Tabel Database Acuan:');
    expect($modalHtml)->toContain('approval_proposal');
    expect($modalHtml)->toContain('Kompetisi Robotik Nasional');
    expect($modalHtml)->toContain('PIC Event');
    expect($modalHtml)->toContain('Siti Rahma');
    expect($modalHtml)->toContain('Memenuhi batas kepatuhan perencanaan');

    // Verify output pillar modal rendering with string percentage stat without TypeError
    $outputDrillData = \App\Utils\Evaluasi\EvaluasiKuartalHelper::getDrillDownData('output', 'all', 'Q1', null, $tp->id);
    $outputModalHtml = view('filament.pages.evaluasi-kuartal.detail-modal', ['data' => $outputDrillData])->render();
    expect($outputModalHtml)->toContain('rincian_peserta_event_frekuensis');
    expect($outputModalHtml)->toContain('Rerata Kehadiran');
    expect($outputModalHtml)->toContain('Output Tanpa Dokumen Luaran');
    expect($outputModalHtml)->toContain('Transparansi Sumber:');
    expect($outputModalHtml)->toContain('Submit Pelaksanaan');

    // Verify LPJ pillar modal rendering with Dana Dicairkan and status
    $lpjDrillData = \App\Utils\Evaluasi\EvaluasiKuartalHelper::getDrillDownData('lpj', 'all', 'Q1', null, $tp->id);
    expect($lpjDrillData['title'])->toContain('Audit Kepatuhan Penyelesaian LPJ');
    $lpjModalHtml = view('filament.pages.evaluasi-kuartal.detail-modal', ['data' => $lpjDrillData])->render();
    expect($lpjModalHtml)->toContain('Dana Dicairkan');
    expect($lpjModalHtml)->toContain('Nama Kegiatan Selesai');
});

it('renders scorecard without mini-grid box and displays deleted output items with names', function () {
    Role::findOrCreate('SUPER_ADMIN');
    $user = User::create([
        'name' => 'Super Admin Test',
        'email' => 'admin_test_del@test.com',
    ]);
    $user->assignRole('SUPER_ADMIN');
    Auth::login($user);

    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    QuartalDate::create([
        'id_tahun_pelajaran' => $tp->id,
        'nama_quartal' => 'Q1',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-09-30',
        'status_active' => true,
    ]);

    $org = Organization::create([
        'nama_organization' => 'Unit SMP',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    $proker = \App\Models\ProgramKerja::create([
        'nama_program_kerja' => 'Proker Penulisan Ilmiah',
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
    ]);

    $event = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Workshop Karya Ilmiah Remaja',
        'tanggal_mulai_kegiatan' => '2026-08-01',
        'tanggal_selesai_kegiatan' => '2026-08-02',
    ]);

    $freq = \App\Models\TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-08-01',
        'tanggal_selesai' => '2026-08-02',
        'pelaksanaan_submitted_at' => '2026-08-05 10:00:00',
    ]);

    // Active output
    \App\Models\KegiatanOutputKunci::create([
        'id_tgl_event' => $event->id,
        'output_kunci' => 'Naskah Makalah Ilmiah',
    ]);

    // Log deleted output with transformed key Output Outcome
    \Illuminate\Support\Facades\DB::table('activity_log')->insert([
        'subject_type' => \App\Models\KegiatanOutputKunci::class,
        'event' => 'deleted',
        'properties' => json_encode([
            'old' => [
                'Tgl Event' => (string) $event->id,
                'Output Outcome' => 'Draf Proposal Penelitian Terhapus',
            ],
        ]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Livewire::test(DashboardEvaluasiKuartal::class)
        ->assertSuccessful()
        ->assertDontSeeHtml('class="kpi-mini-grid"')
        ->assertDontSeeHtml('class="kpi-deleted-preview"')
        ->assertSee('Output Dihapus (Log)');

    $drill = \App\Utils\Evaluasi\EvaluasiKuartalHelper::getDrillDownData('output', 'dihapus', 'Q1', null, $tp->id);
    $deletedItem = collect($drill['items'])->firstWhere('type', 'dihapus');
    expect($deletedItem)->not->toBeNull();
    expect($deletedItem['nama_item'])->toBe('Draf Proposal Penelitian Terhapus');
    expect($deletedItem['action_label'])->toBe('Lihat Output Kunci');
    expect($deletedItem['pelaksanaan_url'])->toContain('/pelaksanaan?relation=output_kunci');
    expect($deletedItem['url'])->toContain('/pelaksanaan?relation=output_kunci');

    $modalHtml = view('filament.pages.evaluasi-kuartal.detail-modal', ['data' => $drill])->render();
    expect($modalHtml)->toContain('Draf Proposal Penelitian Terhapus');
    expect($modalHtml)->toContain('Output Dihapus dari Perencanaan');
    expect($modalHtml)->toContain('Lihat Output Kunci');
});

it('provides audit log of deleted outputs in OutputKunciFrekuensiKegiatanRelationManager and modal view', function () {
    Role::findOrCreate('SUPER_ADMIN');
    $user = User::create([
        'name' => 'Admin Auditor',
        'email' => 'auditor@test.com',
    ]);
    $user->assignRole('SUPER_ADMIN');
    Auth::login($user);

    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'Unit SMA', 'is_active' => true, 'is_tampilkan' => true]);
    $proker = \App\Models\ProgramKerja::create(['nama_program_kerja' => 'Proker Olahraga', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);
    $event = \App\Models\TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Turnamen Futsal Antar Kelas',
        'tanggal_mulai_kegiatan' => '2026-08-10',
        'tanggal_selesai_kegiatan' => '2026-08-12',
    ]);

    $freq = \App\Models\TanggalFrekuensiPelaksanaanProject::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'tanggal_mulai' => '2026-08-10',
        'tanggal_selesai' => '2026-08-12',
        'pelaksanaan_submitted_at' => '2026-08-15 10:00:00',
    ]);

    // Insert deleted log for this event
    \Illuminate\Support\Facades\DB::table('activity_log')->insert([
        'subject_type' => \App\Models\KegiatanOutputKunci::class,
        'event' => 'deleted',
        'causer_id' => $user->id,
        'properties' => json_encode([
            'old' => [
                'Tgl Event' => (string) $event->id,
                'Output Outcome' => 'Piala Bergilir dan Medali Juara',
                'Target' => '3 Set Piala',
            ],
        ]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $relManager = new \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\OutputKunciFrekuensiKegiatanRelationManager();
    $relManager->ownerRecord = $freq;

    $deletedOutputs = $relManager->getDeletedOutputsFromPlanning();
    expect($deletedOutputs)->toHaveCount(1);
    expect($deletedOutputs[0]['nama_output'])->toBe('Piala Bergilir dan Medali Juara');
    expect($deletedOutputs[0]['target'])->toBe('3 Set Piala');
    expect($deletedOutputs[0]['causer_name'])->toBe('Admin Auditor');

    // Test the modal component blade renders correctly with the audit data
    $modalView = view('filament.components.riwayat-output-dihapus-modal', [
        'deleted' => $deletedOutputs,
        'event' => $event,
    ])->render();

    expect($modalView)->toContain('Audit Log Output Kunci Dihapus Pasca-Desain');
    expect($modalView)->toContain('Piala Bergilir dan Medali Juara');
    expect($modalView)->toContain('3 Set Piala');
    expect($modalView)->toContain('Admin Auditor');
    expect($modalView)->toContain('Turnamen Futsal Antar Kelas');
});


