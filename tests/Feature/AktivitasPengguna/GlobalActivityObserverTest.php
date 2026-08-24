<?php

use App\Models\ActivityLogSetting;
use App\Models\Bidang;
use App\Models\Employee;
use App\Models\FeeTransport;
use App\Models\Organization;
use App\Models\PengajuanHonor;
use App\Models\TahunPelajaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('activity_log');
    Schema::create('activity_log', function (Blueprint $table) {
        $table->bigIncrements('id');
        $table->string('log_name')->nullable();
        $table->text('description');
        $table->nullableMorphs('subject', 'subject');
        $table->nullableMorphs('causer', 'causer');
        $table->string('event')->nullable();
        $table->json('properties')->nullable();
        $table->uuid('batch_uuid')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('activity_log_settings');
    Schema::create('activity_log_settings', function (Blueprint $table) {
        $table->bigIncrements('id');
        $table->string('subject_type')->unique();
        $table->json('events')->nullable();
        $table->boolean('enabled')->default(true);
        $table->timestamps();
    });

    Schema::dropIfExists('organization');
    Schema::create('organization', function (Blueprint $table) {
        $table->id();
        $table->string('nama_organization');
        $table->decimal('anggaran_awal', 15, 2)->default(0);
        $table->decimal('anggaran_organization', 15, 2)->default(0);
        $table->integer('jumlah_siswa')->default(0);
        $table->decimal('anggaran_per_siswa', 15, 2)->default(0);
        $table->decimal('anggaran_event_peserta_didik', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::dropIfExists('tahun_pelajaran');
    Schema::create('tahun_pelajaran', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_pelajaran');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::dropIfExists('employee');
    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama_employee');
        $table->timestamps();
    });

    Schema::dropIfExists('kelas');
    Schema::create('kelas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_jenjang')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('program_kerja');
    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
    Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('siswas');
    Schema::create('siswas', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('pengajuan_honors');
    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->integer('tahun')->nullable();
        $table->decimal('fee_honor', 15, 2)->default(0);
        $table->decimal('transport', 15, 2)->default(0);
        $table->decimal('total_amount', 15, 2)->default(0);
        $table->timestamps();
    });

    Schema::dropIfExists('fee_transports');
    Schema::create('fee_transports', function (Blueprint $table) {
        $table->id();
        $table->string('nama');
        $table->decimal('jumlah', 15, 2)->default(0);
        $table->string('keterangan')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('users');
    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->timestamps();
    });

    ActivityLogSetting::flushCache();
});

it('automatically logs created model with human-readable description and formatted currency', function () {
    $user = User::create(['name' => 'Admin Keuangan', 'email' => 'admin@yakobus.sch.id']);
    $this->actingAs($user);

    $fee = FeeTransport::create([
        'nama' => 'Transport Luar Kota',
        'jumlah' => 150000,
        'keterangan' => 'Transport dinas luar kota',
    ]);

    $activity = Activity::where('subject_type', FeeTransport::class)
        ->where('subject_id', $fee->id)
        ->where('event', 'created')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->description)->toContain("Menambah Fee Transport 'Transport Luar Kota'");
    expect($activity->causer_id)->toBe($user->id);
    expect($activity->properties['attributes']['Jumlah'])->toBe('Rp 150.000');
    expect($activity->properties['attributes']['Nama'])->toBe('Transport Luar Kota');
});

it('automatically resolves foreign keys with id_ prefix and _id suffix into readable names on update', function () {
    $org = Organization::create(['nama_organization' => 'SMP Yakobus']);
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $emp = Employee::create(['nama_employee' => 'Yohanes Guru']);

    $honor = PengajuanHonor::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'id_employee' => $emp->id,
        'nama_employee' => 'YOHANES GURU',
        'fee_honor' => 500000,
        'total_amount' => 500000,
    ]);

    // Perform an update
    $honor->update([
        'fee_honor' => 750000,
        'total_amount' => 750000,
    ]);

    $activity = Activity::where('subject_type', PengajuanHonor::class)
        ->where('subject_id', $honor->id)
        ->where('event', 'updated')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->properties['old']['Fee Honor'])->toBe('Rp 500.000');
    expect($activity->properties['attributes']['Fee Honor'])->toBe('Rp 750.000');
});

it('generates rich comparative narrative when Organization budget and student counts change', function () {
    $org = Organization::create([
        'nama_organization' => 'TK Santo Yakobus',
        'anggaran_awal' => 50000000,
        'anggaran_organization' => 50000000,
        'jumlah_siswa' => 100,
        'anggaran_per_siswa' => 500000,
    ]);

    // Update organization budget and students
    $org->update([
        'anggaran_organization' => 60000000,
        'jumlah_siswa' => 120,
    ]);

    $activity = Activity::where('subject_type', Organization::class)
        ->where('subject_id', $org->id)
        ->where('event', 'updated')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->log_name)->toBe('organization');
    expect($activity->description)->toContain('Baseline Budget Unit dari Rp 50.000.000 menjadi Rp 60.000.000');
    expect($activity->description)->toContain('Jumlah Siswa dari 100 menjadi 120');
});

it('logs deleted event when model is deleted', function () {
    $fee = FeeTransport::create([
        'nama' => 'Uang Saku Event',
        'jumlah' => 100000,
    ]);

    $fee->delete();

    $activity = Activity::where('subject_type', FeeTransport::class)
        ->where('subject_id', $fee->id)
        ->where('event', 'deleted')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->description)->toContain("Menghapus Fee Transport 'Uang Saku Event'");
});

it('does not log models that are disabled via ActivityLogSetting', function () {
    ActivityLogSetting::create([
        'subject_type' => FeeTransport::class,
        'enabled' => false,
    ]);

    $fee = FeeTransport::create([
        'nama' => 'Transport Tidak Dicatat',
        'jumlah' => 50000,
    ]);

    $activity = Activity::where('subject_type', FeeTransport::class)
        ->where('subject_id', $fee->id)
        ->first();

    expect($activity)->toBeNull();
});

it('does not log internal activity log settings changes to prevent recursion', function () {
    $setting = ActivityLogSetting::create([
        'subject_type' => 'App\Models\SomeModel',
        'enabled' => true,
    ]);

    $activity = Activity::where('subject_type', ActivityLogSetting::class)->first();

    expect($activity)->toBeNull();
});
