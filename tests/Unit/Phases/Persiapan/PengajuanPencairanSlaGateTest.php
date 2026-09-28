<?php

namespace Tests\Unit\Phases\Persiapan;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\RelationManagers\PengajuanPencairanAnggaranRelationManager;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PengajuanPencairanSlaGateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function createEditableRelationManager(): PengajuanPencairanAnggaranRelationManager
    {
        $relationManager = new class extends PengajuanPencairanAnggaranRelationManager {
            public function isReadOnly(): bool
            {
                return false;
            }
        };

        $relationManager->ownerRecord = new TanggalPelaksanaanKegiatan(['id' => 1]);

        return $relationManager;
    }

    public function test_form_date_picker_contains_updated_sla_helper_text()
    {
        $relationManager = $this->createEditableRelationManager();
        $schema = Schema::make($relationManager);

        $formSchema = $relationManager->form($schema);
        $components = $formSchema->getComponents();

        // Cari DatePicker 'tanggal_dibutuhkan'
        $datePicker = null;
        foreach ($components as $component) {
            if (method_exists($component, 'getChildComponents')) {
                foreach ($component->getChildComponents() as $child) {
                    if ($child instanceof DatePicker && $child->getName() === 'tanggal_dibutuhkan') {
                        $datePicker = $child;
                        break 2;
                    }
                }
            }
        }

        $this->assertNotNull($datePicker, 'DatePicker tanggal_dibutuhkan harus ditemukan pada form');

        // Di Filament Forms v4, helperText disimpan pada belowContent child schema
        $belowContentSchema = $datePicker->getChildSchema($datePicker::BELOW_CONTENT_SCHEMA_KEY);
        $this->assertNotNull($belowContentSchema, 'belowContent schema untuk helperText harus ada');

        $textComponents = $belowContentSchema->getComponents();
        $this->assertNotEmpty($textComponents);

        $helperContent = $textComponents[0] instanceof Text ? $textComponents[0]->getContent() : '';
        $this->assertStringContainsString('Ambil Tunai (Cash)', (string) $helperContent);
        $this->assertStringContainsString('3 hari kerja (≤ Rp 1.000.000)', (string) $helperContent);
        $this->assertStringContainsString('7 hari kerja (> Rp 1.000.000)', (string) $helperContent);
        $this->assertStringContainsString('Transfer minimal 1 hari kerja', (string) $helperContent);
    }

    public function test_submit_action_closures_enforce_7_working_days_for_cash_over_1_million()
    {
        // Set test now to a Wednesday (2026-09-02)
        Carbon::setTestNow('2026-09-02 08:00:00');

        $relationManager = $this->createEditableRelationManager();
        $table = new Table($relationManager);
        $configuredTable = $relationManager->table($table);

        $actions = $configuredTable->getRecordActions();
        $submitAction = collect($actions)->first(fn($a) => $a instanceof Action && $a->getName() === 'submit');

        $this->assertNotNull($submitAction, 'Submit action harus ada pada relation manager');

        // 1. Kasus Cash > 1 juta: butuh 7 hari kerja
        // Wednesday 2026-09-02 + 7 working days = Friday 2026-09-11
        // Jika tanggal_dibutuhkan = Thu Sep 10 (hanya 6 hari kerja) -> harus disabled!
        $recordInsufficientDays = new PengajuanPencairanAnggaran([
            'jenis_pencairan_anggaran' => 'Cash',
            'total_pencairan' => 2500000,
            'tanggal_dibutuhkan' => '2026-09-10', // 6 working days
            'status_approval' => StatusApprovalPencairanAnggaran::PENDING,
        ]);

        $submitAction->record($recordInsufficientDays);

        $this->assertTrue($submitAction->isDisabled(), 'Action harus disabled jika hari kerja < 7 untuk Cash > 1M');
        $this->assertEquals(
            'Tanggal kebutuhan paling cepat 7 hari kerja dari hari ini',
            $submitAction->getTooltip()
        );

        // Jika tanggal_dibutuhkan = Fri Sep 11 (tepat 7 hari kerja) -> harus enabled!
        $recordSufficientDays = new PengajuanPencairanAnggaran([
            'jenis_pencairan_anggaran' => 'Cash',
            'total_pencairan' => 2500000,
            'tanggal_dibutuhkan' => '2026-09-11', // 7 working days
            'status_approval' => StatusApprovalPencairanAnggaran::PENDING,
        ]);

        $submitAction->record($recordSufficientDays);

        $this->assertFalse($submitAction->isDisabled(), 'Action harus enabled jika hari kerja >= 7 untuk Cash > 1M');
        $this->assertNull($submitAction->getTooltip());

        Carbon::setTestNow();
    }

    public function test_submit_action_closures_enforce_3_working_days_for_cash_less_or_equal_1_million()
    {
        // Set test now to a Wednesday (2026-09-02)
        Carbon::setTestNow('2026-09-02 08:00:00');

        $relationManager = $this->createEditableRelationManager();
        $table = new Table($relationManager);
        $configuredTable = $relationManager->table($table);

        $actions = $configuredTable->getRecordActions();
        $submitAction = collect($actions)->first(fn($a) => $a instanceof Action && $a->getName() === 'submit');

        // 2. Kasus Cash <= 1 juta: butuh 3 hari kerja
        // Wednesday 2026-09-02 + 3 working days = Monday 2026-09-07
        // Jika tanggal_dibutuhkan = Fri Sep 04 (hanya 2 hari kerja) -> harus disabled!
        $recordInsufficientDays = new PengajuanPencairanAnggaran([
            'jenis_pencairan_anggaran' => 'Cash',
            'total_pencairan' => 1000000, // Tepat 1 juta
            'tanggal_dibutuhkan' => '2026-09-04', // 2 working days
            'status_approval' => StatusApprovalPencairanAnggaran::PENDING,
        ]);

        $submitAction->record($recordInsufficientDays);

        $this->assertTrue($submitAction->isDisabled(), 'Action harus disabled jika hari kerja < 3 untuk Cash <= 1M');
        $this->assertEquals(
            'Tanggal kebutuhan paling cepat 3 hari kerja dari hari ini',
            $submitAction->getTooltip()
        );

        // Jika tanggal_dibutuhkan = Mon Sep 07 (tepat 3 hari kerja) -> harus enabled!
        $recordSufficientDays = new PengajuanPencairanAnggaran([
            'jenis_pencairan_anggaran' => 'Cash',
            'total_pencairan' => 1000000,
            'tanggal_dibutuhkan' => '2026-09-07', // 3 working days
            'status_approval' => StatusApprovalPencairanAnggaran::PENDING,
        ]);

        $submitAction->record($recordSufficientDays);

        $this->assertFalse($submitAction->isDisabled(), 'Action harus enabled jika hari kerja >= 3 untuk Cash <= 1M');
        $this->assertNull($submitAction->getTooltip());

        Carbon::setTestNow();
    }

    public function test_form_jumlah_pengajuan_contains_kebutuhan_helper_text()
    {
        $relationManager = $this->createEditableRelationManager();
        $schema = Schema::make($relationManager);

        $formSchema = $relationManager->form($schema);
        $components = $formSchema->getComponents();

        $repeater = collect($components)->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'rincianItemPencairanAnggaran');
        $this->assertNotNull($repeater, 'Repeater rincianItemPencairanAnggaran harus ditemukan pada form');

        $repeaterChildren = $repeater->getChildComponents();
        $jumlahPengajuanInput = collect($repeaterChildren)->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'jumlah_pengajuan');
        $this->assertNotNull($jumlahPengajuanInput, 'TextInput jumlah_pengajuan harus ditemukan di dalam repeater');

        $belowContentSchema = $jumlahPengajuanInput->getChildSchema($jumlahPengajuanInput::BELOW_CONTENT_SCHEMA_KEY);
        $this->assertNotNull($belowContentSchema, 'belowContent schema untuk helperText harus ada');

        $textComponents = $belowContentSchema->getComponents();
        $this->assertNotEmpty($textComponents);

        $helperContent = $textComponents[0] instanceof Text ? $textComponents[0]->getContent() : '';
        $this->assertStringContainsString('Ajukan nominal sesuai kebutuhan yang akan diambil', (string) $helperContent);
        $this->assertStringContainsString('tidak harus mengambil seluruh sisa budget', (string) $helperContent);
    }

    public function test_standalone_form_jumlah_pengajuan_contains_kebutuhan_helper_text()
    {
        $dummyLivewire = new class extends \Livewire\Component implements \Filament\Schemas\Contracts\HasSchemas {
            use \Filament\Schemas\Concerns\InteractsWithSchemas;

            public function render()
            {
                return '<div></div>';
            }
        };

        $schema = Schema::make($dummyLivewire);

        $formSchema = \App\Filament\Resources\PengajuanPencairanAnggarans\Schemas\PengajuanPencairanAnggaranForm::configure($schema);
        $components = $formSchema->getComponents();

        $repeater = collect($components)->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'rincianItemPencairanAnggaran');
        $this->assertNotNull($repeater, 'Repeater rincianItemPencairanAnggaran harus ditemukan pada standalone form');

        $repeaterChildren = $repeater->getChildComponents();
        $jumlahPengajuanInput = collect($repeaterChildren)->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'jumlah_pengajuan');
        $this->assertNotNull($jumlahPengajuanInput, 'TextInput jumlah_pengajuan harus ditemukan di dalam repeater');

        $belowContentSchema = $jumlahPengajuanInput->getChildSchema($jumlahPengajuanInput::BELOW_CONTENT_SCHEMA_KEY);
        $this->assertNotNull($belowContentSchema, 'belowContent schema untuk helperText harus ada');

        $textComponents = $belowContentSchema->getComponents();
        $this->assertNotEmpty($textComponents);

        $helperContent = $textComponents[0] instanceof Text ? $textComponents[0]->getContent() : '';
        $this->assertStringContainsString('Ajukan nominal sesuai kebutuhan yang akan diambil', (string) $helperContent);
        $this->assertStringContainsString('tidak harus mengambil seluruh sisa budget', (string) $helperContent);
    }
}

