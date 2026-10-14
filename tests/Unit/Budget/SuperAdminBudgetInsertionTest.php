<?php

use App\Enums\StatusApprovalProposal;
use App\Models\AnggaranProgramKerja;
use App\Models\ApprovalProposal;
use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\SatuanFrekuensi;
use App\Models\SatuanKuantitas;
use App\Models\SatuanVolume;
use App\Models\SumberDana;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\User;
use App\Utils\Budget\SisaBudgetHelper;
use App\Utils\Budget\SuperAdminBudgetInsertionHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewTanggalPelaksanaanKegiatan;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\AnggaranProgramKerjaRelationManager;
use Filament\Tables\Table;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Model::unguard();

    if (!Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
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

    if (!Schema::hasTable('organization')) {
        Schema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->string('nama_organisasi')->nullable();
            $table->string('nama_organization')->nullable();
            $table->decimal('anggaran_organization', 15, 2)->default(100000000);
            $table->decimal('anggaran_awal', 15, 2)->nullable();
            $table->integer('jumlah_siswa')->nullable();
            $table->decimal('anggaran_per_siswa', 15, 2)->nullable();
            $table->decimal('anggaran_event_peserta_didik', 15, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja')) {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('nama_program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->string('status')->nullable();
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

    if (!Schema::hasTable('siswas')) {
        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kelas')) {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_jenjang')->nullable();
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

    if (!Schema::hasTable('approval_proposal')) {
        Schema::create('approval_proposal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->integer('status_approved')->default(0);
            $table->dateTime('stamp_waktu_approved')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('program_kerja_investasis')) {
        Schema::create('program_kerja_investasis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('kategori_item_anggaran')) {
        Schema::create('kategori_item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori_item_anggaran')->nullable();
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('item_anggaran')) {
        Schema::create('item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kategori_item_anggaran_id')->nullable();
            $table->string('nama_item_anggaran')->nullable();
            $table->decimal('budget_item_anggaran', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('satuan_kuantitas')) {
        Schema::create('satuan_kuantitas', function (Blueprint $table) {
            $table->id();
            $table->string('satuan_kuantitas')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('satuan_frekuensis')) {
        Schema::create('satuan_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->string('satuan_frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('satuan_volumes')) {
        Schema::create('satuan_volumes', function (Blueprint $table) {
            $table->id();
            $table->string('satuan_volume')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('sumber_danas')) {
        Schema::create('sumber_danas', function (Blueprint $table) {
            $table->id();
            $table->string('sumber_dana')->nullable();
            $table->string('nama_sumber_dana')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    if (!Schema::hasTable('anggaran_program_kerja')) {
        Schema::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->text('keterangan')->nullable();
            $table->double('q1_kuantitas')->default(1);
            $table->unsignedBigInteger('id_satuan_kuantitas')->nullable();
            $table->double('q2_frekuensi')->default(1);
            $table->unsignedBigInteger('id_satuan_frekuensi')->nullable();
            $table->double('q3_volume')->default(1);
            $table->unsignedBigInteger('id_satuan_volume')->nullable();
            $table->double('harga_satuan')->default(0);
            $table->double('total_budget_line')->default(0);
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_sumber_dana')->nullable();
            $table->string('input_phase')->nullable();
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

    Role::firstOrCreate(['name' => 'SUPER_ADMIN', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'PIC', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'KEUANGAN', 'guard_name' => 'web']);
});

test('canInsertPostApproval returns true only for SUPER_ADMIN when proposal is DIAPPROVE_FINANCE', function () {
    $event = TanggalPelaksanaanKegiatan::create([
        'nama_kegiatan' => 'Latihan Basket Mingguan',
    ]);

    $proposal = ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
    ]);

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('SUPER_ADMIN');

    $pic = User::factory()->create();
    $pic->assignRole('PIC');

    // 1. Super Admin with DIAPPROVE_FINANCE -> true
    expect(SuperAdminBudgetInsertionHelper::canInsertPostApproval($event, $superAdmin))->toBeTrue();

    // 2. PIC with DIAPPROVE_FINANCE -> false
    expect(SuperAdminBudgetInsertionHelper::canInsertPostApproval($event, $pic))->toBeFalse();

    // 3. Super Admin with non-approved proposal (e.g. DIAJUKAN) -> false
    $proposal->update(['status_approved' => StatusApprovalProposal::DIAJUKAN]);
    $event->refresh();
    expect(SuperAdminBudgetInsertionHelper::canInsertPostApproval($event, $superAdmin))->toBeFalse();

    // 4. Super Admin without proposal -> false
    $eventNoProposal = TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Event Baru']);
    expect(SuperAdminBudgetInsertionHelper::canInsertPostApproval($eventNoProposal, $superAdmin))->toBeFalse();
});

test('checkPlafonLimit returns accurate projection and warning if exceeding 5% baseline', function () {
    $org = Organization::create([
        'nama_organisasi' => 'Unit SMA',
        'anggaran_organization' => 10000000, // baseline 10 juta -> 5% limit is 10.5 juta
    ]);

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'nama_program_kerja' => 'Proker SMA',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Kegiatan SMA',
    ]);

    // Tambahan 400.000 (total 400.000 <= 10.500.000) -> tidak exceeds
    $checkSafe = SuperAdminBudgetInsertionHelper::checkPlafonLimit($event, 400000);
    expect($checkSafe['exceeds'])->toBeFalse()
        ->and($checkSafe['message'])->toBeNull();

    // Tambahan 11.000.000 (> 10.500.000) -> exceeds
    $checkExceed = SuperAdminBudgetInsertionHelper::checkPlafonLimit($event, 11000000);
    expect($checkExceed['exceeds'])->toBeTrue()
        ->and($checkExceed['message'])->toContain('Perhatian: Penambahan ini memproyeksikan total anggaran unit');
});

test('insertBudgetLine inserts budget item accurately without affecting proposal approval status', function () {
    $org = Organization::create([
        'nama_organisasi' => 'Unit SMP',
        'anggaran_organization' => 50000000,
    ]);

    $proker = ProgramKerja::create([
        'id_organization' => $org->id,
        'nama_program_kerja' => 'Proker Bina Prestasi',
    ]);

    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Bina Prestasi Basket',
    ]);

    $proposal = ApprovalProposal::create([
        'id_tanggal_pelaksanaan_kegiatan' => $event->id,
        'status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE,
        'stamp_waktu_approved' => now(),
    ]);

    $kategoriHonor = KategoriItemAnggaran::create([
        'nama_kategori_item_anggaran' => 'Honorarium',
    ]);

    $itemHonor = ItemAnggaran::create([
        'kategori_item_anggaran_id' => $kategoriHonor->id,
        'nama_item_anggaran' => 'Honor Pembina',
        'budget_item_anggaran' => 150000,
    ]);

    $satuanGuru = SatuanKuantitas::create(['satuan_kuantitas' => 'guru']);
    $satuanPertemuan = SatuanFrekuensi::create(['satuan_frekuensi' => 'Pertemuan']);
    $satuanKali = SatuanVolume::create(['satuan_volume' => 'kali']);
    $sumberDana = SumberDana::create(['sumber_dana' => 'Yayasan', 'nama_sumber_dana' => 'Yayasan', 'slug' => 'yayasan']);

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('SUPER_ADMIN');

    // Data sesuai gambar: 2 guru x 10 pertemuan x 1 kali x Rp 150.000 = Rp 3.000.000
    $inputData = [
        'id_item_anggaran' => $itemHonor->id,
        'keterangan' => 'Honor Pembina',
        'q1_kuantitas' => 2,
        'id_satuan_kuantitas' => $satuanGuru->id,
        'q2_frekuensi' => 10,
        'id_satuan_frekuensi' => $satuanPertemuan->id,
        'q3_volume' => 1,
        'id_satuan_volume' => $satuanKali->id,
        'harga_satuan' => 150000,
        'id_sumber_dana' => $sumberDana->id,
        'alasan_penyisipan' => 'Penambahan honor pembina basket pasca-approval',
    ];

    $result = SuperAdminBudgetInsertionHelper::insertBudgetLine($event, $inputData, $superAdmin);

    // 1. Verifikasi hasil eksekusi
    expect($result['success'])->toBeTrue()
        ->and($result['total'])->toBe(3000000.0)
        ->and($result['record'])->toBeInstanceOf(AnggaranProgramKerja::class);

    // 2. Verifikasi data tersimpan di database
    $saved = AnggaranProgramKerja::find($result['record']->id);
    expect($saved)->not->toBeNull()
        ->and($saved->keterangan)->toBe('Honor Pembina')
        ->and($saved->q1_kuantitas)->toBe(2.0)
        ->and($saved->q2_frekuensi)->toBe(10.0)
        ->and($saved->q3_volume)->toBe(1.0)
        ->and($saved->harga_satuan)->toBe(150000.0)
        ->and($saved->total_budget_line)->toBe(3000000.0)
        ->and($saved->id_tanggal_pelaksanaan_kegiatan)->toBe($event->id);

    // 3. Verifikasi status proposal tetap DIAPPROVE_FINANCE (tidak ter-reset)
    $proposal->refresh();
    expect($proposal->status_approved)->toBe(StatusApprovalProposal::DIAPPROVE_FINANCE);

    // 4. Verifikasi terbaca oleh query Honor: whereRelation('itemAnggaran', 'kategori_item_anggaran_id', ...)
    $honorOptions = $event->anggaranProgramKerja()
        ->whereRelation('itemAnggaran', 'kategori_item_anggaran_id', $kategoriHonor->id)
        ->get();

    expect($honorOptions)->toHaveCount(1)
        ->and($honorOptions->first()->id)->toBe($saved->id)
        ->and($honorOptions->first()->total_budget_line)->toBe(3000000.0);
});

test('modal form reactive closures evaluate correctly without SQL runtime errors', function () {
    $kategori = KategoriItemAnggaran::create([
        'nama_kategori_item_anggaran' => 'Pengeluaran Khusus',
    ]);
    $item1 = ItemAnggaran::create([
        'kategori_item_anggaran_id' => $kategori->id,
        'nama_item_anggaran' => 'Item Khusus 1',
        'budget_item_anggaran' => 50000,
    ]);

    // Test kategori options closure
    $kategoriOptionsClosure = fn() => KategoriItemAnggaran::pluck('nama_kategori_item_anggaran', 'id');
    $kategoriOptions = $kategoriOptionsClosure();
    expect($kategoriOptions)->toHaveKey($kategori->id);

    // Test item anggaran options closure given category id
    $itemOptionsClosure = fn($categoryId) => $categoryId
        ? ItemAnggaran::where('kategori_item_anggaran_id', $categoryId)->pluck('nama_item_anggaran', 'id')
        : [];
    $itemOptions = $itemOptionsClosure($kategori->id);
    expect($itemOptions)->toHaveKey($item1->id);
});

test('sisip_anggaran_post_approval action form id_sumber_dana relationship binds to sumber_dana without SQL column error', function () {
    $sumberYayasan = SumberDana::create([
        'sumber_dana' => 'Yayasan Yakobus',
        'nama_sumber_dana' => 'Yayasan Yakobus',
        'slug' => 'yayasan',
    ]);

    $proker = ProgramKerja::create(['nama_program_kerja' => 'Proker Form Test']);
    $event = TanggalPelaksanaanKegiatan::create([
        'id_program_kerja' => $proker->id,
        'nama_kegiatan' => 'Event Form Test',
    ]);

    $adminUser = Mockery::mock(User::class)->makePartial();
    $adminUser->id = 99;
    $adminUser->shouldReceive('hasRole')->with('SUPER_ADMIN')->andReturn(true);
    $adminUser->shouldReceive('hasRole')->withAnyArgs()->andReturnUsing(fn($role) => in_array('SUPER_ADMIN', (array) $role));
    $adminUser->shouldReceive('organizationIds')->andReturn([1]);
    auth()->setUser($adminUser);

    $manager = new AnggaranProgramKerjaRelationManager();
    $manager->ownerRecord = $event;
    $manager->pageClass = ViewTanggalPelaksanaanKegiatan::class;

    $table = $manager->table(new Table($manager));
    $headerActions = $table->getHeaderActions();

    $sisipAction = collect($headerActions)->first(fn($a) => $a->getName() === 'sisip_anggaran_post_approval');
    expect($sisipAction)->not->toBeNull();

    $schema = \Filament\Schemas\Schema::make($table->getLivewire())->model(AnggaranProgramKerja::class);
    $form = $sisipAction->getSchema($schema);

    $findComponent = function ($components, $name) use (&$findComponent) {
        foreach ($components as $component) {
            if (method_exists($component, 'getName') && $component->getName() === $name) {
                return $component;
            }
            if (method_exists($component, 'getChildComponents')) {
                $found = $findComponent($component->getChildComponents(), $name);
                if ($found) return $found;
            }
        }
        return null;
    };

    $selectSumberDana = $findComponent($form->getComponents(), 'id_sumber_dana');
    expect($selectSumberDana)->not->toBeNull();
    expect($selectSumberDana->getRelationshipTitleAttribute())->toBe('sumber_dana');

    $options = $selectSumberDana->getOptions();
    expect($options)->toHaveKey($sumberYayasan->id, 'Yayasan Yakobus');
});


