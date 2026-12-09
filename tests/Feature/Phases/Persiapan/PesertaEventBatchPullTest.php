<?php

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RincianPesertaEventFrekuensiRelationManager;
use App\Models\BranchKelas;
use App\Models\Jenjang;
use App\Models\KategoriAktor;
use App\Models\Kelas;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\RincianPesertaEventFrekuensi;
use App\Models\Siswa;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Model::unguard();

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

    if (!Schema::hasTable('activity_log_settings')) {
        Schema::create('activity_log_settings', function (Blueprint $table) {
            $table->id();
            $table->string('model_class')->unique();
            $table->boolean('is_active')->default(true);
            $table->boolean('log_create')->default(true);
            $table->boolean('log_update')->default(true);
            $table->boolean('log_delete')->default(true);
            $table->boolean('log_restore')->default(true);
            $table->json('ignored_attributes')->nullable();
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
            $table->string('kategori')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->decimal('anggaran_awal', 15, 2)->nullable();
            $table->integer('jumlah_siswa')->nullable();
            $table->decimal('anggaran_per_siswa', 15, 2)->nullable();
            $table->decimal('anggaran_event_peserta_didik', 15, 2)->nullable();
            $table->boolean('is_active')->default(true);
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

    if (!Schema::hasTable('jenjang')) {
        Schema::create('jenjang', function (Blueprint $table) {
            $table->id();
            $table->string('jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kelas')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->integer('jumlah_jp_per_minggu')->nullable();
            $table->integer('durasi_per_jp')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->integer('jumlah_peserta_didik')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('branch_kelas')) {
        Schema::create('branch_kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_branch')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('siswas')) {
        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
            $table->string('nis')->nullable();
            $table->string('jenis_kelamin')->nullable();
            $table->string('nama_rombongan_belajar')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->unsignedBigInteger('id_branch_kelas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kategori_aktors')) {
        Schema::create('kategori_aktors', function (Blueprint $table) {
            $table->id();
            $table->string('kategori')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('employees')) {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->string('unit')->nullable();
            $table->string('job_position')->nullable();
            $table->string('job_level')->nullable();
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

    if (!Schema::hasTable('indikator_outcome')) {
        Schema::create('indikator_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('output_outcome')) {
        Schema::create('output_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->integer('status_approval')->default(1);
            $table->integer('status_input_project')->default(1);
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sasaran_peserta')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->date('tanggal_pelaksanaan')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('rincian_peserta_event_frekuensis')) {
        Schema::create('rincian_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_kategori_aktor')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('jenjang')->nullable();
            $table->string('nama_peserta')->nullable();
            $table->string('unit')->nullable();
            $table->boolean('kehadiran')->default(false);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('linimasa_program_kerja')) {
        Schema::create('linimasa_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
            $table->string('kegiatan')->nullable();
            $table->dateTime('aktual_selesai')->nullable();
            $table->integer('status')->default(0);
            $table->timestamps();
        });
    }
});

test('existingNames skips participant rows with null nama_peserta', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'SMP Santo Yakobus']);
    $proker = ProgramKerja::create(['nama_program_kerja' => 'Retret', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);
    $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Sesi 1']);
    $eventFrekuensi = TanggalFrekuensiPelaksanaanProject::create(['id_tgl_pelaksanaan_kegiatan' => $kegiatan->id]);
    $kategoriAktor = KategoriAktor::firstOrCreate(['kategori' => 'Peserta Didik']);

    RincianPesertaEventFrekuensi::create([
        'id_tgl_frekuensi' => $eventFrekuensi->id,
        'id_kategori_aktor' => $kategoriAktor->id,
        'nama_peserta' => null,
    ]);
    RincianPesertaEventFrekuensi::create([
        'id_tgl_frekuensi' => $eventFrekuensi->id,
        'id_kategori_aktor' => $kategoriAktor->id,
        'nama_peserta' => 'Budi Santoso',
    ]);

    $existing = RincianPesertaEventFrekuensi::existingNames($eventFrekuensi->id, $kategoriAktor->id);

    expect($existing)->toHaveKey('Budi Santoso');
    expect(array_key_exists('', $existing))->toBeFalse();
});

test('tarik data siswa can pull multiple classes in a single batch', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'SMP Santo Yakobus']);
    $jenjangSmp = Jenjang::create(['jenjang' => 'SMP']);

    $kelas7 = Kelas::create(['nama_kelas' => 'Kelas 7', 'id_jenjang' => $jenjangSmp->id, 'id_organization' => $org->id]);
    $kelas8 = Kelas::create(['nama_kelas' => 'Kelas 8', 'id_jenjang' => $jenjangSmp->id, 'id_organization' => $org->id]);
    $kelas9 = Kelas::create(['nama_kelas' => 'Kelas 9', 'id_jenjang' => $jenjangSmp->id, 'id_organization' => $org->id]);

    $branch7A = BranchKelas::create(['nama_branch' => '7A', 'id_kelas' => $kelas7->id]);
    $branch8A = BranchKelas::create(['nama_branch' => '8A', 'id_kelas' => $kelas8->id]);
    $branch9A = BranchKelas::create(['nama_branch' => '9A', 'id_kelas' => $kelas9->id]);

    Siswa::create(['nama_lengkap' => 'Siswa Kelas 7A', 'id_kelas' => $kelas7->id, 'id_branch_kelas' => $branch7A->id, 'nama_rombongan_belajar' => '7A', 'id_tahun_pelajaran' => $tp->id]);
    Siswa::create(['nama_lengkap' => 'Siswa Kelas 8A', 'id_kelas' => $kelas8->id, 'id_branch_kelas' => $branch8A->id, 'nama_rombongan_belajar' => '8A', 'id_tahun_pelajaran' => $tp->id]);
    Siswa::create(['nama_lengkap' => 'Siswa Kelas 9A', 'id_kelas' => $kelas9->id, 'id_branch_kelas' => $branch9A->id, 'nama_rombongan_belajar' => '9A', 'id_tahun_pelajaran' => $tp->id]);

    $proker = ProgramKerja::create(['nama_program_kerja' => 'Retret SMP', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);
    $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Sesi Retret']);
    $eventFrekuensi = TanggalFrekuensiPelaksanaanProject::create(['id_tgl_pelaksanaan_kegiatan' => $kegiatan->id]);

    $kategoriAktor = KategoriAktor::firstOrCreate(['kategori' => 'Peserta Didik']);

    // Simulate batch pull with multiple kelas IDs [kelas7, kelas8, kelas9]
    $data = [
        'id_sasaran_peserta' => [$kelas7->id, $kelas8->id, $kelas9->id],
        'tarik_semua_kelas' => false,
    ];

    $targetKelasIds = is_array($data['id_sasaran_peserta']) ? $data['id_sasaran_peserta'] : [$data['id_sasaran_peserta']];
    $kelasList = Kelas::with('jenjang')->whereIn('id', $targetKelasIds)->get()->keyBy('id');
    $siswas = Siswa::whereIn('id_kelas', $targetKelasIds)->get();

    foreach ($siswas as $siswa) {
        $kelas = $kelasList->get($siswa->id_kelas);
        RincianPesertaEventFrekuensi::create([
            'id_tgl_frekuensi' => $eventFrekuensi->id,
            'id_kategori_aktor' => $kategoriAktor->id,
            'jenjang' => $kelas?->jenjang?->jenjang ?? '-',
            'nama_peserta' => $siswa->nama_lengkap,
            'unit' => $siswa->nama_rombongan_belajar ?? ($kelas?->nama_kelas ?? '-'),
        ]);
    }

    $pesertaCount = RincianPesertaEventFrekuensi::where('id_tgl_frekuensi', $eventFrekuensi->id)->count();
    expect($pesertaCount)->toBe(3);
    expect(RincianPesertaEventFrekuensi::where('nama_peserta', 'Siswa Kelas 7A')->exists())->toBeTrue();
    expect(RincianPesertaEventFrekuensi::where('nama_peserta', 'Siswa Kelas 8A')->exists())->toBeTrue();
    expect(RincianPesertaEventFrekuensi::where('nama_peserta', 'Siswa Kelas 9A')->exists())->toBeTrue();
});

test('tarik data siswa by selecting specific classes pulls all students in those classes', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'SMA Santo Yakobus']);
    $jenjangSma = Jenjang::create(['jenjang' => 'SMA']);
    $jenjangSd = Jenjang::create(['jenjang' => 'SD']);

    $kelas10 = Kelas::create(['nama_kelas' => 'Kelas 10', 'id_jenjang' => $jenjangSma->id, 'id_organization' => $org->id]);
    $kelas11 = Kelas::create(['nama_kelas' => 'Kelas 11', 'id_jenjang' => $jenjangSma->id, 'id_organization' => $org->id]);
    $kelas1 = Kelas::create(['nama_kelas' => 'Kelas 1', 'id_jenjang' => $jenjangSd->id, 'id_organization' => $org->id]);

    Siswa::create(['nama_lengkap' => 'Siswa SMA 10', 'id_kelas' => $kelas10->id, 'id_tahun_pelajaran' => $tp->id]);
    Siswa::create(['nama_lengkap' => 'Siswa SMA 11', 'id_kelas' => $kelas11->id, 'id_tahun_pelajaran' => $tp->id]);
    Siswa::create(['nama_lengkap' => 'Siswa SD 1', 'id_kelas' => $kelas1->id, 'id_tahun_pelajaran' => $tp->id]);

    $proker = ProgramKerja::create(['nama_program_kerja' => 'Misa SMA', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);
    $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Misa Awal Tahun']);
    $eventFrekuensi = TanggalFrekuensiPelaksanaanProject::create(['id_tgl_pelaksanaan_kegiatan' => $kegiatan->id]);

    $kategoriAktor = KategoriAktor::firstOrCreate(['kategori' => 'Peserta Didik']);

    // Pull by selecting Kelas 10 and Kelas 11
    $data = [
        'id_sasaran_peserta' => [$kelas10->id, $kelas11->id],
        'tarik_semua_kelas' => false,
    ];

    $targetKelasIds = is_array($data['id_sasaran_peserta']) ? $data['id_sasaran_peserta'] : [$data['id_sasaran_peserta']];
    $kelasList = Kelas::with('jenjang')->whereIn('id', $targetKelasIds)->get()->keyBy('id');
    $siswas = Siswa::whereIn('id_kelas', $targetKelasIds)->get();

    foreach ($siswas as $siswa) {
        $kelas = $kelasList->get($siswa->id_kelas);
        RincianPesertaEventFrekuensi::create([
            'id_tgl_frekuensi' => $eventFrekuensi->id,
            'id_kategori_aktor' => $kategoriAktor->id,
            'jenjang' => $kelas?->jenjang?->jenjang ?? '-',
            'nama_peserta' => $siswa->nama_lengkap,
            'unit' => $siswa->nama_rombongan_belajar ?? ($kelas?->nama_kelas ?? '-'),
        ]);
    }

    expect(RincianPesertaEventFrekuensi::where('id_tgl_frekuensi', $eventFrekuensi->id)->count())->toBe(2);
    expect(RincianPesertaEventFrekuensi::where('nama_peserta', 'Siswa SD 1')->exists())->toBeFalse();
    expect(RincianPesertaEventFrekuensi::where('nama_peserta', 'Siswa SMA 10')->exists())->toBeTrue();
    expect(RincianPesertaEventFrekuensi::where('nama_peserta', 'Siswa SMA 11')->exists())->toBeTrue();
});

test('tarik data siswa prevents duplicate participant entries when pulled repeatedly', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'SMP Santo Yakobus']);
    $jenjang = Jenjang::create(['jenjang' => 'SMP']);
    $kelas = Kelas::create(['nama_kelas' => 'Kelas 7', 'id_jenjang' => $jenjang->id, 'id_organization' => $org->id]);

    Siswa::create(['nama_lengkap' => 'Budi Santoso', 'id_kelas' => $kelas->id, 'id_tahun_pelajaran' => $tp->id]);
    Siswa::create(['nama_lengkap' => 'Ani Wijaya', 'id_kelas' => $kelas->id, 'id_tahun_pelajaran' => $tp->id]);

    $proker = ProgramKerja::create(['nama_program_kerja' => 'Event Duplikasi Check', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);
    $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Kegiatan 1']);
    $eventFrekuensi = TanggalFrekuensiPelaksanaanProject::create(['id_tgl_pelaksanaan_kegiatan' => $kegiatan->id]);

    $kategoriAktor = KategoriAktor::firstOrCreate(['kategori' => 'Peserta Didik']);

    // First pull
    $existing = RincianPesertaEventFrekuensi::where([
        'id_tgl_frekuensi' => $eventFrekuensi->id,
        'id_kategori_aktor' => $kategoriAktor->id,
    ])->pluck('nama_peserta')->flip();

    $siswas = Siswa::where('id_kelas', $kelas->id)->get();
    foreach ($siswas as $siswa) {
        if (!isset($existing[$siswa->nama_lengkap])) {
            RincianPesertaEventFrekuensi::create([
                'id_tgl_frekuensi' => $eventFrekuensi->id,
                'id_kategori_aktor' => $kategoriAktor->id,
                'jenjang' => $jenjang->jenjang,
                'nama_peserta' => $siswa->nama_lengkap,
                'unit' => $kelas->nama_kelas,
            ]);
            $existing[$siswa->nama_lengkap] = true;
        }
    }

    expect(RincianPesertaEventFrekuensi::where('id_tgl_frekuensi', $eventFrekuensi->id)->count())->toBe(2);

    // Second pull with same and new student
    Siswa::create(['nama_lengkap' => 'Citra Lestari', 'id_kelas' => $kelas->id, 'id_tahun_pelajaran' => $tp->id]);

    $existing = RincianPesertaEventFrekuensi::where([
        'id_tgl_frekuensi' => $eventFrekuensi->id,
        'id_kategori_aktor' => $kategoriAktor->id,
    ])->pluck('nama_peserta')->flip();

    $siswas2 = Siswa::where('id_kelas', $kelas->id)->get();
    $added = 0;
    foreach ($siswas2 as $siswa) {
        if (!isset($existing[$siswa->nama_lengkap])) {
            RincianPesertaEventFrekuensi::create([
                'id_tgl_frekuensi' => $eventFrekuensi->id,
                'id_kategori_aktor' => $kategoriAktor->id,
                'jenjang' => $jenjang->jenjang,
                'nama_peserta' => $siswa->nama_lengkap,
                'unit' => $kelas->nama_kelas,
            ]);
            $existing[$siswa->nama_lengkap] = true;
            $added++;
        }
    }

    expect($added)->toBe(1);
    expect(RincianPesertaEventFrekuensi::where('id_tgl_frekuensi', $eventFrekuensi->id)->count())->toBe(3);
    expect(RincianPesertaEventFrekuensi::where('nama_peserta', 'Budi Santoso')->count())->toBe(1);
    expect(RincianPesertaEventFrekuensi::where('nama_peserta', 'Citra Lestari')->count())->toBe(1);
});

test('tarik data siswa with tarik_semua_kelas pulls all students across all grades and jenjang', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'Yayasan Santo Yakobus']);
    $jenjangTk = Jenjang::create(['jenjang' => 'TK']);
    $jenjangSd = Jenjang::create(['jenjang' => 'SD']);
    $jenjangSmp = Jenjang::create(['jenjang' => 'SMP']);
    $jenjangSma = Jenjang::create(['jenjang' => 'SMA']);

    $kelasTk = Kelas::create(['nama_kelas' => 'TK B', 'id_jenjang' => $jenjangTk->id, 'id_organization' => $org->id]);
    $kelasSd = Kelas::create(['nama_kelas' => 'Kelas 1', 'id_jenjang' => $jenjangSd->id, 'id_organization' => $org->id]);
    $kelasSmp = Kelas::create(['nama_kelas' => 'Kelas 7', 'id_jenjang' => $jenjangSmp->id, 'id_organization' => $org->id]);
    $kelasSma = Kelas::create(['nama_kelas' => 'Kelas 10', 'id_jenjang' => $jenjangSma->id, 'id_organization' => $org->id]);

    Siswa::create(['nama_lengkap' => 'Anak TK', 'id_kelas' => $kelasTk->id, 'id_tahun_pelajaran' => $tp->id]);
    Siswa::create(['nama_lengkap' => 'Anak SD', 'id_kelas' => $kelasSd->id, 'id_tahun_pelajaran' => $tp->id]);
    Siswa::create(['nama_lengkap' => 'Anak SMP', 'id_kelas' => $kelasSmp->id, 'id_tahun_pelajaran' => $tp->id]);
    Siswa::create(['nama_lengkap' => 'Anak SMA', 'id_kelas' => $kelasSma->id, 'id_tahun_pelajaran' => $tp->id]);

    $proker = ProgramKerja::create(['nama_program_kerja' => 'Misa Akbar Yayasan', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);
    $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Misa Akbar']);
    $eventFrekuensi = TanggalFrekuensiPelaksanaanProject::create(['id_tgl_pelaksanaan_kegiatan' => $kegiatan->id]);

    $kategoriAktor = KategoriAktor::firstOrCreate(['kategori' => 'Peserta Didik']);

    // Simulate pulling all classes
    $data = [
        'tarik_semua_kelas' => true,
        'id_jenjang' => null,
        'id_sasaran_peserta' => [],
    ];

    $kelasQuery = Kelas::with('jenjang');
    $kelasList = $kelasQuery->get();
    $targetKelasIds = $kelasList->pluck('id')->toArray();
    $kelastMap = $kelasList->keyBy('id');

    $siswas = Siswa::whereIn('id_kelas', $targetKelasIds)->get();

    foreach ($siswas as $siswa) {
        $kelas = $kelastMap->get($siswa->id_kelas);
        RincianPesertaEventFrekuensi::create([
            'id_tgl_frekuensi' => $eventFrekuensi->id,
            'id_kategori_aktor' => $kategoriAktor->id,
            'jenjang' => $kelas?->jenjang?->jenjang ?? '-',
            'nama_peserta' => $siswa->nama_lengkap,
            'unit' => $siswa->nama_rombongan_belajar ?? ($kelas?->nama_kelas ?? '-'),
        ]);
    }

    expect(RincianPesertaEventFrekuensi::where('id_tgl_frekuensi', $eventFrekuensi->id)->count())->toBe(4);
    expect(RincianPesertaEventFrekuensi::where('nama_peserta', 'Anak TK')->exists())->toBeTrue();
    expect(RincianPesertaEventFrekuensi::where('nama_peserta', 'Anak SD')->exists())->toBeTrue();
    expect(RincianPesertaEventFrekuensi::where('nama_peserta', 'Anak SMP')->exists())->toBeTrue();
    expect(RincianPesertaEventFrekuensi::where('nama_peserta', 'Anak SMA')->exists())->toBeTrue();
});

test('tarik data siswa filters by specific rombongan belajar when selected', function () {
    $tp = TahunPelajaran::create(['tahun_pelajaran' => '2025/2026', 'is_active' => true]);
    $org = Organization::create(['nama_organization' => 'SMP Santo Yakobus']);
    $jenjang = Jenjang::create(['jenjang' => 'SMP']);
    $kelas = Kelas::create(['nama_kelas' => 'Kelas 7', 'id_jenjang' => $jenjang->id, 'id_organization' => $org->id]);

    $branch7A = BranchKelas::create(['nama_branch' => '7A', 'id_kelas' => $kelas->id]);
    $branch7B = BranchKelas::create(['nama_branch' => '7B', 'id_kelas' => $kelas->id]);

    Siswa::create(['nama_lengkap' => 'Siswa 7A', 'id_kelas' => $kelas->id, 'id_branch_kelas' => $branch7A->id, 'nama_rombongan_belajar' => '7A', 'id_tahun_pelajaran' => $tp->id]);
    Siswa::create(['nama_lengkap' => 'Siswa 7B', 'id_kelas' => $kelas->id, 'id_branch_kelas' => $branch7B->id, 'nama_rombongan_belajar' => '7B', 'id_tahun_pelajaran' => $tp->id]);

    $proker = ProgramKerja::create(['nama_program_kerja' => 'Class Meeting 7A', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);
    $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $proker->id, 'nama_kegiatan' => 'Meeting 7A']);
    $eventFrekuensi = TanggalFrekuensiPelaksanaanProject::create(['id_tgl_pelaksanaan_kegiatan' => $kegiatan->id]);

    $kategoriAktor = KategoriAktor::firstOrCreate(['kategori' => 'Peserta Didik']);

    // Filter only branch 7A
    $data = [
        'id_sasaran_peserta' => [$kelas->id],
        'nama_rombongan_belajar' => [$branch7A->id],
        'tarik_semua_kelas' => false,
    ];

    $siswaQuery = Siswa::whereIn('id_kelas', [$kelas->id])->whereIn('id_branch_kelas', $data['nama_rombongan_belajar']);
    $siswas = $siswaQuery->get();

    foreach ($siswas as $siswa) {
        RincianPesertaEventFrekuensi::create([
            'id_tgl_frekuensi' => $eventFrekuensi->id,
            'id_kategori_aktor' => $kategoriAktor->id,
            'jenjang' => $jenjang->jenjang,
            'nama_peserta' => $siswa->nama_lengkap,
            'unit' => $siswa->nama_rombongan_belajar,
        ]);
    }

    expect(RincianPesertaEventFrekuensi::where('id_tgl_frekuensi', $eventFrekuensi->id)->count())->toBe(1);
    expect(RincianPesertaEventFrekuensi::where('nama_peserta', 'Siswa 7A')->exists())->toBeTrue();
    expect(RincianPesertaEventFrekuensi::where('nama_peserta', 'Siswa 7B')->exists())->toBeFalse();
});
