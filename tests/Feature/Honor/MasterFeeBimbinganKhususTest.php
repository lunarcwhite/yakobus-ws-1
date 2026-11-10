<?php

use App\Filament\Resources\MasterFeeBimbinganKhusus\MasterFeeBimbinganKhususResource as Resource;
use App\Filament\Resources\MasterFeeBimbinganKhusus\Pages\EditMasterFeeBimbinganKhusus;
use App\Models\MasterFeeBimbinganKhusus;
use App\Models\User;
use Filament\Schemas\Schema as FilamentSchema;
use Filament\Tables\Table;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Tests\Fixtures\ReadableTableComponent;

beforeEach(function () {
    Schema::create('organization', function (Blueprint $table): void {
        $table->id();
        $table->string('nama_organization');
        $table->timestamps();
    });
    DB::table('organization')->insert([
        ['id' => 1, 'nama_organization' => 'Unit A'],
        ['id' => 2, 'nama_organization' => 'Unit B'],
    ]);
    (require database_path('migrations/2026_11_10_000002_create_master_fee_bimbingan_khusus_table.php'))->up();
});

it('stores both fees and scopes the real resource to the user unit', function () {
    $first = MasterFeeBimbinganKhusus::withoutEvents(fn () => MasterFeeBimbinganKhusus::create([
        'id_organization' => 1, 'nama_kegiatan' => 'Bimbingan A', 'fee_pertemuan' => 100000,
        'fee_alternate' => 75000, 'is_active' => true,
    ]));
    $second = MasterFeeBimbinganKhusus::withoutEvents(fn () => MasterFeeBimbinganKhusus::create([
        'id_organization' => 2, 'nama_kegiatan' => 'Bimbingan B', 'fee_pertemuan' => 200000,
        'fee_alternate' => 125000, 'is_active' => true,
    ]));
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasActiveRole')->andReturn(false);
    $user->shouldReceive('organizationId')->andReturn(1);
    $user->shouldReceive('organizationIds')->andReturn([1]);
    $this->actingAs($user);

    $query = Resource::getRecordRouteBindingEloquentQuery();
    expect((clone $query)->whereKey($first->id)->exists())->toBeTrue()
        ->and((clone $query)->whereKey($second->id)->exists())->toBeFalse()
        ->and($first->fresh()->fee_alternate)->toBe(75000.0)
        ->and($first->organization->nama_organization)->toBe('Unit A');

    $component = new ReadableTableComponent;
    $table = Resource::table(Table::make($component)->query(MasterFeeBimbinganKhusus::query()));
    expect($table->getColumn('fee_pertemuan'))->not->toBeNull()
        ->and($table->getColumn('fee_alternate'))->not->toBeNull()
        ->and($table->getColumn('nama_kegiatan')->isSearchable())->toBeTrue()
        ->and($table->getQuery()->pluck('nama_kegiatan')->all())->toBe(['Bimbingan A']);

    $schema = Resource::form(FilamentSchema::make($component)->model(MasterFeeBimbinganKhusus::class));
    $select = $schema->getComponent('id_organization');
    $rules = $select->getValidationRules();
    expect(Validator::make(['unit' => 1], ['unit' => $rules])->passes())->toBeTrue()
        ->and(Validator::make(['unit' => 2], ['unit' => $rules])->fails())->toBeTrue()
        ->and($select->getOptions())->toBe([1 => 'Unit A']);

    expect(fn () => Livewire::test(EditMasterFeeBimbinganKhusus::class, ['record' => $second->id]))
        ->toThrow(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
});
