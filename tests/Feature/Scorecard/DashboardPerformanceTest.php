<?php

use App\Filament\Widgets\ProgramKerja\ProkerPerUnitChart;
use App\Filament\Widgets\TujuanStrategis\TujuanStrategisOverviewWidget;
use App\Models\User;
use App\Utils\ProgramKerja\TujuanStrategis;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('dashboard overview widgets do not poll', function () {
    $overview = new TujuanStrategisOverviewWidget;
    $chart = new ProkerPerUnitChart;
    expect((new ReflectionMethod($overview, 'getPollingInterval'))->invoke($overview))->toBeNull()
        ->and((new ReflectionMethod($chart, 'getPollingInterval'))->invoke($chart))->toBeNull();
});

test('strategic objective counts respect unit access and exclude deleted projects', function () {
    Schema::create('tujuan_strategis', function (Blueprint $table) {
        $table->id();
        $table->string('tujuan_strategis')->nullable();
        $table->timestamps();
    });
    Schema::create('program_kerja', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_tujuan_strategis')->nullable();
        $table->unsignedBigInteger('id_organization')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });
    DB::table('tujuan_strategis')->insert([['id' => 1], ['id' => 2], ['id' => 3]]);
    DB::table('program_kerja')->insert([
        ['id_tujuan_strategis' => 1, 'id_organization' => 1, 'deleted_at' => null],
        ['id_tujuan_strategis' => 2, 'id_organization' => 2, 'deleted_at' => null],
        ['id_tujuan_strategis' => 3, 'id_organization' => 1, 'deleted_at' => now()],
    ]);
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasRole')->andReturn(false);
    $user->shouldReceive('organizationIds')->andReturn([1]);
    $this->actingAs($user);
    expect(TujuanStrategis::getCountTujuanWithPrograms())->toBe(1);

    $admin = Mockery::mock(User::class)->makePartial();
    $admin->shouldReceive('hasRole')->andReturn(true);
    $this->actingAs($admin);
    expect(TujuanStrategis::getCountTujuanWithPrograms())->toBe(2);
});
