<div class="topbar-notifications-container">
    @livewire('topbar.current-date-time')
    @livewire(\App\Livewire\Topbar\RoleSwitcherDropdown::class)
    @livewire(\App\Livewire\Topbar\TahunPelajaranSwitcher::class)

    <div class="topbar-notifications-wrapper">
        @livewire(\App\Livewire\Topbar\UnifiedNotificationCenter::class)
    </div>
</div>

<style>
    .topbar-notifications-container {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .topbar-notifications-wrapper {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .topbar-notifications-wrapper > div {
        display: contents;
    }
</style>
