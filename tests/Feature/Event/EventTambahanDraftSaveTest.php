<?php

use App\Filament\Components\Schema\EventTambahanBudgetFormData;
use App\Filament\Resources\PengajuanEventTambahans\PengajuanEventTambahanResource;
use App\Filament\Resources\ProgramKerjas\Pages\AjukanEventTambahan;
use App\Models\PengajuanEventTambahan;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

beforeEach(require __DIR__.'/../../Fixtures/EventTambahanSchema.php');

beforeEach(function () {
    $this->fixture = \Tests\Feature\Scorecard\budgetSyncFixture('UNIT');
    $this->fixture['user']->organizations()->sync([$this->fixture['org']->id]);
    $this->fixture['user']->givePermissionTo(Permission::findOrCreate('ViewAny:ProgramKerja', 'web'));
    $this->actingAs($this->fixture['user']);
    $this->input = ['data_event' => [
        'nama_kegiatan' => 'Uji simpan draf', 'alasan' => 'Tambahan kegiatan siswa',
        'tanggal_mulai_kegiatan' => '2026-11-18', 'tanggal_selesai_kegiatan' => '2026-11-20',
        'jam_mulai' => '09:00', 'jam_selesai' => '11:00', 'frekuensi' => 1,
        'pelaksanaan_termasuk_hari_weekend' => false, 'peserta' => [],
    ], 'tanpa_anggaran' => true, 'anggaran' => []];
});

test('actual save draft action persists complete input and redirects with success', function (bool $budget) {
    if ($budget) {
        foreach (['satuan_kuantitas' => 'satuan_kuantitas', 'satuan_frekuensis' => 'satuan_frekuensi', 'satuan_volumes' => 'satuan_volume'] as $table => $column) {
            DB::table($table)->insert(['id' => 1, $column => 'Satuan']);
        }
        $line = $this->fixture['lines']['spp']->toArray();
        $this->input['tanpa_anggaran'] = false;
        $this->input['anggaran'] = [array_replace($line, [
            'harga_satuan' => '250000', 'q1_kuantitas' => 1, 'q2_frekuensi' => 1, 'q3_volume' => 1,
            'id_satuan_kuantitas' => 1, 'id_satuan_frekuensi' => 1, 'id_satuan_volume' => 1,
        ])];
    }
    $page = Livewire::test(AjukanEventTambahan::class, ['record' => $this->fixture['pk']->id])
        ->fillForm(EventTambahanBudgetFormData::fromInput($this->input))
        ->callAction('saveDraft')->assertHasNoErrors()->assertNotified('Pengajuan event tambahan tersimpan');
    $draft = PengajuanEventTambahan::sole();
    expect($draft->status)->toBe(\App\Enums\StatusPengajuanEventTambahan::DRAF)
        ->and($draft->anggaran()->count())->toBe($budget ? 1 : 0);
    $page->assertRedirect(PengajuanEventTambahanResource::getUrl('view', ['record' => $draft]));
})->with([false, true]);

test('business validation failure is visible and preserves input instead of silently stopping', function () {
    $this->input['data_event']['alasan'] = '';
    Livewire::test(AjukanEventTambahan::class, ['record' => $this->fixture['pk']->id])
        ->fillForm(EventTambahanBudgetFormData::fromInput($this->input))
        ->callAction('saveDraft')->assertHasErrors()
        ->assertNotified('Pengajuan belum tersimpan')
        ->assertSee('Pengajuan belum tersimpan')
        ->assertFormSet(['data_event.nama_kegiatan' => 'Uji simpan draf']);
    expect(PengajuanEventTambahan::count())->toBe(0);
});

test('service errors use form paths and a corrected draft can be saved without losing input', function () {
    $this->input['data_event']['frekuensi'] = 4;
    $this->input['data_event']['hari1'] = 'Senin';
    $this->input['data_event']['hari2'] = 'Senin';
    $page = Livewire::test(AjukanEventTambahan::class, ['record' => $this->fixture['pk']->id])
        ->fillForm(EventTambahanBudgetFormData::fromInput($this->input))
        ->callAction('saveDraft')->assertHasFormErrors(['data_event.hari2'])
        ->assertNotified('Pengajuan belum tersimpan')->assertSee('Pengajuan belum tersimpan')
        ->assertFormSet(['data_event.nama_kegiatan' => 'Uji simpan draf']);
    expect(PengajuanEventTambahan::count())->toBe(0);
    $page->set('data.data_event.hari2', 'Kamis')->callAction('saveDraft')
        ->assertHasNoErrors()->assertRedirect();
    expect(PengajuanEventTambahan::sole()->status)->toBe(\App\Enums\StatusPengajuanEventTambahan::DRAF);
});
