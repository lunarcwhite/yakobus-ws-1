<?php

namespace App\Livewire\KepalaUnit;

use App\Models\User;
use App\Services\Notification\NotificationHubService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class KepalaUnitNotificationBanner extends Component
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

        if ($user && $user->hasRole('KEPALA_UNIT') && $isDashboard) {
            $this->isVisible = true;
        }
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getNotificationsProperty()
    {
        $user = Auth::user();
        if (! $user || ! $user->hasRole('KEPALA_UNIT')) {
            return collect();
        }

        return app(NotificationHubService::class)->getBannerApprovalItems($user, 'KEPALA_UNIT');
    }

    public function getEventTambahanNotifications(User $user): Collection
    {
        if (! $user->hasRole('KEPALA_UNIT')) {
            return collect();
        }

        $hub = app(NotificationHubService::class);

        return $hub->getEventTambahanApprovalItems($user)
            ->filter(fn (array $item): bool => in_array('KEPALA_UNIT', $item['banner_roles'] ?? [], true))
            ->map(fn (array $item): array => $hub->toBannerItem($item))
            ->values();
    }

    public function render()
    {
        return view('livewire.kepala-unit.kepala-unit-notification-banner');
    }
}
