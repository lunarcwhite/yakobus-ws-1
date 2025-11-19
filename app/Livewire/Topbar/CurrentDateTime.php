<?php

namespace App\Livewire\Topbar;

use Carbon\Carbon;
use Livewire\Component;

class CurrentDateTime extends Component
{
    public string $text = '';

    protected $listeners = ['tick' => 'updateTime'];

    public function mount()
    {

        Carbon::setLocale('id');
        $this->updateTime();
    }

    public function updateTime()
    {

        $now = Carbon::now();
        $this->text = $now->translatedFormat('l, d F Y, H:i');
    }

    public function render()
    {
        return view('livewire.topbar.current-date-time');
    }
}
