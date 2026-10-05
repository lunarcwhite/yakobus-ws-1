<?php

namespace Tests\Unit\Event;

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\TujuanEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\EditTujuanEvent;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use App\Models\TujuanEvent;
use App\Models\TujuanEventFrekuensi;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema as DbSchema;
use Tests\TestCase;

class TujuanEventTextColumnsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();

        DbSchema::dropIfExists('tujuan_event_frekuensis');
        DbSchema::dropIfExists('tujuan_events');
        DbSchema::dropIfExists('tanggal_frekuensi_pelaksanaan_projects');
        DbSchema::dropIfExists('tanggal_pelaksanaan_kegiatan');
        DbSchema::dropIfExists('tujuan_karakter_spirituals');

        DbSchema::create('tujuan_karakter_spirituals', function (Blueprint $table) {
            $table->id();
            $table->string('tujuan')->nullable();
            $table->timestamps();
        });

        DbSchema::create('tanggal_pelaksanaan_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kegiatan')->nullable();
            $table->timestamps();
        });

        DbSchema::create('tanggal_frekuensi_pelaksanaan_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->timestamps();
        });

        DbSchema::create('tujuan_events', function (Blueprint $table) {
            $table->id();
            $table->text('tujuan_event')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->string('target')->nullable();
            $table->timestamps();
        });

        DbSchema::create('tujuan_event_frekuensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_event_frekuensi')->nullable();
            $table->string('target')->nullable();
            $table->text('tujuan_event')->nullable();
            $table->string('aktual')->nullable();
            $table->string('attachment')->nullable();
            $table->timestamps();
        });
    }

    public function test_migration_converts_target_and_aktual_to_text(): void
    {
        $migration = require database_path('migrations/2026_10_05_150000_change_target_and_aktual_to_text_in_tujuan_events_tables.php');

        // Execute migration up()
        $migration->up();

        // Verify column types in SQLite / DB schema
        $this->assertEquals('text', DbSchema::getColumnType('tujuan_event_frekuensis', 'target'));
        $this->assertEquals('text', DbSchema::getColumnType('tujuan_event_frekuensis', 'aktual'));
        $this->assertEquals('text', DbSchema::getColumnType('tujuan_events', 'target'));

        // Test down() works without errors
        $migration->down();
        $this->assertTrue(DbSchema::hasColumn('tujuan_event_frekuensis', 'target'));
        $this->assertTrue(DbSchema::hasColumn('tujuan_event_frekuensis', 'aktual'));
        $this->assertTrue(DbSchema::hasColumn('tujuan_events', 'target'));

        // Re-apply up() for subsequent tests
        $migration->up();
    }

    public function test_tujuan_event_frekuensi_can_store_and_update_long_narratives_exceeding_255_chars(): void
    {
        $migration = require database_path('migrations/2026_10_05_150000_change_target_and_aktual_to_text_in_tujuan_events_tables.php');
        $migration->up();

        $tglFrekuensi = TanggalFrekuensiPelaksanaanProject::create([
            'id_tanggal_pelaksanaan_kegiatan' => 1,
        ]);

        $longTarget = 'Peserta didik memahami peran dan fungsi kepolisian dalam menjaga keamanan dan ketertiban masyarakat serta mampu memahami hak dan kewajibannya sebagai warga negara yang taat hukum dan bertanggung jawab.';
        $longAktual = 'Peserta didik memperoleh pengalaman langsung melalui kunjungan ke Kantor Polisi, memahami tugas dan fungsi kepolisian, serta menunjukkan peningkatan kesadaran mengenai pentingnya menaati aturan, menghormati hukum, dan menjalankan hak serta kewajiban sebagai warga negara.';

        $this->assertGreaterThan(150, mb_strlen($longTarget));
        $this->assertGreaterThan(255, mb_strlen($longAktual));

        $record = TujuanEventFrekuensi::create([
            'id_tgl_event_frekuensi' => $tglFrekuensi->id,
            'target' => $longTarget,
            'tujuan_event' => 'Memahami peran kepolisian',
            'aktual' => 'Inisial aktual',
        ]);

        $this->assertNotNull($record->id);

        // Update with text > 255 chars (the exact error scenario from MySQL)
        $record->update([
            'target' => $longTarget,
            'aktual' => $longAktual,
        ]);

        $fresh = $record->fresh();
        $this->assertEquals($longTarget, $fresh->target);
        $this->assertEquals($longAktual, $fresh->aktual);
    }

    public function test_tujuan_event_parent_can_store_target_exceeding_255_chars(): void
    {
        $migration = require database_path('migrations/2026_10_05_150000_change_target_and_aktual_to_text_in_tujuan_events_tables.php');
        $migration->up();

        $parent = TanggalPelaksanaanKegiatan::create([
            'nama_kegiatan' => 'Kunjungan Edukatif',
        ]);

        $longTarget = str_repeat('Target pencapaian kompetensi siswa yang sangat detail dan komprehensif. ', 10);
        $this->assertGreaterThan(500, mb_strlen($longTarget));

        $tujuanEvent = TujuanEvent::create([
            'id_tanggal_pelaksanaan_kegiatan' => $parent->id,
            'tujuan_event' => 'Deskripsi tujuan event',
            'target' => $longTarget,
        ]);

        $this->assertEquals($longTarget, $tujuanEvent->fresh()->target);
    }

    public function test_tujuan_event_frekuensi_relation_manager_form_uses_textarea_for_target_and_aktual(): void
    {
        $relationManager = new class extends TujuanEventFrekuensiRelationManager {
            public function isReadOnly(): bool
            {
                return false;
            }
        };

        $schema = Schema::make();
        $configuredSchema = $relationManager->form($schema);
        $components = $configuredSchema->getComponents();

        $targetComponent = collect($components)->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'target');
        $aktualComponent = collect($components)->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'aktual');

        $this->assertNotNull($targetComponent, 'Field target harus ada pada form TujuanEventFrekuensiRelationManager');
        $this->assertInstanceOf(Textarea::class, $targetComponent, 'Field target harus berupa Textarea, bukan TextInput');

        $this->assertNotNull($aktualComponent, 'Field aktual harus ada pada form TujuanEventFrekuensiRelationManager');
        $this->assertInstanceOf(Textarea::class, $aktualComponent, 'Field aktual harus berupa Textarea, bukan TextInput');
    }

    public function test_edit_tujuan_event_page_uses_textarea_for_target(): void
    {
        $kegiatan = TanggalPelaksanaanKegiatan::create(['nama_kegiatan' => 'Event Test']);

        $page = new class extends EditTujuanEvent {
            public function getRecord(): Model
            {
                return $this->record;
            }
        };
        $page->record = $kegiatan;

        $schema = Schema::make($page)->record($kegiatan)->model($kegiatan);
        $configuredSchema = $page->form($schema);
        $components = $configuredSchema->getComponents();

        // Recursively find Repeater for tujuanEvent
        $findTujuanRepeater = function ($items) use (&$findTujuanRepeater) {
            foreach ($items as $item) {
                if ($item instanceof Repeater && ($item->getName() === 'tujuanEvent' || $item->getRelationshipName() === 'tujuanEvent')) {
                    return $item;
                }
                if (method_exists($item, 'getChildComponents')) {
                    $found = $findTujuanRepeater($item->getChildComponents());
                    if ($found) {
                        return $found;
                    }
                }
            }
            return null;
        };

        $repeater = $findTujuanRepeater($components);
        $this->assertNotNull($repeater, 'Repeater tujuanEvent harus ditemukan');

        $repeaterComponents = $repeater->getChildComponents();
        $targetInRepeater = collect($repeaterComponents)->first(fn($c) => method_exists($c, 'getName') && $c->getName() === 'target');

        $this->assertNotNull($targetInRepeater, 'Field target harus ada pada repeater tujuanEvent');
        $this->assertInstanceOf(Textarea::class, $targetInRepeater, 'Field target pada repeater tujuanEvent harus berupa Textarea');
    }
}
