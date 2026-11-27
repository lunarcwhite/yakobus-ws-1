<?php

namespace Tests\Unit\Phases\Persiapan;

use App\Enums\StatusApprovalProposal;
use App\Enums\StatusFrekuensi;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanPencairanAnggaranRelationManager;
use App\Models\ApprovalLpj;
use App\Models\ProgramKerja;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Utils\Event\DisplayJadwalPelaksanaan;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengajuanPencairanTanggalPelaksanaanProtectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        \Illuminate\Support\Facades\Schema::dropIfExists('approval_lpj');
        \Illuminate\Support\Facades\Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
        \Illuminate\Support\Facades\Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');

        if (!\Illuminate\Support\Facades\Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
            \Illuminate\Support\Facades\Schema::create('tanggal_pelaksanaan_kegiatan', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('nama_kegiatan')->nullable();
                $table->integer('frekuensi')->nullable();
                $table->boolean('is_rombongan_belajar')->default(false);
                $table->timestamps();
            });
        }

        if (!\Illuminate\Support\Facades\Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
            \Illuminate\Support\Facades\Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
                $table->string('nama_sub_kegiatan')->nullable();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->dateTime('lpj_submitted_at')->nullable();
                $table->timestamps();
            });
        }

        if (!\Illuminate\Support\Facades\Schema::hasTable('approval_lpj')) {
            \Illuminate\Support\Facades\Schema::create('approval_lpj', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
                $table->integer('status_approved')->nullable();
                $table->timestamps();
            });
        }
    }

    protected function tearDown(): void
    {
        \Illuminate\Support\Facades\Schema::dropIfExists('approval_lpj');
        \Illuminate\Support\Facades\Schema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
        \Illuminate\Support\Facades\Schema::dropIfExists('tanggal_pelaksanaan_kegiatan');

        parent::tearDown();
    }

    private function createEditableRelationManager(?TanggalPelaksanaanKegiatan $owner = null): PengajuanPencairanAnggaranRelationManager
    {
        $relationManager = new class extends PengajuanPencairanAnggaranRelationManager {
            public function isReadOnly(): bool
            {
                return false;
            }
        };

        $relationManager->ownerRecord = $owner ?? new TanggalPelaksanaanKegiatan(['id' => 1]);

        return $relationManager;
    }

    public function test_is_lpj_submitted_or_approved_logic()
    {
        $tf = new TanggalFrekuensiPelaksanaanProject();
        $tf->lpj_submitted_at = null;
        $this->assertFalse($tf->isLpjSubmittedOrApproved());

        // LPJ submitted, no approval record yet
        $tf->lpj_submitted_at = now();
        $tf->setRelation('approvalLpj', null);
        $this->assertTrue($tf->isLpjSubmittedOrApproved());

        // LPJ submitted, approved
        $approvalApproved = new ApprovalLpj(['status_approved' => StatusApprovalProposal::DIAPPROVE_FINANCE]);
        $tf->setRelation('approvalLpj', $approvalApproved);
        $this->assertTrue($tf->isLpjSubmittedOrApproved());

        // LPJ submitted, rejected
        $approvalRejected = new ApprovalLpj(['status_approved' => StatusApprovalProposal::DIREJECT_FINANCE]);
        $tf->setRelation('approvalLpj', $approvalRejected);
        $this->assertFalse($tf->isLpjSubmittedOrApproved());
    }

    public function test_dropdown_options_single_tanggal_shows_all_sessions()
    {
        $event = TanggalPelaksanaanKegiatan::create([
            'nama_kegiatan' => 'Ekskul Basket Rutin',
            'frekuensi' => StatusFrekuensi::Mingguan->value,
            'is_rombongan_belajar' => false,
        ]);

        $tf1 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2026-08-01',
        ]);

        $tf2 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-08-08',
            'tanggal_selesai' => '2026-08-08',
        ]);

        $options = DisplayJadwalPelaksanaan::getDropdownOptionsForEvent($event->id);

        $this->assertCount(2, $options);
        $this->assertArrayHasKey($tf1->id, $options);
        $this->assertArrayHasKey($tf2->id, $options);
        $this->assertStringContainsString('Pertemuan 1', $options[$tf1->id]);
        $this->assertStringContainsString('Pertemuan 2', $options[$tf2->id]);
    }

    public function test_dropdown_options_multi_tanggal_shows_all_and_marks_submitted_lpj()
    {
        $event = TanggalPelaksanaanKegiatan::create([
            'nama_kegiatan' => 'Rapat Bulanan',
            'frekuensi' => StatusFrekuensi::Bulanan->value,
            'is_rombongan_belajar' => false,
        ]);

        $tf1 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2026-08-31',
            'lpj_submitted_at' => now(),
        ]);

        $tf2 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2026-09-30',
            'lpj_submitted_at' => null,
        ]);

        $options = DisplayJadwalPelaksanaan::getDropdownOptionsForEvent($event->id);

        $this->assertCount(2, $options);
        $this->assertStringContainsString('(LPJ Telah Disubmit)', $options[$tf1->id]);
        $this->assertStringNotContainsString('(LPJ Telah Disubmit)', $options[$tf2->id]);
    }

    public function test_form_id_tgl_frekuensi_is_enabled_for_all_frequencies()
    {
        // 1. Single tanggal: disabled = false
        $singleEvent = new TanggalPelaksanaanKegiatan([
            'id' => 1,
            'frekuensi' => StatusFrekuensi::Mingguan->value,
        ]);
        $rmSingle = $this->createEditableRelationManager($singleEvent);
        $schemaSingle = Schema::make($rmSingle);
        $formSingle = $rmSingle->form($schemaSingle);

        $fieldSingle = collect($formSingle->getComponents())
            ->flatMap(fn($c) => method_exists($c, 'getChildComponents') ? $c->getChildComponents() : [$c])
            ->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'id_tgl_frekuensi');

        $this->assertNotNull($fieldSingle);
        $this->assertFalse($fieldSingle->isDisabled());

        // 2. Multi tanggal: disabled = false
        $multiEvent = new TanggalPelaksanaanKegiatan([
            'id' => 2,
            'frekuensi' => StatusFrekuensi::Bulanan->value,
        ]);
        $rmMulti = $this->createEditableRelationManager($multiEvent);
        $schemaMulti = Schema::make($rmMulti);
        $formMulti = $rmMulti->form($schemaMulti);

        $fieldMulti = collect($formMulti->getComponents())
            ->flatMap(fn($c) => method_exists($c, 'getChildComponents') ? $c->getChildComponents() : [$c])
            ->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'id_tgl_frekuensi');

        $this->assertNotNull($fieldMulti);
        $this->assertFalse($fieldMulti->isDisabled());
    }

    public function test_single_tanggal_blocks_all_sessions_when_event_lpj_submitted()
    {
        $event = TanggalPelaksanaanKegiatan::create([
            'nama_kegiatan' => 'Ekskul Basket Rutin',
            'frekuensi' => StatusFrekuensi::Mingguan->value,
            'is_rombongan_belajar' => false,
        ]);

        $tf1 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2026-08-01',
            'lpj_submitted_at' => now(),
        ]);

        $tf2 = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-08-08',
            'tanggal_selesai' => '2026-08-08',
            'lpj_submitted_at' => null,
        ]);

        $this->assertTrue($tf2->isLpjSubmittedOrApproved());

        $options = DisplayJadwalPelaksanaan::getDropdownOptionsForEvent($event->id);
        $this->assertStringContainsString('(LPJ Telah Disubmit)', $options[$tf1->id]);
        $this->assertStringContainsString('(LPJ Telah Disubmit)', $options[$tf2->id]);
    }

    public function test_form_id_tgl_frekuensi_disable_option_when_and_validation_rules()
    {
        $event = TanggalPelaksanaanKegiatan::create([
            'nama_kegiatan' => 'Pelatihan Kuartal',
            'frekuensi' => StatusFrekuensi::Kuartal->value,
            'is_rombongan_belajar' => false,
        ]);

        $tfSubmitted = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2026-08-31',
            'lpj_submitted_at' => now(),
        ]);

        $tfOpen = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => $event->id,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2026-09-30',
            'lpj_submitted_at' => null,
        ]);

        $rm = $this->createEditableRelationManager($event);
        $schema = Schema::make($rm);
        $form = $rm->form($schema);

        /** @var Select $selectField */
        $selectField = collect($form->getComponents())
            ->flatMap(fn($c) => method_exists($c, 'getChildComponents') ? $c->getChildComponents() : [$c])
            ->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'id_tgl_frekuensi');

        // Test disableOptionWhen closure
        $isOptionDisabled = $selectField->isOptionDisabled((string) $tfSubmitted->id, 'Kuartal 1');
        $this->assertTrue($isOptionDisabled, 'Option harus disabled jika LPJ sudah disubmit');

        $rules = $selectField->getValidationRules();
        $this->assertNotEmpty($rules);

        $customRule = collect($rules)->first(fn($r) => is_callable($r));
        $this->assertNotNull($customRule);

        $ruleClosure = $customRule;

        // 1. Memilih tfSubmitted harus gagal
        $failCalled = false;
        $failMessage = '';
        $ruleClosure('id_tgl_frekuensi', $tfSubmitted->id, function ($msg) use (&$failCalled, &$failMessage) {
            $failCalled = true;
            $failMessage = $msg;
        });
        $this->assertTrue($failCalled);
        $this->assertStringContainsString('LPJ telah disubmit atau selesai', $failMessage);

        // 2. Memilih tfOpen harus lulus tanpa fail
        $openFailCalled = false;
        $ruleClosure('id_tgl_frekuensi', $tfOpen->id, function ($msg) use (&$openFailCalled) {
            $openFailCalled = true;
        });
        $this->assertFalse($openFailCalled);
    }
}
