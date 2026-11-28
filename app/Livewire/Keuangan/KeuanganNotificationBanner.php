<?php

namespace App\Livewire\Keuangan;

use App\Services\Notification\NotificationHubService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class KeuanganNotificationBanner extends Component
{
    #[Locked]
    public bool $isVisible = false;

    protected $listeners = [
        'refreshNotifications' => '$refresh',
    ];

    public function mount(): void
    {
        $user = Auth::user();
        $isDashboard = request()->path() === 'admin' || request()->routeIs('filament.admin.pages.dashboard');

        if ($user && $user->hasRole('KEUANGAN') && $isDashboard) {
            $this->isVisible = true;
        }
    }

    public function getNotificationsProperty(): Collection
    {
        $user = Auth::user();
        if (! $user || ! $user->hasRole('KEUANGAN')) {
            return collect();
        }

        return app(NotificationHubService::class)->getBannerApprovalItems($user, 'KEUANGAN');
    }

    public function render()
    {
        return view('livewire.keuangan.keuangan-notification-banner');
    }
}
