<?php

use App\Models\Employee;
use App\Models\HonorBinaPrestasiAkademik;
use App\Models\HonorBinaPrestasiNonAkademik;
use App\Models\HonorEkskur;
use App\Models\HonorNonEkskur;
use App\Models\PengajuanHonor;
use App\Models\RekapHonorPerOrang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    Schema::dropIfExists('rincian_honor');
    Schema::create('rincian_honor', function (Blueprint $table) {
        $table->id();
        $table->string('bulan')->nullable();
        $table->string('kegiatan')->nullable();
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->date('tanggal')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->decimal('jumlah_honor', 15, 2)->default(0);
        $table->text('keterangan')->nullable();
        $table->string('bukti')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('honor');
    Schema::create('honor', function (Blueprint $table) {
        $table->id();
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_program_kerja')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('unit')->nullable();
        $table->string('ekstrakurikuler')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('nama_program_api')->nullable();
        $table->string('guru_pendukung_api')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->string('monitoring_id')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->unsignedBigInteger('pelatih_id')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('honor_bina_prestasi_akademik');
    Schema::create('honor_bina_prestasi_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('monitoring_id')->nullable();
        $table->unsignedBigInteger('bp_id')->nullable();
        $table->unsignedBigInteger('bp_kelas_id')->nullable();
        $table->unsignedBigInteger('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('pelatih_id')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->string('bulan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('honor_bina_prestasi_non_akademik');
    Schema::create('honor_bina_prestasi_non_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('monitoring_id')->nullable();
        $table->unsignedBigInteger('bpn_id')->nullable();
        $table->unsignedBigInteger('bpn_kelas_id')->nullable();
        $table->unsignedBigInteger('unit_api_id')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('pelatih_id')->nullable();
        $table->string('nama_pelatih')->nullable();
        $table->string('nama_kegiatan')->nullable();
        $table->string('nama_kelas')->nullable();
        $table->date('tanggal_pertemuan')->nullable();
        $table->string('bulan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->string('link_absensi')->nullable();
        $table->string('api_approval_status')->nullable();
        $table->text('catatan_reject_api')->nullable();
        $table->time('jam_mulai')->nullable();
        $table->time('jam_selesai')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('pengajuan_honors');
    Schema::create('pengajuan_honors', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('honorable_id')->nullable();
        $table->string('honorable_type')->nullable();
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->string('nama_employee')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->string('unit')->nullable();
        $table->string('kegiatan')->nullable();
        $table->decimal('fee', 15, 2)->default(0);
        $table->boolean('transport')->default(false);
        $table->decimal('total_amount', 15, 2)->default(0);
        $table->string('status_approval')->nullable();
        $table->dateTime('submitted_at')->nullable();
        $table->dateTime('approved_at')->nullable();
        $table->dateTime('rejected_at')->nullable();
        $table->dateTime('approved_ku_at')->nullable();
        $table->integer('tahun')->nullable();
        $table->text('catatan')->nullable();
        $table->string('source')->nullable();
        $table->string('tanggal')->nullable();
        $table->unsignedBigInteger('rekap_honor_per_orang_id')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('rekap_honor_per_orangs');
    Schema::create('rekap_honor_per_orangs', function (Blueprint $table) {
        $table->id();
        $table->string('bulan')->nullable();
        $table->unsignedBigInteger('id_employee')->nullable();
        $table->unsignedBigInteger('pelatih_id')->nullable();
        $table->string('nama')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->decimal('total_honor', 15, 2)->default(0);
        $table->decimal('dibayarkan', 15, 2)->default(0);
        $table->date('tanggal_dibayarkan')->nullable();
        $table->text('catatan')->nullable();
        $table->timestamps();
    });

    Schema::dropIfExists('fee_transports');
    Schema::create('fee_transports', function (Blueprint $table) {
        $table->id();
        $table->decimal('jumlah', 15, 2)->default(60000);
        $table->timestamps();
    });

    Schema::dropIfExists('employee');
    Schema::create('employee', function (Blueprint $table) {
        $table->id();
        $table->string('nama');
        $table->string('employee_id')->nullable();
        $table->timestamps();
    });
});

test('HonorNonEkskur capitalizes manual nama_employee and passes uppercase to PengajuanHonor', function () {
    $honor = HonorNonEkskur::create([
        'bulan' => '8',
        'kegiatan' => 'Juri Lomba Seni',
        'nama_employee' => 'budi santoso pratama',
        'tanggal' => '2026-08-20',
        'jumlah_honor' => 250000,
    ]);

    expect($honor->nama_employee)->toBe('BUDI SANTOSO PRATAMA')
        ->and($honor->pengajuanHonor)->not->toBeNull()
        ->and($honor->pengajuanHonor->nama_employee)->toBe('BUDI SANTOSO PRATAMA');
});

test('HonorNonEkskur capitalizes linked Employee name in PengajuanHonor', function () {
    $employee = Employee::create([
        'nama' => 'siti nurhaliza m.pd',
    ]);

    $honor = HonorNonEkskur::create([
        'bulan' => '8',
        'kegiatan' => 'Pemateri Workshop',
        'id_employee' => $employee->id,
        'tanggal' => '2026-08-20',
        'jumlah_honor' => 500000,
    ]);

    expect($honor->pengajuanHonor->nama_employee)->toBe('SITI NURHALIZA M.PD');
});

test('HonorEkskur capitalizes guru_pendukung_api and passes uppercase to PengajuanHonor', function () {
    $honor = HonorEkskur::create([
        'bulan' => '8',
        'ekstrakurikuler' => 'Pramuka',
        'guru_pendukung_api' => 'kak andi kurniawan',
        'tanggal_pertemuan' => '2026-08-20',
        'fee' => 150000,
    ]);

    expect($honor->guru_pendukung_api)->toBe('KAK ANDI KURNIAWAN')
        ->and($honor->pengajuanHonor->nama_employee)->toBe('KAK ANDI KURNIAWAN');
});

test('HonorBinaPrestasiAkademik capitalizes nama_pelatih and passes uppercase to PengajuanHonor', function () {
    $honor = HonorBinaPrestasiAkademik::create([
        'bulan' => '8',
        'nama_kegiatan' => 'Bina Olimpiade Sains',
        'nama_pelatih' => 'dr. hendra wijaya',
        'tanggal_pertemuan' => '2026-08-20',
        'fee' => 300000,
    ]);

    expect($honor->nama_pelatih)->toBe('DR. HENDRA WIJAYA')
        ->and($honor->pengajuanHonor->nama_employee)->toBe('DR. HENDRA WIJAYA');
});

test('HonorBinaPrestasiNonAkademik capitalizes nama_pelatih and passes uppercase to PengajuanHonor', function () {
    $honor = HonorBinaPrestasiNonAkademik::create([
        'bulan' => '8',
        'nama_kegiatan' => 'Bina Musik Ansambel',
        'nama_pelatih' => 'maria christina s.sn',
        'tanggal_pertemuan' => '2026-08-20',
        'fee' => 200000,
    ]);

    expect($honor->nama_pelatih)->toBe('MARIA CHRISTINA S.SN')
        ->and($honor->pengajuanHonor->nama_employee)->toBe('MARIA CHRISTINA S.SN');
});

test('PengajuanHonor and RekapHonorPerOrang mutators enforce uppercase names', function () {
    $pengajuan = PengajuanHonor::create([
        'nama_employee' => 'ahmad dahlan',
        'bulan' => '8',
        'source' => 'Non-Ekskur',
        'fee' => 200000,
    ]);

    expect($pengajuan->nama_employee)->toBe('AHMAD DAHLAN');

    $rekap = RekapHonorPerOrang::create([
        'bulan' => '8',
        'nama' => 'johanes christian',
    ]);

    expect($rekap->nama)->toBe('JOHANES CHRISTIAN');
});

test('migration backfills existing lowercase honor data to uppercase across all tables', function () {
    // Insert raw lowercase records bypassing Eloquent mutators
    \Illuminate\Support\Facades\DB::table('rincian_honor')->insert([
        'nama_employee' => 'lowercase rincian',
        'bulan' => '8',
        'kegiatan' => 'Event A',
    ]);
    \Illuminate\Support\Facades\DB::table('honor')->insert([
        'guru_pendukung_api' => 'lowercase guru ekskur',
        'bulan' => '8',
        'ekstrakurikuler' => 'Ekskur A',
    ]);
    \Illuminate\Support\Facades\DB::table('honor_bina_prestasi_akademik')->insert([
        'nama_pelatih' => 'lowercase pelatih bp',
        'bulan' => '8',
        'nama_kegiatan' => 'BP A',
    ]);
    \Illuminate\Support\Facades\DB::table('honor_bina_prestasi_non_akademik')->insert([
        'nama_pelatih' => 'lowercase pelatih bpn',
        'bulan' => '8',
        'nama_kegiatan' => 'BPN A',
    ]);
    \Illuminate\Support\Facades\DB::table('pengajuan_honors')->insert([
        'nama_employee' => 'lowercase pengajuan',
        'bulan' => '8',
    ]);
    \Illuminate\Support\Facades\DB::table('rekap_honor_per_orangs')->insert([
        'nama' => 'lowercase rekap',
        'bulan' => '8',
    ]);

    // Run the migration
    $migration = require database_path('migrations/2026_08_20_150000_capitalize_existing_honor_names.php');
    $migration->up();

    expect(\Illuminate\Support\Facades\DB::table('rincian_honor')->value('nama_employee'))->toBe('LOWERCASE RINCIAN')
        ->and(\Illuminate\Support\Facades\DB::table('honor')->value('guru_pendukung_api'))->toBe('LOWERCASE GURU EKSKUR')
        ->and(\Illuminate\Support\Facades\DB::table('honor_bina_prestasi_akademik')->value('nama_pelatih'))->toBe('LOWERCASE PELATIH BP')
        ->and(\Illuminate\Support\Facades\DB::table('honor_bina_prestasi_non_akademik')->value('nama_pelatih'))->toBe('LOWERCASE PELATIH BPN')
        ->and(\Illuminate\Support\Facades\DB::table('pengajuan_honors')->value('nama_employee'))->toBe('LOWERCASE PENGAJUAN')
        ->and(\Illuminate\Support\Facades\DB::table('rekap_honor_per_orangs')->value('nama'))->toBe('LOWERCASE REKAP');
});
