<div>
    <style>
        .urn-topbar-wrapper {
            --urn-tb-text: #374151;
            --urn-tb-sub: #6b7280;
            --urn-tb-bg-card: #ffffff;
            --urn-tb-bg-hover: #f9fafb;
            --urn-tb-border: #e5e7eb;
            --urn-tb-primary: #4f46e5;
            --urn-tb-badge-bg: #ef4444;
            --urn-tb-badge-text: #ffffff;
        }

        .dark .urn-topbar-wrapper {
            --urn-tb-text: #f3f4f6;
            --urn-tb-sub: #9ca3af;
            --urn-tb-bg-card: #1f2937;
            --urn-tb-bg-hover: #374151;
            --urn-tb-border: #4b5563;
            --urn-tb-primary: #818cf8;
            --urn-tb-badge-bg: #ef4444;
            --urn-tb-badge-text: #ffffff;
        }

        .urn-btn-trigger {
            position: relative;
            padding: 8px;
            border-radius: 8px;
            color: var(--urn-tb-sub);
            transition: color 0.15s ease, background 0.15s ease;
            background: transparent;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .urn-btn-trigger:hover {
            color: var(--urn-tb-primary);
            background: rgba(99, 102, 241, 0.08);
        }

        .urn-counter-badge {
            position: absolute;
            top: 2px;
            right: 2px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            font-size: 10px;
            font-weight: 700;
            line-height: 1;
            color: var(--urn-tb-badge-text);
            background-color: var(--urn-tb-badge-bg);
            border-radius: 9999px;
            border: 2px solid white;
        }

        .dark .urn-counter-badge {
            border-color: #1f2937;
        }

        .urn-dropdown-container {
            padding: 16px;
            max-height: 75vh;
            overflow-y: auto;
            width: 100%;
            color: var(--urn-tb-text);
        }

        .urn-dropdown-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--urn-tb-border);
        }

        .urn-item-card {
            padding: 12px;
            margin-bottom: 10px;
            border: 1px solid var(--urn-tb-border);
            background: var(--urn-tb-bg-card);
            border-radius: 8px;
            transition: background 0.15s ease;
        }

        .urn-item-card:hover {
            background: var(--urn-tb-bg-hover);
        }
    </style>

    <div class="relative urn-topbar-wrapper">
        <x-filament::dropdown placement="bottom-end" width="2xl">
            <x-slot name="trigger">
                <button type="button" class="urn-btn-trigger" title="Catatan & Balasan Review">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 22px; height: 22px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a.75.75 0 01-.874-.874 5.974 5.974 0 011.057-3.035C4.03 15.556 3 13.882 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                    </svg>
                    @if($this->totalCount > 0)
                        <span class="urn-counter-badge">
                            {{ $this->totalCount > 99 ? '99+' : $this->totalCount }}
                        </span>
                    @endif
                </button>
            </x-slot>

            <div class="urn-dropdown-container">
                <div class="urn-dropdown-header">
                    <div>
                        <h3 style="font-weight: 700; font-size: 15px; margin: 0; color: var(--urn-tb-text);">
                            Catatan & Balasan Review
                        </h3>
                        <p style="font-size: 11px; margin: 2px 0 0 0; color: var(--urn-tb-sub);">
                            Pemberitahuan revisi aktif dan respon reviewer
                        </p>
                    </div>
                    @if($this->totalCount > 0)
                        <button type="button" wire:click="markAllAsRead" style="font-size: 11px; color: var(--urn-tb-primary); background: transparent; border: none; cursor: pointer; text-decoration: underline;">
                            Tandai semua dibaca
                        </button>
                    @endif
                </div>

                @if($this->totalCount === 0)
                    <div style="text-align: center; padding: 24px; color: var(--urn-tb-sub); font-size: 13px;">
                        <svg style="width: 28px; height: 28px; margin: 0 auto 8px auto; opacity: 0.5;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        Tidak ada catatan atau balasan baru yang membutuhkan perhatian Anda.
                    </div>
                @else
                    {{-- UNREAD REPLIES SECTION --}}
                    @if($this->unreadReplies->isNotEmpty())
                        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--urn-tb-sub); margin-bottom: 8px; letter-spacing: 0.5px;">
                            Balasan Baru ({{ $this->unreadReplies->count() }})
                        </div>
                        @foreach($this->unreadReplies as $reply)
                            <div class="urn-item-card" style="border-left: 4px solid var(--urn-tb-primary);">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 6px;">
                                    <span style="font-size: 12px; font-weight: 600; color: var(--urn-tb-text);">
                                        {{ $reply->user->name ?? 'User' }}
                                    </span>
                                    <span style="font-size: 10px; color: var(--urn-tb-sub);">
                                        {{ $reply->created_at->diffForHumans() }}
                                    </span>
                                </div>
                                <p style="font-size: 12px; color: var(--urn-tb-sub); margin: 0 0 8px 0; line-height: 1.4;">
                                    "{{ str($reply->note)->limit(90) }}"
                                </p>
                                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 11px;">
                                    <button type="button" wire:click="navigateToNotable({{ $reply->id }})" style="color: var(--urn-tb-primary); background: transparent; border: none; cursor: pointer; font-weight: 600;">
                                        Lihat & Tanggapi →
                                    </button>
                                    <button type="button" wire:click="markAsRead({{ $reply->id }})" style="color: var(--urn-tb-sub); background: transparent; border: none; cursor: pointer;">
                                        Tandai dibaca
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    @endif

                    {{-- PENDING REVISIONS SECTION --}}
                    @if($this->pendingRevisions->isNotEmpty())
                        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--urn-tb-sub); margin: 14px 0 8px 0; letter-spacing: 0.5px;">
                            Catatan Revisi Menunggu Respon ({{ $this->pendingRevisions->count() }})
                        </div>
                        @foreach($this->pendingRevisions as $rev)
                            <div class="urn-item-card" style="border-left: 4px solid #ef4444;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 6px;">
                                    <div>
                                        <span style="font-size: 12px; font-weight: 600; color: var(--urn-tb-text);">
                                            {{ $rev->user->name ?? 'Reviewer' }}
                                        </span>
                                        @if($rev->section)
                                            <span style="font-size: 10px; color: #b91c1c; font-weight: 600; margin-left: 4px;">
                                                [{{ $rev->section }}]
                                            </span>
                                        @endif
                                    </div>
                                    <span style="font-size: 10px; color: var(--urn-tb-sub);">
                                        {{ $rev->created_at->diffForHumans() }}
                                    </span>
                                </div>
                                <p style="font-size: 12px; color: var(--urn-tb-sub); margin: 0 0 8px 0; line-height: 1.4;">
                                    "{{ str($rev->note)->limit(90) }}"
                                </p>
                                <div style="display: flex; justify-content: flex-end; align-items: center; font-size: 11px;">
                                    <button type="button" wire:click="navigateToNotable({{ $rev->id }})" style="color: #ef4444; background: transparent; border: none; cursor: pointer; font-weight: 600;">
                                        Buka & Perbaiki →
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    @endif
                @endif
            </div>
        </x-filament::dropdown>
    </div>
</div>
