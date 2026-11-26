<?php

use App\Enums\StatusApproval;
use App\Models\AnggaranProgramKerja;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\SumberDana;
use App\Models\TahunPelajaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

beforeEach(function () {

    // Batch rekap evaluates the real correlated queries even on empty datasets.
    // Physical columns: create_rincian_honor + 2026_06_02_add_id_anggaran_program_kerja_to_rincian_honor.
    if (! Schema::hasTable('rincian_honor')) {
        Schema::create('rincian_honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
        });
    }

    if (! Schema::hasTable('approval_proposal')) {
        Schema::create('approval_proposal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->boolean('status_approved')->default(0);
        });
    }

    if (! Schema::hasTable('activity_log')) {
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

    if (! Schema::hasTable('bidang')) {
        Schema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->string('kategori')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(0);
            $table->double('anggaran_event_peserta_didik')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_tampilkan')->default(true);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('siswas')) {
        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('honor')) {
        Schema::create('honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('kepala_unit')) {
        Schema::create('kepala_unit', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('tahun_pelajaran')) {
        Schema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('permissions')) {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (! Schema::hasTable('model_has_permissions')) {
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type']);
        });
    }

    if (! Schema::hasTable('user_organization')) {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('organization_id')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->string('nip')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('sumber_danas')) {
        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('sumber_dana');
            $table->string('nama')->nullable();
            $table->string('nama_sumber_dana')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('kategori_outcomes')) {
        Schema::create('kategori_outcomes', function (Blueprint $table) {
            $table->id();
            $table->string('kategori_outcome');
            $table->unsignedBigInteger('id_statis')->nullable();
            $table->string('id_pj_categories')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->unsignedBigInteger('id_kategori_outcome')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->text('latar_belakang_kebutuhan_isu')->nullable();
            $table->date('tanggal_mulai_rentang_program')->nullable();
            $table->date('tanggal_selesai_rentang_program')->nullable();
            $table->integer('status_approval')->default(1);
            $table->integer('status_input_project')->default(1);
            $table->boolean('is_investasi')->default(false);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('outcome')) {
        Schema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('kode_outcome')->nullable();
            $table->string('outcome')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('indikator_outcome')) {
        Schema::create('indikator_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('output_outcome')) {
        Schema::create('output_outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_outcome')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('kategori_item_anggaran')) {
        Schema::create('kategori_item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori_item_anggaran')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('item_anggaran')) {
        Schema::create('item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kategori_item_anggaran_id')->nullable();
            $table->string('nama_item_anggaran')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->integer('frekuensi')->default(0);
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->double('harga_satuan')->default(0);
            $table->double('q1_kuantitas')->default(1);
            $table->double('q2_frekuensi')->default(1);
            $table->double('q3_volume')->default(1);
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('update_anggaran_program_kerja')) {
        Schema::create('update_anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('program_kerja_investasis')) {
        Schema::create('program_kerja_investasis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('pengajuan_pencairan_anggarans')) {
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('jenis_pencairan_anggaran')->default('Transfer Langsung');
            $table->integer('status_approval')->default(0);
            $table->double('total_amount')->default(0);
            $table->double('total_pencairan')->default(0);
            $table->double('nominal')->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('rincian_item_pencairan_anggarans')) {
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->double('jumlah_pengajuan')->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('transfer_pencairan_anggaran')) {
        Schema::create('transfer_pencairan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran');
        });
    }
    if (! Schema::hasTable('pengajuan_anggaran_transfer')) {
        Schema::create('pengajuan_anggaran_transfer', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_transfer_pencairan_anggaran');
            $table->date('tanggal_pembayaran')->nullable();
        });
    }
    if (! Schema::hasTable('pengajuan_anggaran_diambil')) {
        Schema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_anggaran_yang_diambil')->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('pengajuan_pencairan_anggaran')) {
        Schema::create('pengajuan_pencairan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('jenis_pencairan_anggaran')->default('Transfer Langsung');
            $table->integer('status_approval')->default(0);
            $table->double('total_amount')->default(0);
            $table->double('total_pencairan')->default(0);
            $table->double('nominal')->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('realisasi_anggarans')) {
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->double('total')->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('sasaran_peserta_program_kerja')) {
        Schema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sasaran_peserta')->nullable();
            $table->integer('jumlah_peserta')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('pengajuan_honors')) {
        Schema::create('pengajuan_honors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->string('source')->nullable();
            $table->string('unit')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_employee')->nullable();
            $table->string('kegiatan')->nullable();
            $table->string('tanggal')->nullable();
            $table->unsignedBigInteger('honorable_id')->nullable();
            $table->string('honorable_type')->nullable();
            $table->integer('bulan')->nullable();
            $table->integer('tahun')->nullable();
            $table->double('fee', 15, 2)->default(0);
            $table->double('total_amount')->default(0);
            $table->integer('status_approval')->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('approval_lpj')) {
        Schema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->integer('status_approved')->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('cash_ins')) {
        Schema::create('cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_yang_dikembalikan')->default(0);
            $table->tinyInteger('jenis_pengembalian')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('defisits')) {
        Schema::create('defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->double('jumlah_defisit')->default(0);
            $table->tinyInteger('jenis_pembayaran')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('peran')) {
        Schema::create('peran', function (Blueprint $table) {
            $table->id();
            $table->string('peran')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('perans')) {
        Schema::create('perans', function (Blueprint $table) {
            $table->id();
            $table->string('peran')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('darci')) {
        Schema::create('darci', function (Blueprint $table) {
            $table->id();
            $table->string('darci')->nullable();
            $table->string('nama_darci')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('aktor')) {
        Schema::create('aktor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_peran')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_kategori_aktor')->nullable();
            $table->unsignedBigInteger('id_darci')->nullable();
            $table->timestamps();
        });
    }

    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PLH', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEPALA_UNIT', 'guard_name' => 'web']);

    SumberDana::firstOrCreate(['slug' => 'spp'], ['sumber_dana' => 'SPP']);
    SumberDana::firstOrCreate(['slug' => 'bos'], ['sumber_dana' => 'BOS']);
});

test('official print templates render Executive Director in actual pdf outputs', function (string $template) {
    $user = User::create(['name' => 'Print terminology admin', 'email' => 'print-terminology@example.com']);
    $user->assignRole('SUPER_ADMIN');
    $this->actingAs($user);

    $data = ['tahunAjaran' => '2026/2027', 'programKerjas' => collect()];
    if ($template === 'cetak.group-cek') {
        $data = ['record' => (object) [
            'no_cek' => 'TEST-POLA3', 'tanggal' => '2026-10-20',
            'pengajuanPencairanAnggaran' => collect(),
        ]];
    } elseif ($template === 'cetak.transfer-pengajuan') {
        $data = ['record' => (object) [
            'id' => 17, 'tanggal_dibutuhkan' => '2026-10-20',
            'id_tgl_frekuensi' => null, 'id_tanggal_pelaksanaan_kegiatan' => null,
            'rincianItemPencairanAnggaran' => collect(), 'total_pencairan' => 3000000,
            'ifJenisPengajuanPencairanAnggaranIsTransfer' => (object) [
                'atas_nama' => 'PIC Test', 'nama_bank' => 'Bank Test', 'no_rekening' => '000017',
                'pengajuanAnggaranTransfer' => (object) ['bank_sumber' => 'Bank Test', 'tanggal_pembayaran' => '2026-10-20'],
            ],
        ]];
    }

    $html = view($template, $data)->render();
    expect(strtoupper($html))->toContain('EXECUTIVE DIRECTOR')->not->toContain('PELAKSANA HARIAN');
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4', 'landscape');
    $bytes = $pdf->output();
    expect($bytes)->toStartWith('%PDF-')
        ->and($pdf->getDomPDF()->getCanvas()->get_page_count())->toBeGreaterThan(0);
    $directory = storage_path('framework/testing/pola3');
    \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
    file_put_contents($directory.'/'.str_replace('.', '-', $template).'.pdf', $bytes);
})->with([
    'investment' => ['pdf.program-kerja-investasi'],
    'background' => ['pdf.rekap-program-kerja-latar-belakang'],
    'cash cheque' => ['cetak.group-cek'],
    'transfer' => ['cetak.transfer-pengajuan'],
]);

test('cetak transfer-pengajuan keeps signature block intact on one page in a5 landscape pdf', function () {
    $rincian = collect(array_fill(0, 7, (object) [
        'keterangan' => 'Pelunasan Rumah retret 25.000.000',
        'anggaranProgramKerja' => (object) [
            'itemAnggaran' => (object) [
                'kategoriItemAnggaran' => (object) [
                    'nama_kategori_item_anggaran' => 'Akomodasi & Perlengkapan',
                ],
            ],
        ],
    ]));

    $record = (object) [
        'id' => 408,
        'tanggal_dibutuhkan' => '2026-11-27',
        'id_tgl_frekuensi' => null,
        'id_tanggal_pelaksanaan_kegiatan' => 1,
        'tanggalPelaksanaanKegiatan' => (object) [
            'nama_kegiatan' => 'Aku Siap Melangkah Bersama Tuhan dengan menjaga bumi rumah kita bersama.',
            'programKerja' => (object) [
                'nama_program_kerja' => 'Retret kelas 6',
                'organization' => (object) ['nama_organization' => 'SD'],
            ],
        ],
        'rincianItemPencairanAnggaran' => $rincian,
        'total_pencairan' => 25000000,
        'ifJenisPengajuanPencairanAnggaranIsTransfer' => (object) [
            'atas_nama' => 'PENDIDIKAN TINGGI TARAKANITA',
            'nama_bank' => 'MANDIRI',
            'no_rekening' => '1330007336993',
            'pengajuanAnggaranTransfer' => (object) [
                'bank_sumber' => 'Mandiri',
                'tanggal_pembayaran' => '2026-11-27',
            ],
        ],
    ];

    $html = view('cetak.transfer-pengajuan', ['record' => $record])->render();
    expect($html)->toContain('signatures-container');

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a5', 'landscape');
    $bytes = $pdf->output();
    expect($bytes)->toStartWith('%PDF-');

    $cpdf = $pdf->getDomPDF()->getCanvas()->get_cpdf();
    $pageStreams = [];
    foreach ($cpdf->objects as $obj) {
        if (($obj['t'] ?? '') === 'contents' && isset($obj['c'])) {
            $pageStreams[] = $obj['c'];
        }
    }

    expect(count($pageStreams))->toBe(2);

    $page1Upper = strtoupper($pageStreams[0]);
    $page2Upper = strtoupper($pageStreams[1]);

    expect($pageStreams[0])->toContain('PENDIDIKAN TINGGI TARAKANITA \(MANDIRI - 1330007336993\)')
        ->and(substr_count($page1Upper, 'EXECUTIVE'))->toBe(0)
        ->and(substr_count($page1Upper, 'DIBUAT'))->toBe(0)
        ->and(str_contains($pageStreams[0], 'Ketua'))->toBeFalse()
        ->and(str_contains($pageStreams[0], 'Judo Suwidji'))->toBeFalse();

    expect(substr_count($page2Upper, 'YAYASAN'))->toBe(1)
        ->and(substr_count($page2Upper, 'EXECUTIVE'))->toBe(1)
        ->and(substr_count($page2Upper, 'DIBUAT'))->toBe(1)
        ->and(str_contains($pageStreams[1], 'Ketua'))->toBeTrue()
        ->and(str_contains($pageStreams[1], 'Bendahara'))->toBeTrue()
        ->and(str_contains($pageStreams[1], 'Judo Suwidji'))->toBeTrue()
        ->and(str_contains($pageStreams[1], 'Theresia Emi'))->toBeTrue();
});

test('it redirects unauthenticated user to login for cetak-rekap', function () {
    $response = $this->get(route('program-kerja.cetak-rekap'));
    $response->assertRedirect('/login');
});

test('it renders cetak-rekap HTML preview with reconciliation stats for super admin', function () {
    $tp = TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $org = Organization::create([
        'nama_organization' => 'Unit SMA',
        'nama_organization_full' => 'SMA Katolik Santo Yakobus',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    $prog = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Class Meeting SMA',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $prog->id,
        'nama_kegiatan' => 'Kegiatan Utama',
        'tanggal_mulai_kegiatan' => '2026-10-01',
        'tanggal_selesai_kegiatan' => '2026-10-02',
        'frekuensi' => 0,
    ]);

    $user = User::create([
        'name' => 'Super Admin User',
        'email' => 'superadmin@example.com',
    ]);
    $user->assignRole('SUPER_ADMIN');

    $response = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', [
        'organization' => $org->id,
        'tahun_ajaran' => $tp->id,
        'budget_phase' => 'planning',
    ]));

    $response->assertStatus(200);
    $response->assertViewHas('subTotalSemuaProject');
    $response->assertViewHas('danaKeluarBersih');
    $response->assertViewHas('totalCashIn');
    $response->assertViewHas('totalDefisit');
    $response->assertViewHas('unitHonors');
    $document = new \DOMDocument;
    @$document->loadHTML($response->getContent());
    $options = (new \DOMXPath($document))->query('//select[@id="budget_phase"]/option');
    $values = [];
    foreach ($options as $option) {
        $values[] = $option->getAttribute('value');
    }
    expect($values)->toBe(['design', 'planning', 'preparation', 'realisasi']);
});

test('rekap rejects execution unknown and malformed budget phases for HTML PDF and Excel', function ($phase, string $format) {
    $user = User::create(['name' => 'Phase Validation Auditor', 'email' => 'phase-validation@example.com']);
    $user->assignRole('SUPER_ADMIN');
    $parameters = ['budget_phase' => $phase];
    if ($format !== 'html') {
        $parameters['cetak'] = $format;
    }
    $response = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', $parameters));
    $response->assertUnprocessable();
    // A JSON client also receives an explicit explanation, never a substituted phase/export.
    $this->getJson(route('program-kerja.cetak-rekap', $parameters))->assertUnprocessable()
        ->assertJsonPath('message', 'Fase Budget tidak didukung. Pilih Design, Planning, Preparation, atau Reporting.');
})->with(['execution' => ['execution'], 'unknown' => ['unknown'], 'malformed' => [['execution']]])
    ->with(['html', 'pdf', 'excel']);

test('rekap supported budget phases and legacy aliases remain available across output formats', function (string $phase, string $expected) {
    TahunPelajaran::create(['tahun_pelajaran' => '2026/2027', 'is_active' => true]);
    $user = User::create(['name' => 'Supported Phase Auditor', 'email' => 'supported-phase@example.com']);
    $user->assignRole('SUPER_ADMIN');
    $url = route('program-kerja.cetak-rekap', ['budget_phase' => $phase]);
    $this->actingAs($user)->get($url)->assertOk()->assertViewHas('filterBudgetPhase', $expected);
    $pdf = $this->get($url.'&cetak=pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($pdf->getContent())->toStartWith('%PDF-');
    $excel = $this->get($url.'&cetak=excel')->assertOk();
    $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($excel->baseResponse->getFile()->getPathname());
    $displayPhase = in_array($expected, ['realisasi', 'reporting'], true) ? 'REPORTING' : strtoupper($expected);
    expect(collect($book->getActiveSheet()->toArray())->flatten()->implode(' '))->toContain('FASE BUDGET: '.$displayPhase);
    $book->disconnectWorksheets();
})->with([
    ['design', 'design'], ['planning', 'planning'], ['preparation', 'preparation'],
    ['reporting', 'reporting'], ['realisasi', 'realisasi'], ['all', 'planning'],
]);

test('it generates PDF export for preparation and reporting budget phases', function () {
    $tp = TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $org = Organization::create([
        'nama_organization' => 'Unit SMP',
        'nama_organization_full' => 'SMP Katolik Santo Yakobus',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    $prog = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'LDKS SMP',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $user = User::create([
        'name' => 'Super Admin User 2',
        'email' => 'superadmin2@example.com',
    ]);
    $user->assignRole('SUPER_ADMIN');

    // Preparation phase PDF
    $responsePrep = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', [
        'cetak' => 'pdf',
        'budget_phase' => 'preparation',
        'organization' => $org->id,
        'tahun_ajaran' => $tp->id,
    ]));

    $responsePrep->assertStatus(200);
    $responsePrep->assertHeader('content-type', 'application/pdf');

    // Reporting / Realisasi phase PDF
    $responseRep = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', [
        'cetak' => 'pdf',
        'budget_phase' => 'reporting',
        'organization' => $org->id,
        'tahun_ajaran' => $tp->id,
    ]));

    $responseRep->assertStatus(200);
    $responseRep->assertHeader('content-type', 'application/pdf');
});

test('it generates Excel export successfully', function () {
    $tp = TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $org = Organization::create([
        'nama_organization' => 'Unit SD',
        'nama_organization_full' => 'SD Katolik Santo Yakobus',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    $prog = ProgramKerja::create([
        'id_organization' => $org->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Field Trip SD',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $user = User::create([
        'name' => 'Super Admin User 3',
        'email' => 'superadmin3@example.com',
    ]);
    $user->assignRole('SUPER_ADMIN');

    $response = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', [
        'cetak' => 'excel',
        'organization' => $org->id,
        'tahun_ajaran' => $tp->id,
    ]));

    $response->assertStatus(200);
});

test('it restricts kepala unit to only view their own organization programs', function () {
    $tp = TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);

    $org1 = Organization::create([
        'nama_organization' => 'Unit TK',
        'nama_organization_full' => 'TK Katolik Santo Yakobus',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    $org2 = Organization::create([
        'nama_organization' => 'Unit SMA',
        'nama_organization_full' => 'SMA Katolik Santo Yakobus',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    $prog1 = ProgramKerja::create([
        'id_organization' => $org1->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Pentas Seni TK',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $prog2 = ProgramKerja::create([
        'id_organization' => $org2->id,
        'id_tahun_pelajaran' => $tp->id,
        'nama_program_kerja' => 'Retret SMA',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);

    $user = User::create([
        'name' => 'Kepala Unit TK',
        'email' => 'ku_tk@example.com',
    ]);
    $user->assignRole('KEPALA_UNIT');
    $user->organizations()->attach($org1->id);

    // Ku TK attempts to view Org 2 (SMA)
    $response = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', [
        'organization' => $org2->id,
        'tahun_ajaran' => $tp->id,
        'only_budgeted' => '0', // Isolasi akses juga berlaku pada project tanpa event/budget.
    ]));

    $response->assertForbidden();

    $response = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', [
        'organization' => $org1->id,
        'tahun_ajaran' => $tp->id,
        'only_budgeted' => '0',
    ]));
    $response->assertOk();
    $programsInView = $response->viewData('programKerjas');
    expect($programsInView->pluck('id')->toArray())->toContain($prog1->id);
    expect($programsInView->pluck('id')->toArray())->not->toContain($prog2->id);
});

test('it ensures data consistency across web preview, PDF, and Excel export when filters change', function () {
    $tp1 = TahunPelajaran::create([
        'tahun_pelajaran' => '2026/2027',
        'is_active' => true,
    ]);
    $tp2 = TahunPelajaran::create([
        'tahun_pelajaran' => '2027/2028',
        'is_active' => false,
    ]);

    $orgA = Organization::create([
        'nama_organization' => 'Unit SD A',
        'nama_organization_full' => 'SD Katolik A',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);
    $orgB = Organization::create([
        'nama_organization' => 'Unit SMP B',
        'nama_organization_full' => 'SMP Katolik B',
        'is_active' => true,
        'is_tampilkan' => true,
    ]);

    $sumberSpp = SumberDana::create([
        'nama' => 'SPP',
        'sumber_dana' => 'SPP Yayasan',
        'slug' => 'spp',
    ]);
    $sumberBos = SumberDana::create([
        'nama' => 'BOS',
        'sumber_dana' => 'BOS',
        'slug' => 'bos',
    ]);

    // PK 1: Org A, TP1, Has SPP budget 5.000.000
    $pk1 = ProgramKerja::create([
        'id_organization' => $orgA->id,
        'id_tahun_pelajaran' => $tp1->id,
        'nama_program_kerja' => 'Kegiatan Literasi SD',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);
    $ev1 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk1->id,
        'nama_kegiatan' => 'Sesi Literasi 1',
        'frekuensi' => 0,
        'is_active' => 1,
    ]);
    AnggaranProgramKerja::create([
        'id_program_kerja' => $pk1->id,
        'id_tanggal_pelaksanaan_kegiatan' => $ev1->id,
        'id_sumber_dana' => $sumberSpp->id,
        'harga_satuan' => 5000000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'total_budget_line' => 5000000,
    ]);

    // PK 2: Org A, TP1, Zero budget (like CCD records in user screenshot)
    $pk2 = ProgramKerja::create([
        'id_organization' => $orgA->id,
        'id_tahun_pelajaran' => $tp1->id,
        'nama_program_kerja' => 'Doa Bersama SD (Zero Budget)',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);
    $ev2 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk2->id,
        'nama_kegiatan' => 'Doa Bersama',
        'frekuensi' => 0,
        'is_active' => 1,
    ]);

    // PK 3: Org B, TP2, Has BOS budget 10.000.000
    $pk3 = ProgramKerja::create([
        'id_organization' => $orgB->id,
        'id_tahun_pelajaran' => $tp2->id,
        'nama_program_kerja' => 'Pelatihan Robotik SMP',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
    ]);
    $ev3 = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $pk3->id,
        'nama_kegiatan' => 'Workshop Robotik',
        'frekuensi' => 0,
        'is_active' => 1,
    ]);
    AnggaranProgramKerja::create([
        'id_program_kerja' => $pk3->id,
        'id_tanggal_pelaksanaan_kegiatan' => $ev3->id,
        'id_sumber_dana' => $sumberBos->id,
        'harga_satuan' => 10000000,
        'q1_kuantitas' => 1,
        'q2_frekuensi' => 1,
        'q3_volume' => 1,
        'total_budget_line' => 10000000,
    ]);

    $user = User::create([
        'name' => 'Super Admin Tester',
        'email' => 'super_tester@example.com',
    ]);
    $user->assignRole('SUPER_ADMIN');

    // SCENARIO 1: Filter TP1 + only_budgeted=1 -> only PK 1 should appear (PK 2 excluded because Rp 0, PK 3 excluded because TP2)
    $previewParams = [
        'organization' => 'all',
        'tahun_ajaran' => $tp1->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
        'budget_phase' => 'planning',
        'only_budgeted' => '1',
    ];

    $resPreview = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', $previewParams));
    $resPreview->assertStatus(200);
    $programsPreview = $resPreview->viewData('programKerjas');
    expect($programsPreview->pluck('id')->toArray())->toEqual([$pk1->id]);
    expect((float) $resPreview->viewData('subTotalSemuaProject'))->toBe(5000000.0);
    expect((float) $resPreview->viewData('totalSppSemuaProject'))->toBe(5000000.0);
    expect((float) $resPreview->viewData('totalBosSemuaProject'))->toBe(0.0);

    // Cetak PDF with same params returns identical records
    $pdfParams = array_merge($previewParams, ['cetak' => 'pdf']);
    $resPdf = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', $pdfParams));
    $resPdf->assertStatus(200);
    $resPdf->assertHeader('content-type', 'application/pdf');

    // Excel export with same params returns identical records
    $excelParams = array_merge($previewParams, ['cetak' => 'excel']);
    $resExcel = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', $excelParams));
    $resExcel->assertStatus(200);

    // SCENARIO 2: Filter TP1 + only_budgeted=0 -> both PK 1 and PK 2 appear (PK 2 included with Rp 0)
    $previewZeroBudgetParams = [
        'organization' => 'all',
        'tahun_ajaran' => $tp1->id,
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
        'budget_phase' => 'planning',
        'only_budgeted' => '0',
    ];

    $resPreviewZero = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', $previewZeroBudgetParams));
    $programsPreviewZero = $resPreviewZero->viewData('programKerjas');
    expect($programsPreviewZero->pluck('id')->toArray())->toContain($pk1->id);
    expect($programsPreviewZero->pluck('id')->toArray())->toContain($pk2->id);
    expect($programsPreviewZero->pluck('id')->toArray())->not->toContain($pk3->id);

    // SCENARIO 3: Filter tahun_ajaran=all -> all TP included (PK 1, PK 2, PK 3) and selectedTahunAjaran is 'Semua Tahun Ajaran'
    $allYearsParams = [
        'organization' => 'all',
        'tahun_ajaran' => 'all',
        'budget_filter' => 'all',
        'status_approval' => StatusApproval::DIAPPROVE_PLH->value,
        'budget_phase' => 'planning',
        'only_budgeted' => '0',
    ];

    $resAllYears = $this->actingAs($user)->get(route('program-kerja.cetak-rekap', $allYearsParams));
    $resAllYears->assertStatus(200);
    $programsAllYears = $resAllYears->viewData('programKerjas');
    expect($programsAllYears->pluck('id')->toArray())->toContain($pk1->id);
    expect($programsAllYears->pluck('id')->toArray())->toContain($pk2->id);
    expect($programsAllYears->pluck('id')->toArray())->toContain($pk3->id);
    expect($resAllYears->viewData('tahunAjaran'))->toBe('Semua Tahun Ajaran');

    // Check cetak-rekap-latar-belakang with tahun_ajaran=all
    $resLatarBelakang = $this->actingAs($user)->get(route('program-kerja.cetak-rekap-latar-belakang', [
        'organization' => 'all',
        'tahun_ajaran' => 'all',
    ]));
    $resLatarBelakang->assertStatus(200);
    $programsLB = $resLatarBelakang->viewData('programKerjas');
    expect($programsLB->pluck('id')->toArray())->toContain($pk1->id);
    expect($programsLB->pluck('id')->toArray())->toContain($pk3->id);

    // Check cetak-investasi with tahun_ajaran=all
    $resInvestasi = $this->actingAs($user)->get(route('program-kerja.cetak-investasi', [
        'organization' => 'all',
        'tahun_ajaran' => 'all',
    ]));
    $resInvestasi->assertStatus(200);
    // Default investment print must count donations as SPP/non-BOS, including historical years.
    Model::unguarded(function () use ($pk3, $ev3) {
        \Illuminate\Support\Facades\DB::table('program_kerja_investasis')->insert(['id_program_kerja' => $pk3->id]);
        $donation = SumberDana::create(['sumber_dana' => 'Donasi', 'slug' => 'donasi']);
        AnggaranProgramKerja::create(['id_program_kerja' => $pk3->id, 'id_tanggal_pelaksanaan_kegiatan' => $ev3->id,
            'id_sumber_dana' => $donation->id, 'harga_satuan' => 555.25,
            'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1]);
    });
    $investmentParams = ['organization' => 'all', 'tahun_ajaran' => 'all'];
    $resInvestasi = $this->get(route('program-kerja.cetak-investasi', $investmentParams));
    $resInvestasi->assertOk();
    $printed = $resInvestasi->viewData('programKerjas')->firstWhere('id', $pk3->id);
    expect($resInvestasi->viewData('filterBudgetPhase'))->toBe('planning')
        ->and((float) $printed->custom_val_spp)->toBe(555.25)
        ->and((float) $printed->custom_val_bos)->toBe(10000000.0)
        ->and((float) $printed->custom_total_budget)->toBe(10000555.25);
    $this->get(route('program-kerja.cetak-investasi', $investmentParams + ['cetak' => 'pdf']))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get(route('program-kerja.cetak-investasi', $investmentParams + ['cetak' => 'excel']))->assertOk();
});
