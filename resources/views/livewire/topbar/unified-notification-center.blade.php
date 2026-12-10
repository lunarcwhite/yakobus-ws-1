@php
    $counts = $this->counts;
    $items = $this->items;
@endphp

<div x-data="{
    isOpen: @entangle('isOpen'),
    activeTab: 'all',
}"
@keydown.escape.window="isOpen = false"
class="unc-wrapper">

    {{-- 1. TRIGGER BUTTON (Header Bell Icon) --}}
    <button type="button"
            @click="isOpen = !isOpen"
            class="unc-bell-button"
            title="Pusat Tindakan & Notifikasi"
            aria-label="Pusat Tindakan & Notifikasi">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="unc-bell-icon">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
        </svg>

        @if($counts['total'] > 0)
            <span class="unc-badge-counter">
                {{ $counts['total'] > 99 ? '99+' : $counts['total'] }}
            </span>
        @endif
    </button>

    {{-- 2. BACKDROP OVERLAY --}}
    <div x-show="isOpen"
         x-transition:enter="unc-fade-enter"
         x-transition:enter-start="unc-opacity-0"
         x-transition:enter-end="unc-opacity-100"
         x-transition:leave="unc-fade-leave"
         x-transition:leave-start="unc-opacity-100"
         x-transition:leave-end="unc-opacity-0"
         @click="isOpen = false"
         class="unc-backdrop"
         style="display: none;"></div>

    {{-- 3. SLIDE-OVER DRAWER PANEL --}}
    <div x-show="isOpen"
         x-transition:enter="unc-slide-enter"
         x-transition:enter-start="unc-translate-x-full"
         x-transition:enter-end="unc-translate-x-0"
         x-transition:leave="unc-slide-leave"
         x-transition:leave-start="unc-translate-x-0"
         x-transition:leave-end="unc-translate-x-full"
         class="unc-drawer-panel"
         style="display: none;">

        {{-- Drawer Header --}}
        <div class="unc-drawer-header">
            <div class="unc-header-title-wrap">
                <div class="unc-header-icon-box">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                </div>
                <div>
                    <h3 class="unc-header-title">Pusat Notifikasi & Tindakan</h3>
                    <p class="unc-header-subtitle">
                        @if($counts['total'] > 0)
                            <span class="unc-highlight-count">{{ $counts['total'] }} tugas</span> memerlukan perhatian Anda
                        @else
                            Semua dokumen &amp; tugas terpantau rapi
                        @endif
                    </p>
                </div>
            </div>

            <div class="unc-header-actions">
                <button type="button" wire:click="$refresh" class="unc-btn-action" title="Perbarui Notifikasi">
                    <svg wire:loading.class="unc-spin" wire:target="$refresh" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                </button>
                <button type="button" @click="isOpen = false" class="unc-btn-close" title="Tutup">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Drawer Filter Tabs (Instant Client-side in Alpine) --}}
        <div class="unc-tabs-bar">
            <button type="button"
                    @click="activeTab = 'all'"
                    :class="{ 'active': activeTab === 'all' }"
                    class="unc-tab-item">
                Semua
                <span class="unc-tab-badge">{{ $counts['total'] }}</span>
            </button>

            <button type="button"
                    @click="activeTab = 'approval'"
                    :class="{ 'active': activeTab === 'approval' }"
                    class="unc-tab-item">
                Persetujuan
                @if($counts['approval'] > 0)
                    <span class="unc-tab-badge unc-badge-warn">{{ $counts['approval'] }}</span>
                @endif
            </button>

            <button type="button"
                    @click="activeTab = 'review'"
                    :class="{ 'active': activeTab === 'review' }"
                    class="unc-tab-item">
                Catatan & Diskusi
                @if($counts['review'] > 0)
                    <span class="unc-tab-badge unc-badge-info">{{ $counts['review'] }}</span>
                @endif
            </button>

            @unless($this->approvalOnlyRole)
            <button type="button"
                    @click="activeTab = 'revision'"
                    :class="{ 'active': activeTab === 'revision' }"
                    class="unc-tab-item">
                Perlu Perbaikan
                @if($counts['revision'] > 0)
                    <span class="unc-tab-badge unc-badge-danger">{{ $counts['revision'] }}</span>
                @endif
            </button>

            <button type="button"
                    @click="activeTab = 'reminder'"
                    :class="{ 'active': activeTab === 'reminder' }"
                    class="unc-tab-item">
                Pengingat
                @if($counts['reminder'] > 0)
                    <span class="unc-tab-badge unc-badge-gray">{{ $counts['reminder'] }}</span>
                @endif
            </button>
            @endunless
        </div>

        {{-- Drawer Body Feed --}}
        <div class="unc-drawer-body">
            <div class="unc-feed-list">
                @foreach($items as $item)
                    <div x-show="activeTab === 'all' || activeTab === '{{ $item['category'] }}'"
                         class="unc-card unc-border-{{ $item['status_color'] ?? 'warning' }}">
                        {{-- Card Top Meta --}}
                        <div class="unc-card-meta">
                            <span class="unc-type-pill unc-pill-{{ $item['category'] ?? 'approval' }}">
                                {{ $item['type_label'] }}
                            </span>
                            <span class="unc-date-text">{{ $item['date'] }}</span>
                        </div>

                        {{-- Card Title & Subtitle --}}
                        <h4 class="unc-card-title">{{ $item['title'] }}</h4>
                        <p class="unc-card-subtitle">{{ $item['subtitle'] }}</p>
                        @if (isset($item['rejection_reason']))
                            <div class="unc-rejection-reason"><strong>Alasan penolakan</strong><p>{{ $item['rejection_reason'] }}</p></div>
                        @endif

                        {{-- Card Footer --}}
                        <div class="unc-card-footer">
                            <span class="unc-status-chip unc-status-{{ $item['status_color'] ?? 'warning' }}">
                                {{ $item['status_label'] }}
                            </span>

                            @if(!empty($item['url']) && $item['url'] !== '#')
                                <a href="{{ $item['url'] }}"
                                   class="unc-cta-button"
                                   @click="isOpen = false">
                                    <span>{{ $item['action_label'] ?? 'Lihat' }}</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>
                            @elseif(!empty($item['can_mark_read']))
                                <button type="button"
                                        wire:click="markAsRead('{{ $item['id'] }}')"
                                        class="unc-cta-button unc-cta-button-read">
                                    <span>{{ $item['action_label'] ?? 'Tandai Dibaca' }}</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                    </svg>
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach

                {{-- Dynamic Instant Empty State based on activeTab --}}
                <div x-show="(activeTab === 'all' && {{ $counts['total'] }} === 0)
                          || (activeTab === 'approval' && {{ $counts['approval'] }} === 0)
                          || (activeTab === 'review' && {{ $counts['review'] }} === 0)
                          || (activeTab === 'revision' && {{ $counts['revision'] }} === 0)
                          || (activeTab === 'reminder' && {{ $counts['reminder'] }} === 0)"
                     class="unc-empty-state"
                     style="display: none;">
                    <div class="unc-empty-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.4" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h5 class="unc-empty-title">Semua Tugas Beres!</h5>
                    <p class="unc-empty-desc">
                        <span x-show="activeTab === 'all'">Tidak ada notifikasi aktif yang memerlukan tindakan Anda saat ini.</span>
                        <span x-show="activeTab !== 'all'">Tidak ada notifikasi dalam kategori ini.</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- Drawer Footer Note --}}
        <div class="unc-drawer-footer">
            <span>Sinkronisasi langsung dengan sistem otorisasi peran & unit organisasi.</span>
        </div>
    </div>

    {{-- 4. VANILLA CSS STYLING (Light & Dark Mode) --}}
    <style>
        .unc-wrapper {
            --unc-bg: #ffffff;
            --unc-header-bg: #f8fafc;
            --unc-border: #e2e8f0;
            --unc-text: #0f172a;
            --unc-text-sub: #64748b;
            --unc-card-bg: #ffffff;
            --unc-card-border: #e2e8f0;
            --unc-card-hover: #f8fafc;
            --unc-primary: #d97706;
            --unc-primary-hover: #b45309;
            --unc-tab-active-bg: #fef3c7;
            --unc-tab-active-text: #92400e;
            --unc-badge-bg: #ef4444;
            --unc-badge-text: #ffffff;
            --unc-shadow: -4px 0 24px rgba(15, 23, 42, 0.12);
            position: relative;
            display: inline-flex;
            align-items: center;
        }

        .dark .unc-wrapper {
            --unc-bg: #18181b;
            --unc-header-bg: #27272a;
            --unc-border: #3f3f46;
            --unc-text: #f4f4f5;
            --unc-text-sub: #a1a1aa;
            --unc-card-bg: #27272a;
            --unc-card-border: #3f3f46;
            --unc-card-hover: #323238;
            --unc-primary: #f59e0b;
            --unc-primary-hover: #fbbf24;
            --unc-tab-active-bg: #451a03;
            --unc-tab-active-text: #fde68a;
            --unc-badge-bg: #ef4444;
            --unc-badge-text: #ffffff;
            --unc-shadow: -4px 0 30px rgba(0, 0, 0, 0.5);
        }

        /* Trigger Button */
        .unc-bell-button {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px;
            border-radius: 8px;
            background: transparent;
            border: none;
            color: #64748b;
            cursor: pointer;
            transition: color 0.15s ease, background 0.15s ease, transform 0.1s ease;
        }
        .dark .unc-bell-button {
            color: #94a3b8;
        }
        .unc-bell-button:hover {
            color: var(--unc-primary);
            background: rgba(217, 119, 6, 0.08);
            transform: scale(1.04);
        }
        .unc-bell-icon {
            width: 22px;
            height: 22px;
        }
        .unc-badge-counter {
            position: absolute;
            top: 2px;
            right: 2px;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: 700;
            line-height: 1;
            color: var(--unc-badge-text);
            background-color: var(--unc-badge-bg);
            border-radius: 9999px;
            border: 2px solid white;
        }
        .dark .unc-badge-counter {
            border-color: #18181b;
        }

        /* Backdrop */
        .unc-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(2px);
            z-index: 9998;
        }

        /* Slide-over Drawer Panel */
        .unc-drawer-panel {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            width: 100%;
            max-width: 480px;
            height: 100vh;
            background: var(--unc-bg);
            color: var(--unc-text);
            box-shadow: var(--unc-shadow);
            z-index: 9999;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            font-family: inherit;
        }

        /* Drawer Header */
        .unc-drawer-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 20px;
            background: var(--unc-header-bg);
            border-bottom: 1px solid var(--unc-border);
        }
        .unc-header-title-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .unc-header-icon-box {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(217, 119, 6, 0.12);
            color: var(--unc-primary);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .unc-header-icon-box svg {
            width: 20px;
            height: 20px;
        }
        .unc-header-title {
            font-size: 15px;
            font-weight: 700;
            margin: 0;
            color: var(--unc-text);
        }
        .unc-header-subtitle {
            font-size: 12px;
            margin: 2px 0 0 0;
            color: var(--unc-text-sub);
        }
        .unc-highlight-count {
            font-weight: 700;
            color: var(--unc-primary);
        }
        .unc-header-actions {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .unc-btn-action {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background: transparent;
            border: 1px solid var(--unc-border);
            color: var(--unc-text-sub);
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .unc-btn-action svg {
            width: 16px;
            height: 16px;
        }
        .unc-btn-action:hover {
            color: var(--unc-primary);
            border-color: var(--unc-primary);
            background: rgba(217, 119, 6, 0.08);
        }
        .unc-spin {
            animation: unc-spin 1s linear infinite;
        }
        .unc-btn-close {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background: transparent;
            border: 1px solid var(--unc-border);
            color: var(--unc-text-sub);
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .unc-btn-close svg {
            width: 18px;
            height: 18px;
        }
        .unc-btn-close:hover {
            color: #ef4444;
            border-color: #ef4444;
            background: rgba(239, 68, 68, 0.08);
        }

        /* Tabs Bar */
        .unc-tabs-bar {
            display: flex;
            gap: 6px;
            padding: 10px 16px;
            background: var(--unc-bg);
            border-bottom: 1px solid var(--unc-border);
            overflow-x: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        .unc-tabs-bar::-webkit-scrollbar {
            display: none;
        }
        .unc-tab-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 9999px;
            border: 1px solid var(--unc-border);
            background: transparent;
            color: var(--unc-text-sub);
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .unc-tab-item:hover {
            color: var(--unc-text);
            border-color: var(--unc-text-sub);
        }
        .unc-tab-item.active {
            background: var(--unc-tab-active-bg);
            color: var(--unc-tab-active-text);
            border-color: var(--unc-primary);
        }
        .unc-tab-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 1px 6px;
            font-size: 10px;
            font-weight: 700;
            border-radius: 9999px;
            background: rgba(100, 116, 139, 0.15);
            color: inherit;
        }
        .unc-badge-warn {
            background: #fef08a;
            color: #854d0e;
        }
        .unc-badge-info {
            background: #dbeafe;
            color: #1e40af;
        }
        .unc-badge-danger {
            background: #fee2e2;
            color: #991b1b;
        }
        .unc-badge-gray {
            background: #e2e8f0;
            color: #334155;
        }

        /* Drawer Body */
        .unc-drawer-body {
            flex: 1;
            overflow-y: auto;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .unc-feed-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .unc-loading-box {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 40px 16px;
            color: var(--unc-text-sub);
            font-size: 13px;
        }

        .unc-spinner {
            width: 22px;
            height: 22px;
            animation: unc-spin 1s linear infinite;
        }

        @keyframes unc-spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* Notification Card */
        .unc-card {
            background: var(--unc-card-bg);
            border: 1px solid var(--unc-card-border);
            border-radius: 10px;
            padding: 14px;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            position: relative;
        }
        .unc-card:hover {
            background: var(--unc-card-hover);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        .unc-border-warning {
            border-left: 4px solid #f59e0b;
        }
        .unc-border-info {
            border-left: 4px solid #3b82f6;
        }
        .unc-border-danger {
            border-left: 4px solid #ef4444;
        }
        .unc-border-gray {
            border-left: 4px solid #94a3b8;
        }

        /* Card Elements */
        .unc-card-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 6px;
        }
        .unc-type-pill {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 2px 8px;
            border-radius: 4px;
        }
        .unc-pill-approval {
            background: #fef3c7;
            color: #92400e;
        }
        .unc-pill-review {
            background: #dbeafe;
            color: #1e40af;
        }
        .unc-pill-revision {
            background: #fee2e2;
            color: #991b1b;
        }
        .unc-pill-reminder {
            background: #f1f5f9;
            color: #475569;
        }
        .dark .unc-pill-approval {
            background: #451a03;
            color: #fde68a;
        }
        .dark .unc-pill-review {
            background: #1e3a8a;
            color: #bfdbfe;
        }
        .dark .unc-pill-revision {
            background: #7f1d1d;
            color: #fecaca;
        }
        .dark .unc-pill-reminder {
            background: #334155;
            color: #cbd5e1;
        }

        .unc-date-text {
            font-size: 11px;
            color: var(--unc-text-sub);
        }
        .unc-card-title {
            font-size: 14px;
            font-weight: 600;
            color: var(--unc-text);
            margin: 0 0 4px 0;
            line-height: 1.35;
        }
        .unc-card-subtitle {
            font-size: 12px;
            color: var(--unc-text-sub);
            margin: 0 0 12px 0;
            line-height: 1.4;
        }
        .unc-card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding-top: 10px;
            border-top: 1px dashed var(--unc-card-border);
        }
        .unc-status-chip {
            font-size: 11px;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
        }
        .unc-status-warning {
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fef08a;
        }
        .unc-status-info {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }
        .unc-status-danger {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        .unc-status-gray {
            background: #f8fafc;
            color: #64748b;
            border: 1px solid #e2e8f0;
        }
        .dark .unc-status-warning {
            background: #451a03;
            color: #fde68a;
            border-color: #78350f;
        }
        .dark .unc-status-info {
            background: #1e3a8a;
            color: #bfdbfe;
            border-color: #1e40af;
        }
        .dark .unc-status-danger {
            background: #7f1d1d;
            color: #fecaca;
            border-color: #991b1b;
        }
        .dark .unc-status-gray {
            background: #27272a;
            color: #a1a1aa;
            border-color: #3f3f46;
        }

        .unc-cta-button {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 5px 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            background: var(--unc-primary);
            color: white;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.15s ease, transform 0.1s ease;
        }
        .unc-cta-button svg {
            width: 14px;
            height: 14px;
        }
        .unc-cta-button:hover {
            background: var(--unc-primary-hover);
            transform: translateX(1px);
        }
        .unc-cta-button-read {
            background: #059669;
        }
        .unc-cta-button-read:hover {
            background: #047857;
        }

        /* Empty State */
        .unc-empty-state {
            margin: auto;
            padding: 40px 20px;
            text-align: center;
            max-width: 280px;
        }
        .unc-empty-icon {
            width: 56px;
            height: 56px;
            margin: 0 auto 16px auto;
            border-radius: 50%;
            background: rgba(34, 197, 94, 0.12);
            color: #16a34a;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .unc-empty-icon svg {
            width: 30px;
            height: 30px;
        }
        .unc-empty-title {
            font-size: 15px;
            font-weight: 700;
            color: var(--unc-text);
            margin: 0 0 6px 0;
        }
        .unc-empty-desc {
            font-size: 12px;
            color: var(--unc-text-sub);
            margin: 0;
            line-height: 1.4;
        }

        /* Drawer Footer */
        .unc-drawer-footer {
            padding: 10px 16px;
            border-top: 1px solid var(--unc-border);
            background: var(--unc-header-bg);
            font-size: 11px;
            color: var(--unc-text-sub);
            text-align: center;
        }

        /* Transitions */
        .unc-fade-enter {
            transition: opacity 0.25s ease-out;
        }
        .unc-fade-leave {
            transition: opacity 0.2s ease-in;
        }
        .unc-opacity-0 {
            opacity: 0;
        }
        .unc-opacity-100 {
            opacity: 1;
        }

        .unc-slide-enter {
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .unc-slide-leave {
            transition: transform 0.25s cubic-bezier(0.7, 0, 0.84, 0);
        }
        .unc-translate-x-full {
            transform: translateX(100%);
        }
        .unc-translate-x-0 {
            transform: translateX(0);
        }
        .unc-rejection-reason { --unc-reject-bg:#fff1f2; --unc-reject-text:#9f1239; --unc-reject-border:#fda4af; padding:.75rem; margin:0 0 .9rem; background:var(--unc-reject-bg); color:var(--unc-reject-text); border:1px solid var(--unc-reject-border); border-radius:.5rem; line-height:1.6; overflow-wrap:anywhere; }
        .unc-rejection-reason p { white-space:pre-wrap; margin:.3rem 0 0; }
        .dark .unc-rejection-reason { --unc-reject-bg:#3b1320; --unc-reject-text:#fecdd3; --unc-reject-border:#9f1239; }
    </style>
</div>
