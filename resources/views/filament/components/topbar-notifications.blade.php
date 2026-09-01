<div class="topbar-notifications-container">
    @livewire('topbar.current-date-time')
    @livewire(\App\Livewire\Topbar\RoleSwitcherDropdown::class)
    @livewire(\App\Livewire\Topbar\TahunPelajaranSwitcher::class)

    <div class="topbar-notifications-wrapper">
        @livewire(\App\Livewire\Topbar\UnifiedReviewNotification::class)
        @livewire(\App\Livewire\Penjadwalan\ActivityApprovalNotification::class)
        @livewire(\App\Livewire\ProgramKerja\ProjectRejectedNotification::class)
        @livewire(\App\Livewire\ProgramKerja\ProjectDiajukanNotification::class)
        @livewire(\App\Livewire\ProgramKerja\ProjectReportDiajukanNotification::class)
        @livewire(\App\Livewire\ProgramKerja\ProjectReportRejectedNotification::class)
        @livewire(\App\Livewire\ProgramKerja\BalasanRevisiPLHNotification::class)
        @livewire(\App\Livewire\ProgramKerja\BalasanRevisiKepalaUnitNotification::class)
        @livewire(\App\Livewire\ProgramKerja\RevisiProgramKerjaNotification::class)
        @livewire(\App\Livewire\Event\NotificationEventProposal::class)
        @livewire(\App\Livewire\Event\NotificationLpjApproval::class)
        @livewire(\App\Livewire\Event\NotificationSubmitLpj::class)
        @livewire(\App\Livewire\Event\NotificationDeactivation::class)
        @livewire(\App\Livewire\Event\NotificationEscalatedProposal::class)
        @livewire(\App\Livewire\Anggaran\NotificationBudgetProposal::class)
        @livewire(\App\Livewire\Anggaran\NotificationPencairanAnggaran::class)
        @livewire(\App\Livewire\Event\NotificationRejectedProposal::class)
        @livewire(\App\Livewire\Anggaran\NotificationRejectedPencairan::class)
        @livewire(\App\Livewire\Honor\NotificationApprovalHonorKepalaUnit::class)
        @livewire(\App\Livewire\Honor\NotificationApprovalHonorKeuangan::class)
        @livewire(\App\Livewire\Honor\NotificationRejectedHonor::class)
        @livewire(\App\Livewire\Event\NotificationSubmittedPerencanaan::class)
        @livewire(\App\Livewire\Event\NotificationRejectedPerencanaan::class)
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
