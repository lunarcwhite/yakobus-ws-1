<?php

namespace Tests\Fixtures;

use App\Livewire\KepalaUnit\KepalaUnitNotificationBanner;

/** Isolate the new cards while exercising the existing dashboard banner template. */
class EventTambahanBanner extends KepalaUnitNotificationBanner
{
    public function mount(): void
    {
        $this->isVisible = true;
    }

    public function getNotificationsProperty()
    {
        return $this->getEventTambahanNotifications(auth()->user());
    }
}
