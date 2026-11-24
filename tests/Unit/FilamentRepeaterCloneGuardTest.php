<?php

namespace Tests\Unit;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Tests\TestCase;

class TestRepeaterLivewireComponent extends \Livewire\Component implements \Filament\Schemas\Contracts\HasSchemas
{
    use \Filament\Schemas\Concerns\InteractsWithSchemas;

    public ?array $items = [];

    public function render()
    {
        return '<div></div>';
    }
}

class FilamentRepeaterCloneGuardTest extends TestCase
{
    private function createRepeater(): Repeater
    {
        $livewire = new TestRepeaterLivewireComponent();
        $schema = Schema::make($livewire);

        $repeater = Repeater::make('items')
            ->schema([
                TextInput::make('name'),
            ])
            ->cloneable();

        $repeater->container($schema);
        $schema->components([$repeater]);

        return $repeater;
    }

    public function test_repeater_clone_action_clones_successfully_when_item_key_exists(): void
    {
        $repeater = $this->createRepeater();

        $initialState = [
            'uuid-1' => ['name' => 'Data A'],
            'uuid-2' => ['name' => 'Data B'],
        ];

        $repeater->rawState($initialState);

        $cloneAction = $repeater->getAction('clone') ?? $repeater->getCloneAction();
        $cloneAction->arguments(['item' => 'uuid-1'])->call();

        $updatedState = $repeater->getRawState();

        $this->assertCount(3, $updatedState);

        // Cari item hasil kloning
        $clonedItems = array_filter($updatedState, fn ($item) => ($item['name'] ?? null) === 'Data A');
        $this->assertCount(2, $clonedItems, 'Harus ada 2 item dengan data A setelah dikloning');
    }

    public function test_repeater_clone_action_handles_non_existent_key_gracefully_without_exception(): void
    {
        $repeater = $this->createRepeater();

        $initialState = [
            'uuid-1' => ['name' => 'Data Asli'],
        ];

        $repeater->rawState($initialState);

        $cloneAction = $repeater->getAction('clone') ?? $repeater->getCloneAction();

        // Panggil clone dengan UUID yang tidak ada di state (skenario error undefined array key)
        $missingUuid = 'f0b18a96-5d77-467f-94b4-f9f7dd07579e';

        try {
            $cloneAction->arguments(['item' => $missingUuid])->call();
        } catch (\Throwable $e) {
            $this->fail("Repeater cloneAction harus menangani key yang tidak ada secara aman tanpa melempar exception: {$e->getMessage()}");
        }

        // State harus tetap utuh dan tidak berubah
        $this->assertEquals($initialState, $repeater->getRawState());
    }

    public function test_repeater_clone_action_handles_null_or_empty_arguments_safely(): void
    {
        $repeater = $this->createRepeater();

        $initialState = [
            'uuid-1' => ['name' => 'Data Asli'],
        ];

        $repeater->rawState($initialState);

        $cloneAction = $repeater->getAction('clone') ?? $repeater->getCloneAction();

        // Skenario argumen null
        $cloneAction->arguments(['item' => null])->call();
        $this->assertEquals($initialState, $repeater->getRawState());

        // Skenario argumen kosong
        $cloneAction->arguments([])->call();
        $this->assertEquals($initialState, $repeater->getRawState());
    }
}
