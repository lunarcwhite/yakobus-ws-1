<?php

use App\Enums\StatusFrekuensi;
use App\Filament\Resources\ProgramKerjas\Pages\AjukanEventTambahan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\Fixtures\EventDesignFieldsPage;

beforeEach(require __DIR__.'/../../Fixtures/EventTambahanSchema.php');

test('shared event fields preserve date frequency and participant behaviour in both forms', function (bool $relationships) {
    $fixture = \Tests\Feature\Scorecard\budgetSyncFixture('UNIT');
    $this->actingAs($fixture['user']);
    Schema::table('kelas', fn (Blueprint $table) => $table->integer('jumlah_peserta_didik')->default(0));
    $grade = DB::table('jenjang')->insertGetId(['jenjang' => 'Kelas Uji']);
    DB::table('kelas')->insert(['id_jenjang' => $grade, 'jumlah_peserta_didik' => 28]);

    $page = Livewire::test(EventDesignFieldsPage::class, ['relationships' => $relationships])
        ->assertSuccessful()->assertSee('Event start date')->assertSee('Total peserta: 0 Peserta')
        ->assertFormSet(['frekuensi' => StatusFrekuensi::Harian->value])
        ->set('data.tanggal_mulai_kegiatan', '2026-11-17')
        ->assertFormSet(['tanggal_selesai_kegiatan' => '2026-11-17'])
        ->set('data.tanggal_selesai_kegiatan', '2026-11-20')
        ->set('data.tanggal_mulai_kegiatan', '2026-11-18')
        ->assertFormSet(['tanggal_selesai_kegiatan' => '2026-11-20'])
        ->set('data.frekuensi', 4)->assertSee('Tentukan hari untuk frekuensi 2 kali seminggu');

    $participants = $relationships ? 'sasaran_Peserta' : 'peserta';
    $rows = $page->get('data')[$participants];
    $key = array_key_first($rows);
    $page->set("data.{$participants}.{$key}.id_jenjang", $grade)
        ->assertFormSet(["{$participants}.{$key}.jumlah_peserta" => 28])
        ->assertSee('Total peserta: 28 Peserta');
    $select = $page->instance()->form->getComponentByStatePath("{$participants}.{$key}.id_jenjang");
    expect($select->getOptions())->toHaveKey($grade);
    $date = $page->instance()->form->getComponentByStatePath('tanggal_mulai_kegiatan');
    expect($date->isNative())->toBeFalse()->and($date->getDisplayFormat())->toBe('d M Y');
})->with([true, false]);

test('additional request page uses shared reactive event layout with nested state', function () {
    $fixture = \Tests\Feature\Scorecard\budgetSyncFixture('UNIT');
    $fixture['user']->organizations()->sync([$fixture['org']->id]);
    $fixture['user']->givePermissionTo(Permission::findOrCreate('ViewAny:ProgramKerja', 'web'));
    $this->actingAs($fixture['user']);
    Livewire::test(AjukanEventTambahan::class, ['record' => $fixture['pk']->id])
        ->assertSuccessful()->assertSee('Tambah target peserta')
        ->set('data.data_event.tanggal_mulai_kegiatan', '2026-11-18')
        ->assertFormSet(['data_event.tanggal_selesai_kegiatan' => '2026-11-18'])
        ->set('data.data_event.frekuensi', 4)
        ->assertFormFieldIsVisible('data_event.hari1')->assertFormFieldIsEnabled('data_event.hari1')
        ->set('data.data_event.frekuensi', 1)
        ->assertFormFieldIsHidden('data_event.hari1')->assertFormFieldIsDisabled('data_event.hari1');
});
