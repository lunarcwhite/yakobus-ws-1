<?php

use App\Enums\StatusApprovalAnggaranTambahan;
use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use App\Filament\Resources\PengajuanPencairanAnggarans\Pages\ViewPengajuanPencairanAnggaran;
use App\Filament\Resources\PengajuanPencairanAnggarans\Tables\PengajuanPencairanAnggaransTable;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanAnggaranTambahanRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanPencairanAnggaranRelationManager;
use App\Models\AnggaranProgramKerja;
use App\Models\ApprovalLpj;
use App\Models\CatatanPengajuanPencairanAnggaran;
use App\Models\Employee;
use App\Models\GroupCek;
use App\Models\IfJenisPengajuanPencairanAnggaranIsTransfer;
use App\Models\ItemAnggaran;
use App\Models\Organization;
use App\Models\PengajuanAnggaranTambahan;
use App\Models\PengajuanAnggaranTransfer;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\ProgramKerja;
use App\Models\RealisasiAnggaran;
use App\Models\RincianItemPencairanAnggaran;
use App\Models\RincianPengajuanAnggaranTambahan;
use App\Models\TahunPelajaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Services\Budget\PencairanLpjLockService;
use App\Services\Notification\NotificationHubService;
use App\Utils\Budget\AnggaranTambahanHelper;
use App\Utils\Budget\LpjBudgetHelper;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema as DbSchema;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->previousUnguarded = Model::isUnguarded();
    Cache::flush();

    foreach ([
        'pengajuan_anggaran_tambahan_transfers',
        'rincian_pengajuan_anggaran_tambahans',
        'pengajuan_anggaran_tambahans',
        'realisasi_anggarans',
        'pengajuan_anggaran_transfer',
        'transfer_pencairan_anggaran',
        'rincian_item_pencairan_anggarans',
        'catatan_pengajuan_pencairan_anggarans',
        'pengajuan_pencairan_anggarans',
        'group_ceks',
        'anggaran_program_kerja',
        'approval_lpj',
        'tanggal_frekuensi_pelaksanaan_projects',
        'tanggal_pelaksanaan_kegiatan',
        'outcome',
        'program_kerja',
        'sumber_danas',
        'item_anggaran',
        'tahun_pelajaran',
        'employee_organization',
        'user_organization',
        'sasaran_peserta_program_kerja',
        'kelas',
        'siswas',
        'organization',
        'bidang',
        'employee',
        'users',
        'model_has_roles',
        'roles',
        'notifications',
        'activity_log',
    ] as $table) {
        DbSchema::dropIfExists($table);
    }

    if (! DbSchema::hasTable('activity_log')) {
        DbSchema::create('activity_log', function (Blueprint $table) {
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

    if (! DbSchema::hasTable('notifications')) {
        DbSchema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('roles')) {
        DbSchema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('model_has_roles')) {
        DbSchema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
    }

    if (! DbSchema::hasTable('users')) {
        DbSchema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('employee')) {
        DbSchema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('email')->nullable();
            $table->string('mobile_phone')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('bidang')) {
        DbSchema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('organization')) {
        DbSchema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organization')->nullable();
            $table->string('nama_organization_full')->nullable();
            $table->decimal('anggaran_organization', 18, 2)->default(0);
            $table->decimal('anggaran_awal', 18, 2)->nullable();
            $table->integer('jumlah_siswa')->nullable();
            $table->decimal('anggaran_per_siswa', 18, 2)->nullable();
            $table->decimal('anggaran_event_peserta_didik', 18, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('siswas')) {
        DbSchema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('kelas')) {
        DbSchema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('sasaran_peserta_program_kerja')) {
        DbSchema::create('sasaran_peserta_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event')->nullable();
            $table->unsignedBigInteger('id_sasaran_peserta')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('user_organization')) {
        DbSchema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('employee_organization')) {
        DbSchema::create('employee_organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_employee');
            $table->unsignedBigInteger('id_organization');
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('tahun_pelajaran')) {
        DbSchema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('item_anggaran')) {
        DbSchema::create('item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_item_anggaran')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('sumber_danas')) {
        DbSchema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('program_kerja')) {
        DbSchema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->integer('status_approval')->default(0);
            $table->integer('status_input_project')->default(1);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('outcome')) {
        DbSchema::create('outcome', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        DbSchema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->tinyInteger('frekuensi')->default(0);
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->integer('is_active')->default(1);
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        DbSchema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('nama_sub_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->dateTime('lpj_submitted_at')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('approval_lpj')) {
        DbSchema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->integer('status_lpj')->default(0);
            $table->integer('status_approved')->default(0);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('anggaran_program_kerja')) {
        DbSchema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->string('input_phase')->default('Planning');
            $table->decimal('q1_kuantitas', 15, 2)->default(1);
            $table->decimal('q2_frekuensi', 15, 2)->default(1);
            $table->decimal('q3_volume', 15, 2)->default(1);
            $table->decimal('harga_satuan', 18, 5)->default(0);
            $table->decimal('total_budget_line', 18, 5)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('group_ceks')) {
        DbSchema::create('group_ceks', function (Blueprint $table) {
            $table->id();
            $table->string('no_cek')->nullable();
            $table->date('tanggal')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('pengajuan_pencairan_anggarans')) {
        DbSchema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_group_cek')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('jenis_pencairan_anggaran')->default('Cash');
            $table->decimal('total_pencairan', 18, 5)->default(0);
            $table->integer('status_approval')->default(0);
            $table->date('tanggal_dibutuhkan')->nullable();
            $table->text('keterangan_kebutuhan_anggaran')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('catatan_pengajuan_pencairan_anggarans')) {
        DbSchema::create('catatan_pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran');
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->integer('status')->default(1);
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('rincian_item_pencairan_anggarans')) {
        DbSchema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->decimal('jumlah_pengajuan', 18, 5)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('transfer_pencairan_anggaran')) {
        DbSchema::create('transfer_pencairan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->string('nama_bank')->nullable();
            $table->string('atas_nama')->nullable();
            $table->string('no_rekening')->nullable();
            $table->string('invoice_pembayaran')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('pengajuan_anggaran_transfer')) {
        DbSchema::create('pengajuan_anggaran_transfer', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_transfer_pencairan_anggaran')->nullable();
            $table->string('bank_sumber')->nullable();
            $table->date('tanggal_pembayaran')->nullable();
            $table->string('bukti_transfer')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('realisasi_anggarans')) {
        DbSchema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->unsignedBigInteger('id_nota_realisasi_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->decimal('q1_kuantitas', 15, 2)->default(1);
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->decimal('q2_frekuensi', 15, 2)->default(1);
            $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
            $table->decimal('q3_volume', 15, 2)->default(1);
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
            $table->decimal('jumlah_q1_q2_q3', 15, 2)->default(1);
            $table->decimal('harga_satuan', 18, 5)->default(0);
            $table->decimal('total', 18, 5)->default(0);
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('pengajuan_anggaran_tambahans')) {
        DbSchema::create('pengajuan_anggaran_tambahans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->text('keterangan_kebutuhan')->nullable();
            $table->date('tanggal_dibutuhkan');
            $table->string('jenis_pencairan_anggaran')->default('Cash');
            $table->decimal('total_nominal', 18, 5)->default(0);
            $table->integer('status_approval')->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_kepala_unit_at')->nullable();
            $table->timestamp('approved_ed_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('alasan_reject')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('rincian_pengajuan_anggaran_tambahans')) {
        DbSchema::create('rincian_pengajuan_anggaran_tambahans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_anggaran_tambahan');
            $table->unsignedBigInteger('id_item_anggaran');
            $table->text('keterangan')->nullable();
            $table->decimal('jumlah_pengajuan', 18, 5)->default(0);
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('pengajuan_anggaran_tambahan_transfers')) {
        DbSchema::create('pengajuan_anggaran_tambahan_transfers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_anggaran_tambahan');
            $table->string('nama_bank');
            $table->string('atas_nama');
            $table->string('no_rekening');
            $table->string('invoice_pembayaran')->nullable();
            $table->timestamps();
        });
    }

    foreach (['PIC', 'PIC_EVENT', 'KEPALA_UNIT', 'PLH', 'KEUANGAN', 'SUPER_ADMIN'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }
});

afterEach(function () {
    Carbon::setTestNow();
    Model::unguard($this->previousUnguarded);

    foreach ([
        'pengajuan_anggaran_tambahan_transfers',
        'rincian_pengajuan_anggaran_tambahans',
        'pengajuan_anggaran_tambahans',
        'realisasi_anggarans',
        'pengajuan_anggaran_transfer',
        'transfer_pencairan_anggaran',
        'rincian_item_pencairan_anggarans',
        'catatan_pengajuan_pencairan_anggarans',
        'pengajuan_pencairan_anggarans',
        'group_ceks',
        'anggaran_program_kerja',
        'approval_lpj',
        'tanggal_frekuensi_pelaksanaan_projects',
        'tanggal_pelaksanaan_kegiatan',
        'outcome',
        'program_kerja',
        'sumber_danas',
        'item_anggaran',
        'tahun_pelajaran',
        'employee_organization',
        'user_organization',
        'sasaran_peserta_program_kerja',
        'kelas',
        'siswas',
        'organization',
        'bidang',
        'employee',
        'users',
        'model_has_roles',
        'roles',
        'notifications',
        'activity_log',
    ] as $table) {
        DbSchema::dropIfExists($table);
    }
});

function seedLpjLockFixture(int $frekuensiType = 1 /* StatusFrekuensi::Bulanan */): array
{
    return Model::unguarded(function () use ($frekuensiType) {
        $tp = TahunPelajaran::firstOrCreate(['tahun_pelajaran' => '2026/2027'], ['is_active' => true]);
        $tp->update(['is_active' => true]);

        $org = Organization::create([
            'nama_organization' => 'Unit SMA Yakobus',
            'anggaran_organization' => 50000000,
        ]);

        $picUser = User::create([
            'name' => 'PIC Kegiatan',
            'email' => 'pic-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ]);
        $picUser->assignRole('PIC_EVENT');
        $picEmployee = Employee::create([
            'nama' => 'PIC Kegiatan',
            'user_id' => $picUser->id,
        ]);

        $financeUser = User::create([
            'name' => 'Staf Keuangan',
            'email' => 'fin-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ]);
        $financeUser->assignRole('KEUANGAN');

        $proker = ProgramKerja::create([
            'id_organization' => $org->id,
            'id_tahun_pelajaran' => $tp->id,
            'nama_program_kerja' => 'Proker Pembinaan',
        ]);

        $event = TanggalPelaksanaanKegiatan::create([
            'id_program_kerja' => $proker->id,
            'nama_kegiatan' => 'Pembinaan Rutin',
            'id_employee' => $picEmployee->id,
            'frekuensi' => $frekuensiType,
            'is_active' => 1,
        ]);

        $freq1 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'id_employee' => $picEmployee->id,
            'nama_sub_kegiatan' => 'Periode 1',
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2026-08-31',
            'lpj_submitted_at' => null,
        ]);

        $freq2 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'id_employee' => $picEmployee->id,
            'nama_sub_kegiatan' => 'Periode 2',
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2026-09-30',
            'lpj_submitted_at' => null,
        ]);

        $item = ItemAnggaran::create(['nama_item_anggaran' => 'Konsumsi Kegiatan']);

        $apk = AnggaranProgramKerja::create([
            'id_program_kerja' => $proker->id,
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'id_item_anggaran' => $item->id,
            'input_phase' => 'Planning',
            'q1_kuantitas' => 1,
            'q2_frekuensi' => 1,
            'q3_volume' => 1,
            'harga_satuan' => 5000000,
            'total_budget_line' => 5000000,
        ]);

        return [$org, $proker, $event, $freq1, $freq2, $item, $apk, $picUser, $financeUser];
    });
}

test('PengajuanAnggaranTambahanRelationManager disables and rejects frequency when LPJ is submitted', function () {
    [$org, $proker, $event, $freq1, $freq2] = seedLpjLockFixture(StatusFrekuensi::Bulanan->value);

    $freq1->update(['lpj_submitted_at' => now()]);

    $rm = new class extends PengajuanAnggaranTambahanRelationManager {
        public function isReadOnly(): bool
        {
            return false;
        }
    };
    $rm->ownerRecord = $event;

    $form = $rm->form(Schema::make($rm));

    /** @var Select $selectField */
    $selectField = collect($form->getComponents())
        ->flatMap(fn ($c) => method_exists($c, 'getChildComponents') ? $c->getChildComponents() : [$c])
        ->first(fn ($c) => method_exists($c, 'getName') && $c->getName() === 'id_tgl_frekuensi');

    expect($selectField)->not->toBeNull()
        ->and($selectField->isOptionDisabled((string) $freq1->id, 'Periode 1'))->toBeTrue()
        ->and($selectField->isOptionDisabled((string) $freq2->id, 'Periode 2'))->toBeFalse();

    $customRule = collect($selectField->getValidationRules())->first(fn ($r) => is_callable($r));
    expect($customRule)->not->toBeNull();

    $failedMessage = null;
    $customRule('id_tgl_frekuensi', $freq1->id, function ($msg) use (&$failedMessage) {
        $failedMessage = $msg;
    });
    expect($failedMessage)->toContain('LPJ telah disubmit');

    $openFailed = false;
    $customRule('id_tgl_frekuensi', $freq2->id, function () use (&$openFailed) {
        $openFailed = true;
    });
    expect($openFailed)->toBeFalse();
});

test('regular pencairan submit action is disabled and refuses transition when LPJ is already submitted', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');
    [$org, $proker, $event, $freq1, $freq2, $item, $apk, $picUser] = seedLpjLockFixture(StatusFrekuensi::Bulanan->value);

    $pencairan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq1->id,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 500000,
        'tanggal_dibutuhkan' => '2026-09-10',
        'status_approval' => StatusApprovalPencairanAnggaran::PENDING,
    ]);

    $freq1->update(['lpj_submitted_at' => now()]);

    $rm = new class extends PengajuanPencairanAnggaranRelationManager {
        public function isReadOnly(): bool
        {
            return false;
        }
    };
    $rm->ownerRecord = $event;

    $table = $rm->table(new Table($rm));
    $submitAction = collect($table->getRecordActions())
        ->first(fn ($a) => $a instanceof Action && $a->getName() === 'submit');

    expect($submitAction)->not->toBeNull();
    $submitAction->record($pencairan);

    expect($submitAction->isDisabled())->toBeTrue()
        ->and($submitAction->getTooltip())->toContain('LPJ untuk periode pelaksanaan ini telah disubmit');

    $dummyLivewire = new class {
        public array $dispatched = [];
        public function dispatch(string $event): void
        {
            $this->dispatched[] = $event;
        }
    };

    $this->actingAs($picUser);
    $actionClosure = $submitAction->getActionFunction();
    $actionClosure($pencairan, $dummyLivewire);

    $pencairan->refresh();
    expect($pencairan->status_approval)->toBe(StatusApprovalPencairanAnggaran::PENDING)
        ->and($pencairan->submitted_at)->toBeNull();
});

test('AnggaranTambahanHelper blocks submit and rejects KU/ED approval with Pusat Notifikasi when LPJ is submitted', function () {
    Carbon::setTestNow('2026-09-02 09:00:00');
    [$org, $proker, $event, $freq1, $freq2, $item, $apk, $picUser] = seedLpjLockFixture(StatusFrekuensi::Bulanan->value);

    $draftAt = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq1->id,
        'tanggal_dibutuhkan' => '2026-09-10',
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'keterangan_kebutuhan' => 'Tambahan pasca LPJ',
        'status_approval' => StatusApprovalAnggaranTambahan::PENDING,
        'created_by' => $picUser->id,
    ]);
    RincianPengajuanAnggaranTambahan::create([
        'id_pengajuan_anggaran_tambahan' => $draftAt->id,
        'id_item_anggaran' => $item->id,
        'jumlah_pengajuan' => 250000,
    ]);

    $pendingKuAt = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq1->id,
        'tanggal_dibutuhkan' => '2026-09-10',
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'keterangan_kebutuhan' => 'Menunggu KU',
        'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT,
        'submitted_at' => now()->subDay(),
        'created_by' => $picUser->id,
    ]);
    RincianPengajuanAnggaranTambahan::create([
        'id_pengajuan_anggaran_tambahan' => $pendingKuAt->id,
        'id_item_anggaran' => $item->id,
        'jumlah_pengajuan' => 300000,
    ]);

    $pendingEdAt = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq1->id,
        'tanggal_dibutuhkan' => '2026-09-10',
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'keterangan_kebutuhan' => 'Menunggu ED',
        'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_EXECUTIVE_DIRECTOR,
        'submitted_at' => now()->subDays(2),
        'approved_kepala_unit_at' => now()->subDay(),
        'created_by' => $picUser->id,
    ]);
    RincianPengajuanAnggaranTambahan::create([
        'id_pengajuan_anggaran_tambahan' => $pendingEdAt->id,
        'id_item_anggaran' => $item->id,
        'jumlah_pengajuan' => 400000,
    ]);

    // LPJ submitted on freq1
    $freq1->update(['lpj_submitted_at' => now()]);

    // 1. Submit blocked
    expect(fn () => AnggaranTambahanHelper::submitToKepalaUnit($draftAt))
        ->toThrow(\InvalidArgumentException::class, 'LPJ untuk periode pelaksanaan ini telah disubmit');
    expect($draftAt->fresh()->status_approval)->toBe(StatusApprovalAnggaranTambahan::PENDING);

    // 2. KU approval rejected
    expect(fn () => AnggaranTambahanHelper::approveKepalaUnit($pendingKuAt))
        ->toThrow(\DomainException::class, 'LPJ untuk periode pelaksanaan ini telah disubmit');
    $pendingKuAt->refresh();
    expect($pendingKuAt->status_approval)->toBe(StatusApprovalAnggaranTambahan::DIREJECT_KEPALA_UNIT)
        ->and($pendingKuAt->alasan_reject)->toContain('LPJ');

    // 3. ED approval rejected without creating APK or PengajuanPencairanAnggaran
    expect(fn () => AnggaranTambahanHelper::approveED($pendingEdAt))
        ->toThrow(\DomainException::class, 'LPJ untuk periode pelaksanaan ini telah disubmit');
    $pendingEdAt->refresh();
    expect($pendingEdAt->status_approval)->toBe(StatusApprovalAnggaranTambahan::DIREJECT_EXECUTIVE_DIRECTOR)
        ->and($pendingEdAt->id_pengajuan_pencairan_anggaran)->toBeNull()
        ->and(AnggaranProgramKerja::where('input_phase', 'Preparation')->count())->toBe(0);

    // 4. Pusat Notifikasi surfaces both revision item and database notification for PIC
    $hub = new NotificationHubService();
    $revisionItems = $hub->getItems($picUser, 'revision');
    $reminderItems = $hub->getItems($picUser, 'reminder');

    expect($revisionItems->where('type_label', 'Anggaran Tambahan Ditolak')->count())->toBe(2)
        ->and($reminderItems->filter(fn ($i) => str_starts_with($i['id'], 'db-notif-'))->count())->toBeGreaterThanOrEqual(2);
});

test('Finance approve and bulkApprove reject transfer/cash pencairan and push Pusat Notifikasi when LPJ is submitted', function () {
    [$org, $proker, $event, $freq1, $freq2, $item, $apk, $picUser, $financeUser] = seedLpjLockFixture(StatusFrekuensi::Bulanan->value);

    $transferPencairan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq1->id,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 1000000,
        'tanggal_dibutuhkan' => '2026-09-10',
        'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
        'submitted_at' => now()->subDay(),
    ]);
    RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $transferPencairan->id,
        'id_anggaran' => $apk->id,
        'jumlah_pengajuan' => 1000000,
    ]);
    $transferChild = IfJenisPengajuanPencairanAnggaranIsTransfer::create([
        'id_pencairan_anggaran' => $transferPencairan->id,
        'nama_bank' => 'BCA',
        'atas_nama' => 'VENDOR A',
        'no_rekening' => '1234567890',
    ]);

    $cashLocked = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq1->id,
        'jenis_pencairan_anggaran' => 'Cash',
        'total_pencairan' => 500000,
        'tanggal_dibutuhkan' => '2026-09-10',
        'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
        'submitted_at' => now()->subDay(),
    ]);

    $cashOpen = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq2->id,
        'jenis_pencairan_anggaran' => 'Cash',
        'total_pencairan' => 750000,
        'tanggal_dibutuhkan' => '2026-09-20',
        'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
        'submitted_at' => now()->subDay(),
    ]);

    // LPJ submitted only for freq1
    $freq1->update(['lpj_submitted_at' => now()]);

    $this->actingAs($financeUser);

    // 1. Table single approve action on transferPencairan
    $dummyLivewire = new class extends \App\Filament\Resources\PengajuanPencairanAnggarans\Pages\ListPengajuanPencairanAnggarans {
        public ?string $activeTab = 'Transfer';
    };
    $configuredTable = PengajuanPencairanAnggaransTable::configure(new Table($dummyLivewire));
    $approveAction = collect($configuredTable->getRecordActions())
        ->first(fn ($a) => $a instanceof Action && $a->getName() === 'approve');
    expect($approveAction)->not->toBeNull();

    $approveClosure = $approveAction->getActionFunction();
    $approveClosure($transferPencairan, [
        'bank_sumber' => 'BCA',
        'tanggal_pembayaran' => now()->toDateString(),
    ], $dummyLivewire);

    $transferPencairan->refresh();
    expect($transferPencairan->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)
        ->and($transferPencairan->approved_at)->toBeNull()
        ->and(PengajuanAnggaranTransfer::count())->toBe(0)
        ->and(RealisasiAnggaran::count())->toBe(0)
        ->and(CatatanPengajuanPencairanAnggaran::where('id_pencairan_anggaran', $transferPencairan->id)->count())->toBe(1);

    // 2. Table bulkApprove rejects locked cashLocked and approves open cashOpen
    $bulkApproveAction = collect($configuredTable->getToolbarActions())
        ->flatMap(fn ($g) => method_exists($g, 'getActions') ? $g->getActions() : [$g])
        ->first(fn ($a) => $a instanceof BulkAction && $a->getName() === 'bulkApprove');
    expect($bulkApproveAction)->not->toBeNull();

    $bulkClosure = $bulkApproveAction->getActionFunction();
    $bulkClosure(new EloquentCollection([$cashLocked, $cashOpen]), [
        'group_cek_option' => 'new',
        'no_cek' => 'CEK-001',
        'tanggal' => now()->toDateString(),
    ]);

    expect($cashLocked->fresh()->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)
        ->and($cashLocked->fresh()->id_group_cek)->toBeNull()
        ->and($cashOpen->fresh()->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE)
        ->and(GroupCek::where('no_cek', 'CEK-001')->exists())->toBeTrue();

    // 3. ViewPengajuanPencairanAnggaran approve action also rejects locked pencairan
    $transferPencairan->update(['status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE, 'rejected_at' => null]);
    $viewPage = new ViewPengajuanPencairanAnggaran();
    $getHeaderActions = new \ReflectionMethod($viewPage, 'getHeaderActions');
    $getHeaderActions->setAccessible(true);
    $viewApproveAction = collect($getHeaderActions->invoke($viewPage))
        ->flatMap(fn ($g) => method_exists($g, 'getActions') ? $g->getActions() : [$g])
        ->first(fn ($a) => $a instanceof Action && $a->getName() === 'approve');
    expect($viewApproveAction)->not->toBeNull();
    ($viewApproveAction->getActionFunction())($transferPencairan, [
        'bank_sumber' => 'BCA',
        'tanggal_pembayaran' => now()->toDateString(),
    ]);
    expect($transferPencairan->fresh()->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)
        ->and(RealisasiAnggaran::count())->toBe(0);

    // 4. Pusat Notifikasi surfaces rejection reason & db notification for PIC
    $hub = new NotificationHubService();
    $revisionItems = $hub->getItems($picUser, 'revision');
    $pencairanNotif = $revisionItems->firstWhere('id', "pencairan-ditolak-{$transferPencairan->id}");
    expect($pencairanNotif)->not->toBeNull()
        ->and($pencairanNotif['rejection_reason'])->toContain('LPJ');

    $dbNotifs = $hub->getItems($picUser, 'reminder')->filter(fn ($i) => str_starts_with($i['id'], 'db-notif-'));
    expect($dbNotifs->count())->toBeGreaterThanOrEqual(2);
});

test('submitting LPJ auto-rejects pending pencairan and anggaran tambahan only for that frequency on multi-tanggal events', function () {
    [$org, $proker, $event, $freq1, $freq2, $item, $apk, $picUser] = seedLpjLockFixture(StatusFrekuensi::Bulanan->value);

    $pendingPencairanFreq1 = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq1->id,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 600000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
        'submitted_at' => now()->subDay(),
    ]);

    $pendingPencairanFreq2 = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq2->id,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 600000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE,
        'submitted_at' => now()->subDay(),
    ]);

    $pendingAtFreq1 = PengajuanAnggaranTambahan::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq1->id,
        'tanggal_dibutuhkan' => '2026-09-10',
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'status_approval' => StatusApprovalAnggaranTambahan::DIAJUKAN_KE_KEPALA_UNIT,
        'submitted_at' => now()->subDay(),
        'created_by' => $picUser->id,
    ]);

    // Simulate LPJ submission for freq1
    $freq1->update(['lpj_submitted_at' => now()]);
    ApprovalLpj::create([
        'id_tgl_frekuensi' => $freq1->id,
        'status_lpj' => 1,
        'status_approved' => StatusApprovalProposal::DIAJUKAN,
    ]);

    $rejectedCount = PencairanLpjLockService::rejectPendingRequestsForSubmittedLpj($freq1, $picUser->id);

    expect($rejectedCount)->toBe(2)
        ->and($pendingPencairanFreq1->fresh()->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIREJECT_FINANCE)
        ->and($pendingPencairanFreq2->fresh()->status_approval)->toBe(StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE)
        ->and($pendingAtFreq1->fresh()->status_approval)->toBe(StatusApprovalAnggaranTambahan::DIREJECT_KEPALA_UNIT)
        ->and(DB::table('notifications')->where('notifiable_id', $picUser->id)->count())->toBe(2);
});

test('syncTransferToRealisasi does not mutate RealisasiAnggaran if target LPJ is already submitted, and unlocks if LPJ is rejected', function () {
    [$org, $proker, $event, $freq1, $freq2, $item, $apk] = seedLpjLockFixture(StatusFrekuensi::Bulanan->value);

    $freq1->update(['lpj_submitted_at' => now()]);
    ApprovalLpj::create([
        'id_tgl_frekuensi' => $freq1->id,
        'status_lpj' => 1,
        'status_approved' => StatusApprovalProposal::DIAJUKAN,
    ]);

    $pencairan = PengajuanPencairanAnggaran::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'id_tgl_frekuensi' => $freq1->id,
        'jenis_pencairan_anggaran' => 'Transfer Langsung',
        'total_pencairan' => 1000000,
        'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE,
    ]);
    RincianItemPencairanAnggaran::create([
        'id_pencairan_anggaran' => $pencairan->id,
        'id_anggaran' => $apk->id,
        'jumlah_pengajuan' => 1000000,
    ]);

    LpjBudgetHelper::syncTransferToRealisasi($pencairan);
    expect(RealisasiAnggaran::where('id_pencairan_anggaran', $pencairan->id)->count())->toBe(0);

    // If LPJ is rejected, frequency becomes unlocked again
    ApprovalLpj::where('id_tgl_frekuensi', $freq1->id)
        ->update(['status_approved' => StatusApprovalProposal::DIREJECT_FINANCE->value]);
    expect(PencairanLpjLockService::isFrequencyIdLocked($freq1->id))->toBeFalse();
});
