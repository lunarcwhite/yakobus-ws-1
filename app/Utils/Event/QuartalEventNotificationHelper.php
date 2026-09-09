<?php

namespace App\Utils\Event;

use App\Enums\StatusApprovalProposal;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Tables\TanggalPelaksanaanKegiatansTable;
use App\Models\QuartalDate;
use App\Models\TanggalPelaksanaanKegiatan;
use Carbon\Carbon;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

class QuartalEventNotificationHelper
{
    public const STATUS_ACTIVE_PENDING = 'ACTIVE_QUARTAL_PENDING';
    public const STATUS_CARRYOVER_UNFINISHED = 'CARRYOVER_UNFINISHED';
    public const STATUS_UNSET = 'UNSET';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_UPCOMING = 'UPCOMING_QUARTAL';

    /**
     * Evaluasi status kuartal dan perencanaan untuk suatu record event.
     */
    public static function evaluate(TanggalPelaksanaanKegiatan $record): array
    {
        $activeQuartal = QuartalDate::getAutoSelectQuartal();
        $eventQuartal = TanggalPelaksanaanKegiatansTable::getQuartalForRecord($record);

        $isLinimasaSelesai = TanggalPelaksanaanKegiatansTable::isPlanningSelesai($record);
        $approvalStatus = $record->approvalProposal?->status_approved;
        $isProposalApproved = $approvalStatus instanceof StatusApprovalProposal
            ? in_array($approvalStatus, StatusApprovalProposal::readyForPersiapan())
            : in_array($approvalStatus, [
                StatusApprovalProposal::DIAPPROVE_KEPALA_UNIT->value,
                StatusApprovalProposal::DIAPPROVE_FINANCE->value,
                StatusApprovalProposal::DIAPPROVE_UNIT->value,
            ]);

        $isFullyCompleted = $isLinimasaSelesai && $isProposalApproved;

        $unfinishedActivities = $record->getUnfinishedPlanningActivities();

        // 1. Kasus: Tanggal belum diatur
        if (! $eventQuartal) {
            return [
                'status' => self::STATUS_UNSET,
                'severity' => 'warning',
                'title' => 'Kuartal Event Belum Diatur',
                'message' => 'Event ini belum memiliki tanggal pelaksanaan yang valid. Harap tentukan tanggal pelaksanaan agar event dapat dipetakan ke kuartal perencanaan.',
                'event_quartal' => null,
                'active_quartal' => $activeQuartal,
                'days_diff' => null,
                'deadline_label' => 'Belum Diatur',
                'is_completed' => false,
                'is_proposal_approved' => $isProposalApproved,
                'unfinished_activities' => $unfinishedActivities,
                'should_notify' => true,
            ];
        }

        // 2. Kasus: Perencanaan sudah tuntas
        if ($isFullyCompleted) {
            return [
                'status' => self::STATUS_COMPLETED,
                'severity' => 'success',
                'title' => "Perencanaan {$eventQuartal->nama_quartal} Selesai",
                'message' => "Seluruh linimasa perencanaan dan proposal untuk {$eventQuartal->nama_quartal} telah diselesaikan.",
                'event_quartal' => $eventQuartal,
                'active_quartal' => $activeQuartal,
                'days_diff' => null,
                'deadline_label' => 'Selesai',
                'is_completed' => true,
                'is_proposal_approved' => true,
                'unfinished_activities' => collect(),
                'should_notify' => false,
            ];
        }

        $today = now()->startOfDay();
        $quartalStart = Carbon::parse($eventQuartal->tanggal_mulai)->startOfDay();
        $daysDiff = $today->diffInDays($quartalStart, false);

        $deadlineText = self::formatDeadlineLabel($daysDiff);

        // 3. Kasus: Kuartal sistem sudah berganti mendahului kuartal event (Carryover dari kuartal sebelumnya)
        $isPastQuartal = $activeQuartal && ($eventQuartal->tanggal_mulai < $activeQuartal->tanggal_mulai);
        if ($isPastQuartal) {
            return [
                'status' => self::STATUS_CARRYOVER_UNFINISHED,
                'severity' => 'danger',
                'title' => "Perhatian: Kuartal Telah Berganti ke {$activeQuartal->nama_quartal}",
                'message' => "Sistem telah beralih ke periode perencanaan {$activeQuartal->nama_quartal}, namun perencanaan event ini pada {$eventQuartal->nama_quartal} belum selesai. Harap segera lengkapi perencanaan dan ajukan proposal.",
                'event_quartal' => $eventQuartal,
                'active_quartal' => $activeQuartal,
                'days_diff' => $daysDiff,
                'deadline_label' => $deadlineText,
                'is_completed' => false,
                'is_proposal_approved' => $isProposalApproved,
                'unfinished_activities' => $unfinishedActivities,
                'should_notify' => true,
            ];
        }

        // 4. Kasus: Event berada pada kuartal yang saat ini aktif perencanaannya
        $isActiveQuartal = $activeQuartal && ($eventQuartal->id === $activeQuartal->id);
        if ($isActiveQuartal) {
            $severity = ($daysDiff <= 7) ? 'danger' : (($daysDiff <= 14) ? 'warning' : 'info');
            return [
                'status' => self::STATUS_ACTIVE_PENDING,
                'severity' => $severity,
                'title' => "Periode Perencanaan {$eventQuartal->nama_quartal} Sedang Berlangsung",
                'message' => "Event ini berada pada periode perencanaan {$eventQuartal->nama_quartal} (Tenggat: " . Carbon::parse($eventQuartal->tanggal_mulai)->format('d M Y') . " - {$deadlineText}). Segera lengkapi linimasa dan ajukan proposal.",
                'event_quartal' => $eventQuartal,
                'active_quartal' => $activeQuartal,
                'days_diff' => $daysDiff,
                'deadline_label' => $deadlineText,
                'is_completed' => false,
                'is_proposal_approved' => $isProposalApproved,
                'unfinished_activities' => $unfinishedActivities,
                'should_notify' => true,
            ];
        }

        // 5. Kasus: Kuartal masa depan (belum masuk jendela perencanaan aktif)
        return [
            'status' => self::STATUS_UPCOMING,
            'severity' => 'info',
            'title' => "Jadwal Kuartal Mendatang: {$eventQuartal->nama_quartal}",
            'message' => "Event dijadwalkan pada {$eventQuartal->nama_quartal}. Jendela perencanaan akan dibuka otomatis 1 bulan sebelum kuartal dimulai.",
            'event_quartal' => $eventQuartal,
            'active_quartal' => $activeQuartal,
            'days_diff' => $daysDiff,
            'deadline_label' => $deadlineText,
            'is_completed' => false,
            'is_proposal_approved' => $isProposalApproved,
            'unfinished_activities' => $unfinishedActivities,
            'should_notify' => false,
        ];
    }

    /**
     * Format label sisa hari tenggat waktu.
     */
    protected static function formatDeadlineLabel(int $daysDiff): string
    {
        if ($daysDiff < 0) {
            return 'Lewat Tenggat (' . abs($daysDiff) . ' hari)';
        }
        if ($daysDiff === 0) {
            return 'Tenggat Hari Ini!';
        }
        if ($daysDiff <= 7) {
            return 'H-' . $daysDiff . ' (Kritis)';
        }
        if ($daysDiff <= 14) {
            return 'H-' . $daysDiff . ' (Warning)';
        }

        return 'H-' . $daysDiff . ' (Aman)';
    }

    /**
     * Kirim toast notification Filament ke antarmuka jika event memerlukan perhatian kuartal.
     */
    public static function sendToastNotification(TanggalPelaksanaanKegiatan $record): void
    {
        $eval = self::evaluate($record);

        if (! $eval['should_notify']) {
            return;
        }

        $notification = Notification::make()
            ->title($eval['title'])
            ->body($eval['message']);

        match ($eval['severity']) {
            'danger' => $notification->danger(),
            'warning' => $notification->warning(),
            'success' => $notification->success(),
            default => $notification->info(),
        };

        $notification->send();
    }

    /**
     * Bangun komponen Section Infolist Banner berbasis Vanilla CSS murni.
     * Mendukung tema Light & Dark Mode sesuai standar Section 5 AGENTS.md.
     */
    public static function makeInfolistBanner(TanggalPelaksanaanKegiatan $record): Section
    {
        $eval = self::evaluate($record);

        return Section::make()
            ->schema([
                TextEntry::make('quartal_banner_display')
                    ->hiddenLabel()
                    ->state(fn () => new HtmlString(self::renderBannerHtml($eval)))
            ])
            ->columnSpanFull()
            ->extraAttributes([
                'class' => 'quartal-notification-wrapper',
                'style' => 'padding: 0; margin-bottom: 1.25rem; border: none; background: transparent; box-shadow: none;',
            ]);
    }

    /**
     * Render HTML & Vanilla CSS untuk alert banner kuartal.
     */
    public static function renderBannerHtml(array $eval): string
    {
        $themeColors = match ($eval['severity']) {
            'danger' => [
                'bg' => 'rgba(239, 68, 68, 0.08)',
                'border' => '#ef4444',
                'text_title' => '#b91c1c',
                'text_body' => '#7f1d1d',
                'badge_bg' => '#fee2e2',
                'badge_text' => '#991b1b',
                'icon' => '⚠️',
            ],
            'warning' => [
                'bg' => 'rgba(245, 158, 11, 0.08)',
                'border' => '#f59e0b',
                'text_title' => '#b45309',
                'text_body' => '#78350f',
                'badge_bg' => '#fef3c7',
                'badge_text' => '#92400e',
                'icon' => '🔔',
            ],
            'success' => [
                'bg' => 'rgba(16, 185, 129, 0.08)',
                'border' => '#10b981',
                'text_title' => '#047857',
                'text_body' => '#064e3b',
                'badge_bg' => '#d1fae5',
                'badge_text' => '#065f46',
                'icon' => '✅',
            ],
            default => [
                'bg' => 'rgba(59, 130, 246, 0.08)',
                'border' => '#3b82f6',
                'text_title' => '#1d4ed8',
                'text_body' => '#1e3a8a',
                'badge_bg' => '#dbeafe',
                'badge_text' => '#1e40af',
                'icon' => 'ℹ️',
            ],
        };

        $eventQName = $eval['event_quartal'] ? e($eval['event_quartal']->nama_quartal) : 'Belum Diatur';
        $activeQName = $eval['active_quartal'] ? e($eval['active_quartal']->nama_quartal) : '-';
        $deadlineBadge = e($eval['deadline_label']);
        $title = e($eval['title']);
        $message = e($eval['message']);
        $icon = $themeColors['icon'];

        $pendingHtml = '';
        /** @var Collection $unfinished */
        $unfinished = $eval['unfinished_activities'] ?? collect();
        if ($unfinished->isNotEmpty()) {
            $itemsHtml = '';
            foreach ($unfinished->take(5) as $act) {
                $actName = e($act->kegiatan ?? 'Kegiatan');
                $itemsHtml .= "<li style='margin-bottom: 2px;'>• {$actName}</li>";
            }
            if ($unfinished->count() > 5) {
                $rem = $unfinished->count() - 5;
                $itemsHtml .= "<li style='font-style: italic; color: inherit; opacity: 0.8;'>+ {$rem} kegiatan lainnya</li>";
            }

            $pendingHtml = "
            <div class='quartal-pending-box' style='margin-top: 10px; padding: 8px 12px; background: rgba(0,0,0,0.03); border-radius: 6px; font-size: 12px;'>
                <strong style='display: block; margin-bottom: 4px;'>Kegiatan Perencanaan yang Belum Selesai:</strong>
                <ul style='list-style: none; padding-left: 0; margin: 0;'>
                    {$itemsHtml}
                </ul>
            </div>";
        }

        return "
        <style>
            .quartal-banner-card {
                background: {$themeColors['bg']};
                border: 1px solid {$themeColors['border']};
                border-left: 5px solid {$themeColors['border']};
                border-radius: 8px;
                padding: 14px 18px;
                font-family: inherit;
                box-shadow: 0 1px 3px rgba(0,0,0,0.05);
                transition: all 0.2s ease;
            }
            .dark .quartal-banner-card {
                background: rgba(30, 41, 59, 0.7);
                border-color: rgba(255, 255, 255, 0.15);
                border-left-color: {$themeColors['border']};
                box-shadow: 0 2px 6px rgba(0,0,0,0.3);
            }
            .quartal-banner-title {
                font-size: 15px;
                font-weight: 700;
                color: {$themeColors['text_title']};
                margin-bottom: 4px;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .dark .quartal-banner-title {
                color: #f1f5f9;
            }
            .quartal-banner-msg {
                font-size: 13px;
                line-height: 1.5;
                color: {$themeColors['text_body']};
                margin: 0;
            }
            .dark .quartal-banner-msg {
                color: #cbd5e1;
            }
            .quartal-pill-badge {
                display: inline-flex;
                align-items: center;
                padding: 2px 8px;
                font-size: 11px;
                font-weight: 600;
                border-radius: 9999px;
                background: {$themeColors['badge_bg']};
                color: {$themeColors['badge_text']};
                border: 1px solid rgba(0,0,0,0.05);
            }
            .dark .quartal-pill-badge {
                background: rgba(255, 255, 255, 0.1);
                color: #f8fafc;
                border-color: rgba(255, 255, 255, 0.15);
            }
            .quartal-badge-container {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                margin-top: 8px;
            }
        </style>
        <div class='quartal-banner-card'>
            <div class='quartal-banner-title'>
                <span>{$icon}</span>
                <span>{$title}</span>
            </div>
            <p class='quartal-banner-msg'>{$message}</p>
            <div class='quartal-badge-container'>
                <span class='quartal-pill-badge'>📅 Kuartal Event: {$eventQName}</span>
                <span class='quartal-pill-badge'>⚡ Kuartal Aktif Sistem: {$activeQName}</span>
                <span class='quartal-pill-badge'>⏱️ Tenggat: {$deadlineBadge}</span>
            </div>
            {$pendingHtml}
        </div>";
    }
}
