<?php

namespace Tests\Unit\Event;

use App\Models\OutputKunciFrekuensiKegiatan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema as DbSchema;
use Tests\TestCase;

class OutputKunciTextColumnsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        DbSchema::dropIfExists('output_kunci_frekuensi_kegiatans');

        DbSchema::create('output_kunci_frekuensi_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->unsignedBigInteger('id_output_outcome')->nullable();
            $table->string('target')->nullable();
            $table->text('output_kunci')->nullable();
            $table->string('attachment')->nullable();
            $table->string('aktual')->nullable();
            $table->timestamps();
        });
    }

    public function test_migration_converts_target_and_aktual_to_text(): void
    {
        $migration = require database_path('migrations/2026_12_09_000000_change_target_and_aktual_to_text_in_output_kunci_frekuensi_kegiatans_table.php');

        $migration->up();

        $this->assertEquals('text', DbSchema::getColumnType('output_kunci_frekuensi_kegiatans', 'target'));
        $this->assertEquals('text', DbSchema::getColumnType('output_kunci_frekuensi_kegiatans', 'aktual'));

        $migration->down();

        $this->assertTrue(DbSchema::hasColumn('output_kunci_frekuensi_kegiatans', 'target'));
        $this->assertTrue(DbSchema::hasColumn('output_kunci_frekuensi_kegiatans', 'aktual'));

        $migration->up();
    }

    public function test_aktual_can_store_and_update_narrative_exceeding_255_chars(): void
    {
        $migration = require database_path('migrations/2026_12_09_000000_change_target_and_aktual_to_text_in_output_kunci_frekuensi_kegiatans_table.php');
        $migration->up();

        $longAktual = 'Kelas B1 dan B2 menunjukkan partisipasi aktif dan antusias selama mengikuti rangkaian kegiatan. Kelas A1 dan A2 juga menunjukkan keterlibatan yang cukup baik, meskipun masih terdapat beberapa peserta didik yang perlu didampingi. Sementara itu, peserta didik KBB cukup aktif mengikuti kegiatan, namun beberapa anak masih memerlukan penjelasan dan arahan tambahan agar dapat memahami instruksi serta alur kegiatan dengan baik.';
        $longTarget = str_repeat('Target output kunci yang sangat detail dan komprehensif. ', 10);

        $this->assertGreaterThan(255, mb_strlen($longAktual));
        $this->assertGreaterThan(255, mb_strlen($longTarget));

        $record = OutputKunciFrekuensiKegiatan::create([
            'id_tgl_frekuensi' => 1,
            'target' => $longTarget,
            'output_kunci' => 'Output kunci ringkas',
            'aktual' => 'Aktual awal',
        ]);

        $this->assertNotNull($record->id);

        $record->update([
            'target' => $longTarget,
            'aktual' => $longAktual,
        ]);

        $fresh = $record->fresh();
        $this->assertEquals($longTarget, $fresh->target);
        $this->assertEquals($longAktual, $fresh->aktual);
    }
}
