<?php

namespace App\Livewire\Topbar;

use App\Services\Notification\NotificationHubService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class UnifiedNotificationCenter extends Component
{
    /**
     * State apakah slide-over drawer sedang terbuka.
     */
    public bool $isOpen = false;

    /**
     * Kategori tab aktif: 'all', 'approval', 'review', 'revision', 'reminder'.
     */
    public string $activeTab = 'all';

    /**
     * Listener untuk event refresh notifikasi.
     */
    protected $listeners = [
        'refreshNotifications' => '$refresh',
        'openNotificationCenter' => 'openDrawer',
    ];

    /**
     * Buka slide-over drawer.
     */
    public function openDrawer(): void
    {
        $this->isOpen = true;
    }

    /**
     * Tutup slide-over drawer.
     */
    public function closeDrawer(): void
    {
        $this->isOpen = false;
    }

    /**
     * Ganti tab kategori aktif.
     */
    public function setTab(string $tab): void
    {
        $validTabs = ['all', 'approval', 'review', 'revision', 'reminder'];
        if (in_array($tab, $validTabs, true)) {
            $this->activeTab = $tab;
            $this->isOpen = true;
        }
    }

    /**
     * Tandai catatan review, balasan, atau notifikasi database sebagai sudah dibaca.
     */
    public function markAsRead($id): void
    {
        if (str_starts_with((string) $id, 'db-notif-')) {
            $dbId = str_replace('db-notif-', '', (string) $id);
            if (Auth::check()) {
                Auth::user()->unreadNotifications()->where('id', $dbId)->update(['read_at' => now()]);
                \Illuminate\Support\Facades\Cache::flush();
            }
            return;
        }

        $numericId = (int) str_replace(['reply-', 'note-'], '', (string) $id);
        $note = \App\Models\ReviewNote::find($numericId);
        if ($note) {
            app(\App\Services\ReviewNotes\ReviewNoteService::class)->markAsRead($note);
            \Illuminate\Support\Facades\Cache::flush();
        }
    }

    /**
     * Computed Property: Data counts untuk badge lonceng dan badge tab.
     */
    public function getCountsProperty(): array
    {
        if (! Auth::check()) {
            return [
                'total' => 0,
                'approval' => 0,
                'review' => 0,
                'revision' => 0,
                'reminder' => 0,
            ];
        }

        return app(NotificationHubService::class)->getCounts(Auth::user());
    }

    /**
     * Peran approval-only aktif (PLH/KEUANGAN), atau null bila tidak dibatasi.
     */
    public function getApprovalOnlyRoleProperty(): ?string
    {
        if (! Auth::check()) {
            return null;
        }

        return app(NotificationHubService::class)->approvalOnlyRole(Auth::user());
    }

    /**
     * Computed Property: Daftar item notifikasi.
     * Lazy-loading: hanya di-query saat drawer dibuka oleh pengguna.
     */
    public function getItemsProperty(): Collection
    {
        if (! Auth::check()) {
            return collect();
        }

        return app(NotificationHubService::class)->getItems(Auth::user(), 'all');
    }

    public function render()
    {
        return view('livewire.topbar.unified-notification-center');
    }
}
