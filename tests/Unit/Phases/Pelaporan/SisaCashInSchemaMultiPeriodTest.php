<?php

namespace Tests\Unit\Phases\Pelaporan;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Enums\StatusFrekuensi;
use App\Filament\Components\Schema\SisaCashInSchema;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SisaCashInSchemaMultiPeriodTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();

        Schema::dropIfExists('defisits');
        Schema::create('defisits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->decimal('jumlah_defisit', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::dropIfExists('rincian_item_pencairan_anggarans');
        Schema::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran');
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->decimal('jumlah_pengajuan', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::dropIfExists('cash_ins');
        Schema::create('cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->decimal('jumlah_yang_dikembalikan', 15, 2)->default(0);
            $table->string('sumber_pengembalian')->nullable();
            $table->timestamps();
        });

        Schema::dropIfExists('realisasi_anggarans');
        Schema::create('realisasi_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->decimal('total', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::dropIfExists('pengajuan_anggaran_diambil');
        Schema::create('pengajuan_anggaran_diambil', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran');
            $table->decimal('jumlah_anggaran_yang_diambil', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::dropIfExists('pengajuan_pencairan_anggarans');
        Schema::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('jenis_pencairan_anggaran')->default('Cash');
            $table->decimal('total_pencairan', 15, 2)->default(0);
            $table->unsignedTinyInteger('status_approval')->default(0);
            $table->timestamps();
        });

        Schema::dropIfExists('approval_lpj');
        Schema::create('approval_lpj', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedTinyInteger('status_approved')->default(0);
            $table->timestamps();
        });

        Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
        Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->timestamps();
        });

        Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');
        Schema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kegiatan')->nullable();
            $table->unsignedTinyInteger('frekuensi')->nullable();
            $table->timestamps();
        });
    }

    public function test_multi_period_event_with_subsequent_sessions_defaults_toggle_to_false_and_shows_warning(): void
    {
        $tpk = TanggalPelaksanaanKegiatan::create([
            'id' => 101,
            'nama_kegiatan' => 'Kegiatan Makan Bergizi Bulanan',
            'frekuensi' => StatusFrekuensi::Bulanan->value,
        ]);

        $tf1 = TanggalFrekuensiPelaksanaanProject::create([
            'id' => 201,
            'id_tanggal_pelaksanaan_kegiatan' => 101,
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2026-08-31',
        ]);

        // Sesi berikutnya yang belum LPJ
        $tf2 = TanggalFrekuensiPelaksanaanProject::create([
            'id' => 202,
            'id_tanggal_pelaksanaan_kegiatan' => 101,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2026-09-30',
        ]);

        // Pencairan Cash dengan sisa belum diambil
        PengajuanPencairanAnggaran::create([
            'id' => 301,
            'id_tgl_frekuensi' => 201,
            'id_tanggal_pelaksanaan_kegiatan' => 101,
            'jenis_pencairan_anggaran' => 'Cash',
            'total_pencairan' => 3000000,
            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
        ]);

        $sections = SisaCashInSchema::make($tf1);

        $this->assertNotEmpty($sections);

        // Cari Section "Sisa Pencairan Belum Diambil"
        $pencairanSection = null;
        foreach ($sections as $section) {
            if ($section instanceof Section && $section->getHeading() === 'Sisa Pencairan Belum Diambil') {
                $pencairanSection = $section;
                break;
            }
        }

        $this->assertNotNull($pencairanSection);

        $components = $pencairanSection->getDefaultChildComponents();

        // 1. Verifikasi Placeholder Peringatan Multi-Periode muncul
        $hasWarning = false;
        foreach ($components as $comp) {
            if ($comp instanceof Placeholder && str_contains($comp->getName(), 'warning_multi_periode')) {
                $hasWarning = true;
                $html = (string) $comp->getContent();
                $this->assertStringContainsString('Perhatian Kegiatan Berkala', $html);
                $this->assertStringContainsString('Bulanan', $html);
                $this->assertStringContainsString('1 sesi pelaksanaan berikutnya', $html);
                break;
            }
        }
        $this->assertTrue($hasWarning, 'Peringatan kegiatan berkala harus ada di schema modal');

        // 2. Verifikasi Toggle default adalah FALSE
        $toggleComp = null;
        foreach ($components as $comp) {
            if ($comp instanceof Toggle && $comp->getName() === 'input_sisa_pencairan_ke_cash_in') {
                $toggleComp = $comp;
                break;
            }
        }
        $this->assertNotNull($toggleComp);
        $ref = new \ReflectionProperty($toggleComp, 'defaultState');
        $ref->setAccessible(true);
        $this->assertFalse($ref->getValue($toggleComp), 'Toggle sisa pencairan harus bernilai false secara default untuk event berkala dengan sesi lanjutan');
    }

    public function test_single_period_event_defaults_toggle_to_true_without_warning(): void
    {
        $tpk = TanggalPelaksanaanKegiatan::create([
            'id' => 102,
            'nama_kegiatan' => 'Kegiatan Retret Siswa',
            'frekuensi' => StatusFrekuensi::Sekali->value, // Single-Tanggal
        ]);

        $tf = TanggalFrekuensiPelaksanaanProject::create([
            'id' => 203,
            'id_tanggal_pelaksanaan_kegiatan' => 102,
            'tanggal_mulai' => '2026-08-10',
            'tanggal_selesai' => '2026-08-12',
        ]);

        PengajuanPencairanAnggaran::create([
            'id' => 302,
            'id_tgl_frekuensi' => 203,
            'id_tanggal_pelaksanaan_kegiatan' => 102,
            'jenis_pencairan_anggaran' => 'Cash',
            'total_pencairan' => 2000000,
            'status_approval' => StatusApprovalPencairanAnggaran::DIAPPROVE_FINANCE->value,
        ]);

        $sections = SisaCashInSchema::make($tf);

        $pencairanSection = null;
        foreach ($sections as $section) {
            if ($section instanceof Section && $section->getHeading() === 'Sisa Pencairan Belum Diambil') {
                $pencairanSection = $section;
                break;
            }
        }

        $this->assertNotNull($pencairanSection);
        $components = $pencairanSection->getDefaultChildComponents();

        // 1. Verifikasi TIDAK ADA warning placeholder
        $hasWarning = false;
        foreach ($components as $comp) {
            if ($comp instanceof Placeholder && str_contains($comp->getName(), 'warning_multi_periode')) {
                $hasWarning = true;
                break;
            }
        }
        $this->assertFalse($hasWarning, 'Peringatan kegiatan berkala TIDAK boleh muncul untuk event single-tanggal');

        // 2. Verifikasi Toggle default adalah TRUE
        $toggleComp = null;
        foreach ($components as $comp) {
            if ($comp instanceof Toggle && $comp->getName() === 'input_sisa_pencairan_ke_cash_in') {
                $toggleComp = $comp;
                break;
            }
        }
        $this->assertNotNull($toggleComp);
        $ref = new \ReflectionProperty($toggleComp, 'defaultState');
        $ref->setAccessible(true);
        $this->assertTrue($ref->getValue($toggleComp), 'Toggle sisa pencairan harus bernilai true secara default untuk event single-tanggal');
    }
}
