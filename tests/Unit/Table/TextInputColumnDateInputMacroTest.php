<?php

namespace Tests\Unit\Table;

use App\Models\RekapHonorPerOrang;
use Carbon\Carbon;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\TextInputColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TextInputColumnDateInputMacroTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Model::unguard();

        Schema::create('rekap_honor_per_orangs', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('bulan')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('pelatih_id')->nullable();
            $table->string('nama')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->decimal('total_honor', 15, 2)->default(0);
            $table->decimal('dibayarkan', 15, 2)->nullable();
            $table->date('tanggal_dibayarkan')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('rekap_honor_per_orangs');
        parent::tearDown();
    }

    public function test_date_input_macro_configures_date_type_and_center_alignment(): void
    {
        $column = TextInputColumn::make('tanggal_test')->dateInput();

        $this->assertSame('date', $column->getType());
        $this->assertEquals(Alignment::Center, $column->getAlignment());
    }

    public function test_date_input_macro_configures_show_picker_onclick_and_pointer_cursor(): void
    {
        $column = TextInputColumn::make('tanggal_test')->dateInput();
        $attributes = $column->getExtraInputAttributes();

        $this->assertArrayHasKey('onclick', $attributes);
        $this->assertStringContainsString('this.showPicker()', $attributes['onclick']);

        $this->assertArrayHasKey('style', $attributes);
        $this->assertStringContainsString('cursor: pointer;', $attributes['style']);
        $this->assertStringContainsString('min-width: 155px', $attributes['style']);
    }

    public function test_date_input_macro_formats_date_and_carbon_instances_to_ymd(): void
    {
        $column = TextInputColumn::make('tanggal_dibayarkan')->dateInput();

        $livewire = \Mockery::mock(\Filament\Tables\Contracts\HasTable::class);
        $livewire->shouldReceive('getTableRecordKey')->andReturnUsing(fn($record) => (string) $record->getKey());
        $table = \Filament\Tables\Table::make($livewire);
        $column->table($table);

        // 1. Carbon instance
        $rekap1 = RekapHonorPerOrang::create([
            'nama' => 'TEST CARBON',
            'tanggal_dibayarkan' => Carbon::parse('2026-09-10 14:20:00'),
        ]);
        $column->record($rekap1);
        $this->assertSame('2026-09-10', $column->getState());

        // 2. String date
        $rekap2 = RekapHonorPerOrang::create([
            'nama' => 'TEST STRING',
            'tanggal_dibayarkan' => '2026-11-25',
        ]);
        $column->record($rekap2);
        $this->assertSame('2026-11-25', $column->getState());

        // 3. Null date
        $rekap3 = RekapHonorPerOrang::create([
            'nama' => 'TEST NULL',
            'tanggal_dibayarkan' => null,
        ]);
        $column->record($rekap3);
        $this->assertNull($column->getState());
    }

    public function test_date_input_theme_component_renders_light_and_dark_color_schemes(): void
    {
        $rendered = view('filament.components.date-input-theme')->render();

        $this->assertStringContainsString('input[type="date"]', $rendered);
        $this->assertStringContainsString('color-scheme: light', $rendered);
        $this->assertStringContainsString('.dark input[type="date"]', $rendered);
        $this->assertStringContainsString('color-scheme: dark', $rendered);
    }
}
