<?php

use App\Enums\StatusApprovalProposal;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('pengajuan_honors');
    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::dropIfExists('employee');
    Schema::dropIfExists('organization');

    if (!Schema::hasTable('activity_log')) {
        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->string('log_name')->nullable();
            $table->text('description')->nullable();
            $table->nullableMorphs('subject', 'subject');
            $table->nullableMorphs('causer', 'causer');
            $table->json('properties')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->string('event')->nullable();
            $table->timestamps();
        });
    }

    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->string('nama_organization_full')->nullable();
        $table->boolean('tampilkan_di_filter')->default(true);
        $table->boolean('is_active')->default(true);
        $table->boolean('is_tampilkan')->default(true);
        $table->timestamps();
    });

    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama');
        $table->string('unit')->nullable();
        $table->string('employment_status')->nullable();
        $table->timestamps();
    });

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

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
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
    }

    Schema::create('rekap_honor_per_orangs', function (Blueprint $table) {
        $table->id();
        $table->integer('bulan');
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('pelatih_id')->nullable();
        $table->string('nama');
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->double('total_honor', 15, 2)->default(0);
        $table->double('dibayarkan', 15, 2)->nullable();
        $table->date('tanggal_dibayarkan')->nullable();
        $table->text('catatan')->nullable();
        $table->timestamps();
    });

    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
        $table->unsignedBigInteger('honorable_id')->nullable();
        $table->string('honorable_type')->nullable();
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->double('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(0);
        $table->double('total_amount', 15, 2)->default(0);
        $table->unsignedTinyInteger('status_approval')->default(0);
        $table->dateTime('submitted_at')->nullable();
        $table->dateTime('approved_at')->nullable();
        $table->dateTime('rejected_at')->nullable();
        $table->dateTime('approved_ku_at')->nullable();
        $table->integer('tahun')->nullable();
        $table->text('catatan')->nullable();
        $table->string('source')->nullable();
        $table->string('tanggal')->nullable();
        $table->timestamps();
    });

    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);
});

test('it redirects unauthenticated user to login for honor cetak-rekap', function () {
    $response = $this->get(route('honor.cetak-rekap'));
    $response->assertRedirect('/login');
});

test('it renders cetak-rekap honor HTML preview with summarizer stats cards for super admin', function () {
    $org = Organization::create([
        'nama_organization' => 'Unit SMA',
        'nama_organization_full' => 'SMA Katolik Santo Yakobus',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    $empInternal = Employee::create([
        'nama' => 'Guru Internal SMA',
        'unit' => 'Unit SMA',
        'employment_status' => 'PKWTT',
    ]);

    $empEksternal = Employee::create([
        'nama' => 'Pelatih Eksternal Basket',
        'unit' => 'Unit SMA',
        'employment_status' => 'PKH',
    ]);

    // Internal honor: Fee 300,000, Transport 50,000 => Total 350,000 (Approved Finance)
    PengajuanHonor::create([
        'id_employee' => $empInternal->id,
        'nama_employee' => 'Guru Internal SMA',
        'unit' => 'Unit SMA',
        'kegiatan' => 'Pendalaman Materi SMA',
        'bulan' => 8,
        'tanggal' => '2026-08-10',
        'source' => 'Pendalaman Materi',
        'fee' => 300000,
        'transport' => true,
        'total_amount' => 350000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    // Eksternal honor: Fee 500,000, Transport 100,000 => Total 600,000 (Approved Finance)
    PengajuanHonor::create([
        'id_employee' => $empEksternal->id,
        'nama_employee' => 'Pelatih Eksternal Basket',
        'unit' => 'Unit SMA',
        'kegiatan' => 'Ekskur Basket SMA',
        'bulan' => 8,
        'tanggal' => '2026-08-15',
        'source' => 'Ekskur',
        'fee' => 500000,
        'transport' => true,
        'total_amount' => 600000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    $user = User::create([
        'name' => 'Super Admin User',
        'email' => 'superadmin_honor@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('SUPER_ADMIN');

    $response = $this->actingAs($user)->get(route('honor.cetak-rekap', [
        'format' => 'per-kegiatan',
        'organization' => 'all',
        'bulan' => 'all',
        'status' => 'approved_finance',
        'in_out' => 'all',
        'source' => 'all',
    ]));

    $response->assertStatus(200);

    // Verify summarizer view variables
    $response->assertViewHas('grandTotalAll', 920000.0);
    $response->assertViewHas('grandTotalHonor', 800000.0);
    $response->assertViewHas('grandTotalTransport', 120000.0);
    $response->assertViewHas('totalIn', 360000.0);
    $response->assertViewHas('totalOut', 560000.0);
    $response->assertViewHas('totalPenerimaCount', 2);
    $response->assertViewHas('countIn', 1);
    $response->assertViewHas('countOut', 1);
    $response->assertViewHas('totalApprovedFinance', 920000.0);
    $response->assertViewHas('totalPendingFinance', 0.0);

    // Verify HTML contains summarizer cards and headings
    $response->assertSee('Total Biaya Honor (Grand Total)');
    $response->assertSee('Rp 920.000');
    $response->assertSee('Total Honor (Fee)');
    $response->assertSee('Rp 800.000');
    $response->assertSee('Total Biaya Transport');
    $response->assertSee('Rp 120.000');
    $response->assertSee('Distribusi &amp; Kategori Biaya Honor', false);
    $response->assertSee('Honor Internal (IN)');
    $response->assertSee('Honor Eksternal (OUT)');
    $response->assertSee('Total Penerima Honor');
    $response->assertSee('Approved Keuangan');
});

test('it renders summarizer accurately in per-individu format', function () {
    $emp = Employee::create([
        'nama' => 'Guru Budi',
        'unit' => 'Unit SMP',
        'employment_status' => 'PKWTT',
    ]);

    PengajuanHonor::create([
        'id_employee' => $emp->id,
        'nama_employee' => 'Guru Budi',
        'unit' => 'Unit SMP',
        'kegiatan' => 'Lomba Sains',
        'bulan' => 9,
        'tanggal' => '2026-09-05',
        'source' => 'Non-Ekskur',
        'fee' => 400000,
        'transport' => false,
        'total_amount' => 400000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_FINANCE->value,
    ]);

    $user = User::create([
        'name' => 'Finance Officer',
        'email' => 'finance_test@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('KEUANGAN');

    $response = $this->actingAs($user)->get(route('honor.cetak-rekap', [
        'format' => 'per-individu',
        'organization' => 'all',
        'bulan' => '9',
        'status' => 'approved_finance',
    ]));

    $response->assertStatus(200);
    $response->assertViewHas('grandTotalAll', 400000.0);
    $response->assertViewHas('grandTotalHonor', 400000.0);
    $response->assertViewHas('grandTotalTransport', 0.0);
    $response->assertSee('Total Biaya Honor (Grand Total)');
    $response->assertSee('Rp 400.000');
    $response->assertSee('1 Individu');
});

test('it displays pending keuangan box when there are pending honor items', function () {
    $emp = Employee::create([
        'nama' => 'Guru Penjas',
        'unit' => 'Unit SD',
        'employment_status' => 'PKWTT',
    ]);

    PengajuanHonor::create([
        'id_employee' => $emp->id,
        'nama_employee' => 'Guru Penjas',
        'unit' => 'Unit SD',
        'kegiatan' => 'Class Meeting SD',
        'bulan' => 10,
        'tanggal' => '2026-10-12',
        'source' => 'Non-Ekskur',
        'fee' => 250000,
        'transport' => false,
        'total_amount' => 250000,
        'status_approval' => StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value, // Pending Finance
    ]);

    $user = User::create([
        'name' => 'Admin Keuangan',
        'email' => 'finance_pending@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('KEUANGAN');

    $response = $this->actingAs($user)->get(route('honor.cetak-rekap', [
        'format' => 'per-kegiatan',
        'organization' => 'all',
        'bulan' => '10',
        'status' => 'all_active',
    ]));

    $response->assertStatus(200);
    $response->assertViewHas('totalPendingFinance', 250000.0);
    $response->assertViewHas('countPendingFinance', 1);
    $response->assertSee('Pending Keuangan');
    $response->assertSee('Rp 250.000');
    $response->assertSee('1 pengajuan menunggu verifikasi Finance');
});

test('honor report supports the preparation scope without including rejected submissions', function () {
    $user = User::create(['name' => 'Finance Scope', 'email' => 'scope_finance@test.com', 'password' => bcrypt('secret')]);
    $user->assignRole('KEUANGAN');
    foreach ([StatusApprovalProposal::DIAJUKAN_KE_FINANCE, StatusApprovalProposal::DIAPPROVE_FINANCE, StatusApprovalProposal::DIREJECT_FINANCE] as $status) {
        PengajuanHonor::create(['nama_employee' => 'Guru ' . $status->value, 'unit' => 'Unit SD', 'kegiatan' => 'Honor Scope', 'bulan' => 10, 'tanggal' => '2026-10-12', 'source' => 'Non-Ekskur', 'fee' => 135, 'total_amount' => 135, 'status_approval' => $status->value]);
    }
    $params = ['format' => 'per-kegiatan', 'organization' => 'all', 'bulan' => '10', 'status' => 'not_rejected_finance'];
    $this->actingAs($user)->get(route('honor.cetak-rekap', $params))->assertOk()
        ->assertViewHas('grandTotalAll', 270.0)->assertSee('Semua Pengajuan selain Ditolak Finance');
    $this->actingAs($user)->get(route('honor.cetak-rekap', array_merge($params, ['cetak' => 'pdf'])))->assertOk()->assertHeader('content-type', 'application/pdf');
});

test('it handles empty dataset gracefully with 0 amounts in summarizer', function () {
    $user = User::create([
        'name' => 'Admin Empty',
        'email' => 'admin_empty@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('SUPER_ADMIN');

    $response = $this->actingAs($user)->get(route('honor.cetak-rekap', [
        'format' => 'per-kegiatan',
        'organization' => 'all',
        'bulan' => '12',
        'status' => 'approved_finance',
    ]));

    $response->assertStatus(200);
    $response->assertViewHas('grandTotalAll', 0.0);
    $response->assertViewHas('grandTotalHonor', 0.0);
    $response->assertViewHas('grandTotalTransport', 0.0);
    $response->assertViewHas('totalPenerimaCount', 0);
    $response->assertSee('Total Biaya Honor (Grand Total)');
    $response->assertSee('Rp 0');
    $response->assertSee('0 Kegiatan');
});

