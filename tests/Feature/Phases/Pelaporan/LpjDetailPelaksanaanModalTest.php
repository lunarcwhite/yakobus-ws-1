<?php

namespace Tests\Feature\Phases\Pelaporan;

use App\Enums\StatusFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewLpj;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewPelaksanaan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewPersiapan;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewTanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\ProgramKerja;
use App\Models\Organization;
use App\Models\TahunPelajaran;
use App\Models\Employee;
use App\Models\User;
use App\Models\RincianPesertaEventFrekuensi;
use App\Models\KategoriAktor;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema as DbSchema;
use Tests\TestCase;

class LpjDetailPelaksanaanModalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();

        DbSchema::dropIfExists('bidang');
        DbSchema::dropIfExists('rincian_peserta_event_frekuensis');
        DbSchema::dropIfExists('kategori_aktors');
        DbSchema::dropIfExists('panitia_event_frekuensi_persiapans');
        DbSchema::dropIfExists('peran_panitias');
        DbSchema::dropIfExists('aktor_panitia_frekuensi_persiapans');
        DbSchema::dropIfExists('daftar_sdm_event_frekuensi_persiapans');
        DbSchema::dropIfExists('aktor_sdm_event_frekuensi_persiapans');
        DbSchema::dropIfExists('rundown_tanggal_frekuensi_persiapans');
        DbSchema::dropIfExists('rundown_event_frekuensi_persiapans');
        DbSchema::dropIfExists('daftar_materi_event_frekuensi_persiapans');
        DbSchema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
        DbSchema::dropIfExists('tanggal_pelaksanaan_kegiatan');
        DbSchema::dropIfExists('program_kerja');
        DbSchema::dropIfExists('organization');
        DbSchema::dropIfExists('tahun_pelajaran');
        DbSchema::dropIfExists('employee');
        DbSchema::dropIfExists('users');

        DbSchema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });

        DbSchema::create('tahun_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->default('2026/2027');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DbSchema::create('bidang', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bidang')->nullable();
            $table->timestamps();
        });

        DbSchema::create('organization', function (Blueprint $table) {
            $table->id();
            $table->string('nama_organization')->default('Unit SD');
            $table->timestamps();
        });

        DbSchema::create('program_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_program_kerja')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->string('status_input_project')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        DbSchema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->unsignedTinyInteger('frekuensi')->nullable();
            $table->timestamps();
        });

        DbSchema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('bukti_kehadiran')->nullable();
            $table->timestamp('lpj_submitted_at')->nullable();
            $table->timestamps();
        });

        DbSchema::create('kategori_aktors', function (Blueprint $table) {
            $table->id();
            $table->string('kategori')->nullable();
            $table->timestamps();
        });

        DbSchema::create('rincian_peserta_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_kategori_aktor')->nullable();
            $table->string('nama_peserta')->nullable();
            $table->string('jenjang')->nullable();
            $table->string('unit')->nullable();
            $table->boolean('kehadiran')->default(false);
            $table->timestamps();
        });

        DbSchema::create('peran_panitias', function (Blueprint $table) {
            $table->id();
            $table->string('peran_panitia')->nullable();
            $table->timestamps();
        });

        DbSchema::create('panitia_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_peran_panitia')->nullable();
            $table->text('tugas')->nullable();
            $table->timestamps();
        });

        DbSchema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->string('nik')->nullable();
            $table->timestamps();
        });

        DbSchema::create('aktor_panitia_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_panitia_frekuensi_persiapan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->string('sumber')->nullable();
            $table->boolean('kehadiran')->default(false);
            $table->timestamps();
        });

        DbSchema::create('daftar_sdm_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('peran')->nullable();
            $table->text('tugas')->nullable();
            $table->timestamps();
        });

        DbSchema::create('aktor_sdm_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_daftar_sdm_frekuensi_persiapan')->nullable();
            $table->string('nama')->nullable();
            $table->string('sumber')->nullable();
            $table->boolean('kehadiran')->default(false);
            $table->timestamps();
        });

        DbSchema::create('rundown_tanggal_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->date('tanggal')->nullable();
            $table->timestamps();
        });

        DbSchema::create('daftar_materi_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->string('materi')->nullable();
            $table->timestamps();
        });

        DbSchema::create('rundown_event_frekuensi_persiapans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_rundown_persiapan')->nullable();
            $table->string('jam_mulai')->nullable();
            $table->string('jam_selesai')->nullable();
            $table->string('aktivitas')->nullable();
            $table->string('PIC')->nullable();
            $table->string('lokasi')->nullable();
            $table->unsignedBigInteger('id_daftar_materi_persiapan')->nullable();
            $table->string('aktual_tanggal')->nullable();
            $table->string('aktual_mulai')->nullable();
            $table->string('aktual_selesai')->nullable();
            $table->boolean('materi_tersampaikan')->default(false);
            $table->timestamps();
        });
    }

    public function test_view_lpj_action_renders_detail_modal_correctly(): void
    {
        Model::withoutEvents(function () use (&$freq) {
            $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
            $org = Organization::create(['nama_organization' => 'Unit SD']);
            $pk = ProgramKerja::create(['nama_program_kerja' => 'RKT SD', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);
            $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pk->id, 'nama_kegiatan' => 'Pentas Budaya']);
            $freq = TanggalFrekuensiPelaksanaanProject::create([
                'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
                'bukti_kehadiran' => 'bukti.pdf',
            ]);
        });

        $page = new ViewLpj();
        $page->record = $freq;

        $action = $page->viewDetailPelaksanaanAction();
        $this->assertInstanceOf(Action::class, $action);
        $this->assertEquals('viewDetailPelaksanaan', $action->getName());
        $this->assertEquals('Lihat Data Detail', $action->getLabel());
        $this->assertEquals('7xl', $action->getModalWidth());

        // Test modalContent execution with default tab
        $content = $action->getModalContent();
        $this->assertInstanceOf(\Illuminate\View\View::class, $content);
        $this->assertEquals('filament.components.pelaksanaan-detail-modal', $content->name());
        $this->assertEquals('peserta', $content->getData()['initialTab']);
        $this->assertArrayHasKey('peserta', $content->getData()['data']);
        $this->assertArrayHasKey('panitia', $content->getData()['data']);
        $this->assertArrayHasKey('sdm', $content->getData()['data']);
        $this->assertArrayHasKey('rundown', $content->getData()['data']);
        $this->assertStringContainsString('0/0 materi (0%)', $content->render());
    }

    public function test_recap_views_preserve_counts_and_full_role_names(): void
    {
        $db = \Illuminate\Support\Facades\DB::class;
        $role = 'Koordinator Pendampingan Kegiatan Pengembangan Kompetensi Peserta Didik Lintas Unit';
        $db::table('peran_panitias')->insert(['id' => 1, 'peran_panitia' => $role]);
        $db::table('panitia_event_frekuensi_persiapans')->insert(['id' => 1, 'id_tgl_frekuensi' => 30, 'id_peran_panitia' => 1]);
        $db::table('aktor_panitia_frekuensi_persiapans')->insert([
            ['id_panitia_frekuensi_persiapan' => 1, 'kehadiran' => 1],
            ['id_panitia_frekuensi_persiapan' => 1, 'kehadiran' => 0],
        ]);
        $db::table('daftar_sdm_event_frekuensi_persiapans')->insert(['id' => 1, 'id_tgl_frekuensi' => 30, 'peran' => $role]);
        $db::table('aktor_sdm_event_frekuensi_persiapans')->insert(['id_daftar_sdm_frekuensi_persiapan' => 1, 'kehadiran' => 1]);
        $db::table('rundown_tanggal_frekuensi_persiapans')->insert(['id' => 1, 'id_tgl_frekuensi' => 30, 'tanggal' => '2026-10-23']);
        $db::table('rundown_event_frekuensi_persiapans')->insert(['id_tanggal_rundown_persiapan' => 1, 'materi_tersampaikan' => 1]);
        $frequency = (new TanggalFrekuensiPelaksanaanProject)->setRawAttributes(['id' => 30]);
        foreach (['kehadiran-panitia-rekap' => 2, 'kehadiran-sdm-rekap' => 1, 'realisasi-rundown-rekap' => 1] as $view => $target) {
            $html = view('filament.components.'.$view, ['getRecord' => fn () => $frequency])->render();
            $this->assertStringContainsString('table-readable-headings', $html);
            $dom = new \DOMDocument;
            @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
            $xpath = new \DOMXPath($dom);
            $cells = $xpath->query('//tbody/tr/td');
            $this->assertSame((string) $target, trim($cells->item(1)->textContent));
            $this->assertSame($view === 'realisasi-rundown-rekap' ? '1/1 materi (100%)' : '1', trim($cells->item(2)->textContent));
            if ($view !== 'realisasi-rundown-rekap') {
                $this->assertSame($role, trim($cells->item(0)->textContent));
                $this->assertStringContainsString('table-readable-text', $cells->item(0)->getAttribute('class'));
            }
        }
    }

    public function test_event_detail_dates_follow_the_frequency(): void
    {
        foreach ([
            'panitia_event_frekuensis',
            'daftar_materi_event_frekuensis',
            'daftar_sdm_event_frekuensis',
            'kebutuhan_event_frekuensis',
            'rundown_tanggal_frekuensis',
            'rundown_event_frekuensis',
        ] as $tableName) {
            DbSchema::create($tableName, function (Blueprint $table) use ($tableName) {
                $table->id();
                $table->unsignedBigInteger($tableName === 'rundown_event_frekuensis' ? 'id_tanggal_rundown' : 'id_tgl_frekuensi')->nullable();
            });
        }

        $first = new TanggalFrekuensiPelaksanaanProject([
            'id' => 1,
            'tanggal_mulai' => '2026-01-05',
            'tanggal_selesai' => '2026-01-05',
        ]);
        $last = new TanggalFrekuensiPelaksanaanProject([
            'tanggal_mulai' => '2026-01-26',
            'tanggal_selesai' => '2026-01-26',
        ]);
        $kegiatan = new TanggalPelaksanaanKegiatan(['frekuensi' => StatusFrekuensi::Mingguan->value]);
        $kegiatan->setRelation('tanggalFrekuensiPelaksanaanProject', $first->newCollection([$first, $last]));
        $first->setRelation('tanggalPelaksanaanKegiatan', $kegiatan);

        foreach ([ViewLpj::class, ViewPelaksanaan::class, ViewPersiapan::class, ViewTanggalFrekuensiPelaksanaanProject::class] as $pageClass) {
            $page = new $pageClass();
            $page->record = $first;
            $schema = $page->infolist(Schema::make($page)->record($first));
            $start = $schema->getComponentByStatePath('tanggal_mulai', withHidden: true);
            $end = $schema->getComponentByStatePath('tanggal_selesai', withHidden: true);

            $this->assertInstanceOf(TextEntry::class, $start);
            $this->assertInstanceOf(TextEntry::class, $end);

            $kegiatan->frekuensi = StatusFrekuensi::Mingguan->value;
            $this->assertSame('2026-01-05', $start->getState());
            $this->assertSame('2026-01-26', $end->getState());

            $kegiatan->frekuensi = StatusFrekuensi::Bulanan->value;
            $this->assertSame('2026-01-05', $start->getState());
            $this->assertSame('2026-01-05', $end->getState());
        }

        $kegiatan->frekuensi = StatusFrekuensi::Mingguan->value;
        $first->setRelation('realisasiAnggaran', $first->newCollection());
        $first->setRelation('rundownEventPersiapan', $first->newCollection());
        $first->setRelation('daftarMateriPersiapan', $first->newCollection());
        $viewData = [
            'record' => $first,
            'title' => 'LPJ',
            'ketercapaianOutput' => '',
            'ketercapaianTujuan' => '',
            'kehadiranPeserta' => '',
            'kehadiranPanitia' => '',
            'hasRundown' => false,
            'penyampaianMateri' => \App\Utils\Event\PelaksanaanDetailHelper::getPenyampaianMateriLabel($first),
            'totalAnggaran' => 0,
            'totalRealisasi' => 0,
            'diff' => 0,
        ];
        $html = view('pdf.lpj', $viewData)->render();
        $this->assertMatchesRegularExpression('/05 \S+ 2026\s+s\.d\.\s+26 \S+ 2026/u', $html);
        $this->assertStringContainsString('0/0 materi (0%)', $html);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4', 'landscape');
        $this->assertStringStartsWith('%PDF-', $pdf->output());
    }

    public function test_rekap_pelaksanaan_section_registers_header_action(): void
    {
        Model::withoutEvents(function () use (&$freq) {
            $tp = TahunPelajaran::create(['tahun_pelajaran' => '2026/2027']);
            $org = Organization::create(['nama_organization' => 'Unit SD']);
            $pk = ProgramKerja::create(['nama_program_kerja' => 'RKT SD', 'id_organization' => $org->id, 'id_tahun_pelajaran' => $tp->id]);
            $kegiatan = TanggalPelaksanaanKegiatan::create(['id_program_kerja' => $pk->id, 'nama_kegiatan' => 'Pentas Budaya']);
            $freq = TanggalFrekuensiPelaksanaanProject::create([
                'id_tanggal_pelaksanaan_kegiatan' => $kegiatan->id,
            ]);
        });

        $page = new ViewLpj();
        $page->record = $freq;

        $schema = $page->infolist(Schema::make($page)->record($freq));
        $components = $schema->getComponents();

        $rekapSection = collect($components)->first(function ($c) {
            return method_exists($c, 'getHeading') && $c->getHeading() === 'Rekap Pelaksanaan';
        });

        $this->assertNotNull($rekapSection);
        $headerActions = $rekapSection->getHeaderActions();
        $this->assertNotEmpty($headerActions);

        $detailAction = collect($headerActions)->first(fn($a) => $a->getName() === 'viewDetailPelaksanaan');
        $this->assertNotNull($detailAction);
    }
}
