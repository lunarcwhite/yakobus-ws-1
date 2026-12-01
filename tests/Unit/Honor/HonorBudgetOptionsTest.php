<?php

namespace Tests\Unit\Honor;

use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\HonorNonEkskurRelationManager;
use App\Models\AnggaranProgramKerja;
use App\Models\HonorNonEkskur;
use App\Models\ItemAnggaran;
use App\Models\KategoriItemAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Budget\SisaBudgetHelper;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema as SchemaFacade;
use Tests\TestCase;

class HonorBudgetOptionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Subset kolom sesuai migration produksi, tanpa kolom fiktif.
        foreach ([
            'anggaran_program_kerja',
            'item_anggaran',
            'kategori_item_anggaran',
            'tanggal_pelaksanaan_kegiatan',
            'employee',
            'rincian_honor',
            'rincian_item_pencairan_anggarans',
            'pengajuan_pencairan_anggarans',
            'tanggal_frekuensi_pelaksanaan_projects',
            'cash_ins',
        ] as $table) {
            SchemaFacade::dropIfExists($table);
        }

        SchemaFacade::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->timestamps();
        });

        SchemaFacade::create('kategori_item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori_item_anggaran');
            $table->timestamps();
        });

        SchemaFacade::create('item_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kategori_item_anggaran_id')->nullable();
            $table->string('nama_item_anggaran');
            $table->timestamps();
        });

        SchemaFacade::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->timestamps();
        });

        SchemaFacade::create('anggaran_program_kerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_item_anggaran')->nullable();
            $table->decimal('total_budget_line', 15, 2)->default(0);
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        SchemaFacade::create('rincian_honor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_anggaran_program_kerja')->nullable();
            $table->decimal('jumlah_honor', 15, 2)->default(0);
            $table->timestamps();
        });

        SchemaFacade::create('pengajuan_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->integer('status_approval')->default(0);
            $table->decimal('total_pencairan', 15, 2)->default(0);
            $table->timestamps();
        });

        SchemaFacade::create('rincian_item_pencairan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_anggaran')->nullable();
            $table->decimal('jumlah_pengajuan', 15, 2)->default(0);
            $table->timestamps();
        });

        SchemaFacade::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->timestamps();
        });

        SchemaFacade::create('cash_ins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_frekuensi_pelaksanaan_project')->nullable();
            $table->unsignedBigInteger('id_pengajuan_pencairan_anggaran')->nullable();
            $table->unsignedBigInteger('id_rincian_pencairan_anggaran')->nullable();
            $table->decimal('jumlah_yang_dikembalikan', 15, 2)->default(0);
            $table->string('sumber_pengembalian')->default('pencairan');
            $table->string('no_lpj')->nullable();
            $table->timestamps();
        });
    }

    public function test_budget_options_include_non_honor_with_honor_first_and_warning_note()
    {
        SisaBudgetHelper::clearRuntimeCache();

        $event = Model::withoutEvents(function () {
            $kategoriHonor = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Honorarium Kegiatan']);
            $kategoriUmum = KategoriItemAnggaran::create(['nama_kategori_item_anggaran' => 'Perlengkapan']);

            $itemHonor = ItemAnggaran::create([
                'nama_item_anggaran' => 'Honor Pelatih',
                'kategori_item_anggaran_id' => $kategoriHonor->id,
            ]);
            $itemUmum = ItemAnggaran::create([
                'nama_item_anggaran' => 'Snack Peserta',
                'kategori_item_anggaran_id' => $kategoriUmum->id,
            ]);
            $itemHabis = ItemAnggaran::create([
                'nama_item_anggaran' => 'Spanduk',
                'kategori_item_anggaran_id' => $kategoriUmum->id,
            ]);

            $event = TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Event Opsi Budget']);

            AnggaranProgramKerja::create([
                'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                'id_item_anggaran' => $itemUmum->id,
                'total_budget_line' => 5000000,
                'keterangan' => 'Konsumsi',
            ]);
            $anggaranHonor = AnggaranProgramKerja::create([
                'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                'id_item_anggaran' => $itemHonor->id,
                'total_budget_line' => 9000000,
                'keterangan' => 'Honor pelatih',
            ]);
            $anggaranHabis = AnggaranProgramKerja::create([
                'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                'id_item_anggaran' => $itemHabis->id,
                'total_budget_line' => 1000000,
                'keterangan' => 'Spanduk habis',
            ]);

            // Terpakai 2jt dari 9jt -> sisa 7jt; pos 1jt terpakai penuh -> sisa 0.
            HonorNonEkskur::create([
                'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                'id_anggaran_program_kerja' => $anggaranHonor->id,
                'jumlah_honor' => 2000000,
            ]);
            HonorNonEkskur::create([
                'id_tanggal_pelaksanaan_kegiatan' => $event->id,
                'id_anggaran_program_kerja' => $anggaranHabis->id,
                'jumlah_honor' => 1000000,
            ]);

            return $event;
        });

        $manager = new HonorNonEkskurRelationManager();
        $manager->ownerRecord = $event;

        $select = $manager->form(Schema::make($manager))->getComponent('id_anggaran_program_kerja');
        $this->assertInstanceOf(Select::class, $select, 'Select Pilih Budget harus ada pada form');

        // Eksekusi nyata closure options().
        $options = $select->getOptions();
        $this->assertCount(2, $options, 'Hanya budget yang masih bersisa yang tampil');

        $honorAnggaranId = AnggaranProgramKerja::whereHas(
            'itemAnggaran',
            fn ($q) => $q->where('nama_item_anggaran', 'Honor Pelatih')
        )->value('id');
        $umumAnggaranId = AnggaranProgramKerja::whereHas(
            'itemAnggaran',
            fn ($q) => $q->where('nama_item_anggaran', 'Snack Peserta')
        )->value('id');
        $habisAnggaranId = AnggaranProgramKerja::whereHas(
            'itemAnggaran',
            fn ($q) => $q->where('nama_item_anggaran', 'Spanduk')
        )->value('id');

        $this->assertSame(
            [$honorAnggaranId, $umumAnggaranId],
            array_keys($options),
            'Item kategori Honor wajib di urutan paling atas'
        );
        $this->assertArrayNotHasKey($habisAnggaranId, $options, 'Budget yang sisanya habis wajib disembunyikan');
        $this->assertStringNotContainsString('[Non-Honor]', (string) $options[$honorAnggaranId]);
        $this->assertStringContainsString('7.000.000 (sisa)', (string) $options[$honorAnggaranId]);
        $this->assertStringStartsWith('[Non-Honor]', (string) $options[$umumAnggaranId]);
        $this->assertStringContainsString('5.000.000 (sisa)', (string) $options[$umumAnggaranId]);

        $belowContent = $select->getChildSchema($select::BELOW_CONTENT_SCHEMA_KEY);
        $this->assertNotNull($belowContent, 'Catatan peringatan wajib ada di bawah field');
        $texts = $belowContent->getComponents();
        $this->assertNotEmpty($texts);
        $note = $texts[0] instanceof Text ? (string) $texts[0]->getContent() : '';
        $this->assertStringContainsString('masih bersisa', $note);
        $this->assertStringContainsString('non-honor', $note);
        $this->assertStringContainsString('budget honor tidak mencukupi', $note);
    }
}
