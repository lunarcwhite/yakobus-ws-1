<?php

use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\EditRundownEventFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\EditSdmEventFrekuensi;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\DaftarSDMEventFrekuensiRelationManager;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\RelationManagers\RundownTanggalFrekuensiRelationManager;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\EditPesertaEvent;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\EditRundownEvent;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\EditSdmNonPanitiaEvent;
use App\Models\Employee;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema as FilamentSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

function pickEmployeeCollectComponents(object $root): array
{
    $components = [];
    $actions = [];
    $visited = [];
    $queue = [$root];

    while ($queue !== []) {
        $item = array_shift($queue);

        if (is_array($item)) {
            foreach ($item as $value) {
                $queue[] = $value;
            }

            continue;
        }

        if (! is_object($item)) {
            continue;
        }

        $id = spl_object_id($item);

        if (isset($visited[$id])) {
            continue;
        }

        $visited[$id] = true;

        if ($item instanceof Component) {
            $components[] = $item;
        }

        if ($item instanceof Action) {
            $actions[] = $item;
        }

        if (! $item instanceof Component && ! $item instanceof FilamentSchema && ! $item instanceof Action && ! $item instanceof ActionGroup) {
            continue;
        }

        $reflection = new ReflectionClass($item);

        foreach ($reflection->getProperties() as $property) {
            $property->setAccessible(true);

            try {
                $value = $property->getValue($item);
            } catch (Throwable) {
                continue;
            }

            if (is_array($value) || is_object($value)) {
                $queue[] = $value;
            }
        }
    }

    return [$components, $actions];
}

beforeEach(function () {
    if (! Schema::hasTable('employee')) {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->timestamps();
        });
    }

    $this->employee = Model::unguarded(fn () => Employee::create(['nama' => 'Guru Nama Uji']));
});

test('pickEmployee modal requires choosing an employee and fills target name when valid employee picked', function (callable $buildForm, string $targetField) {
    $schema = $buildForm();

    [$components, $actions] = pickEmployeeCollectComponents($schema);

    $pickerActions = array_values(array_filter(
        $actions,
        fn (Action $action) => $action->getName() === 'pickEmployee'
    ));

    expect($pickerActions)->toHaveCount(1);

    $picker = $pickerActions[0];

    $schemaProperty = new ReflectionProperty($picker, 'schema');
    $schemaProperty->setAccessible(true);
    $modalComponents = $schemaProperty->getValue($picker);

    expect($modalComponents)->toBeArray();

    $employeeField = null;

    foreach ($modalComponents as $component) {
        if (method_exists($component, 'getName') && $component->getName() === 'id_employee') {
            $employeeField = $component;
            break;
        }
    }

    expect($employeeField)->not->toBeNull()
        ->and($employeeField->isRequired())->toBeTrue();

    $closure = $picker->getActionFunction();

    expect($closure)->not->toBeNull();

    $set = Mockery::mock(Set::class);
    $set->shouldReceive('__invoke')->once()->with($targetField, 'Guru Nama Uji');

    $closure(['id_employee' => $this->employee->id], $set);
})->with([
    'DaftarSDM frekuensi relation manager' => [
        fn () => (new DaftarSDMEventFrekuensiRelationManager())->form(FilamentSchema::make(new DaftarSDMEventFrekuensiRelationManager())),
        'nama',
    ],
    'Rundown frekuensi relation manager' => [
        fn () => (new RundownTanggalFrekuensiRelationManager())->form(FilamentSchema::make(new RundownTanggalFrekuensiRelationManager())),
        'PIC',
    ],
    'EditPesertaEvent' => [
        fn () => (new EditPesertaEvent())->form(FilamentSchema::make(new EditPesertaEvent())),
        'nama',
    ],
    'EditSdmEventFrekuensi' => [
        fn () => (new EditSdmEventFrekuensi())->form(FilamentSchema::make(new EditSdmEventFrekuensi())),
        'nama',
    ],
    'EditRundownEventFrekuensi' => [
        fn () => (new EditRundownEventFrekuensi())->form(FilamentSchema::make(new EditRundownEventFrekuensi())),
        'PIC',
    ],
    'EditSdmNonPanitiaEvent' => [
        fn () => (new EditSdmNonPanitiaEvent())->form(FilamentSchema::make(new EditSdmNonPanitiaEvent())),
        'nama',
    ],
    'EditRundownEvent' => [
        fn () => (new EditRundownEvent())->form(FilamentSchema::make(new EditRundownEvent())),
        'PIC',
    ],
]);
