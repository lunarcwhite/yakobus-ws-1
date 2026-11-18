<?php

use App\Livewire\Keuangan\KeuanganNotificationBanner;
use Livewire\Attributes\Locked;
use Livewire\Livewire;

it('keeps notification banner visibility under server control across renders', function () {
    $visibility = new ReflectionProperty(KeuanganNotificationBanner::class, 'isVisible');

    expect($visibility->getAttributes(Locked::class))->toHaveCount(1)
        ->and($visibility->getType()->getName())->toBe('bool');

    Livewire::test(KeuanganNotificationBanner::class)
        ->assertSet('isVisible', false)
        ->call('$refresh')
        ->assertSet('isVisible', false)
        ->assertSuccessful();
});
