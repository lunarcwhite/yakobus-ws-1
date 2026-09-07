<style>
    .urn-container {
        --urn-bg: #f9fafb;
        --urn-card-bg: #ffffff;
        --urn-border: #e5e7eb;
        --urn-text-primary: #111827;
        --urn-text-secondary: #4b5563;
        --urn-text-muted: #9ca3af;
        --urn-accent-red: #ef4444;
        --urn-accent-yellow: #f59e0b;
        --urn-accent-blue: #3b82f6;
        --urn-accent-green: #10b981;
        --urn-reply-bg: #f3f4f6;
        --urn-reply-border: #e5e7eb;
        font-family: inherit;
        display: flex;
        flex-direction: column;
        gap: 16px;
        width: 100%;
    }

    .dark .urn-container {
        --urn-bg: #111827;
        --urn-card-bg: #1f2937;
        --urn-border: #374151;
        --urn-text-primary: #f9fafb;
        --urn-text-secondary: #d1d5db;
        --urn-text-muted: #6b7280;
        --urn-reply-bg: #111827;
        --urn-reply-border: #374151;
    }

    .urn-card {
        background: var(--urn-card-bg);
        border: 1px solid var(--urn-border);
        border-radius: 10px;
        padding: 16px;
        position: relative;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        transition: all 0.2s ease;
    }

    .urn-card.is-open {
        border-left: 5px solid var(--urn-accent-red);
    }

    .urn-card.is-resolved {
        border-left: 5px solid var(--urn-accent-green);
        opacity: 0.85;
    }

    .urn-card.is-supervisory {
        border-left: 5px solid var(--urn-accent-yellow);
    }

    .urn-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 12px;
    }

    .urn-user-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .urn-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #e0e7ff;
        color: #3730a3;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 12px;
    }

    .dark .urn-avatar {
        background: #3730a3;
        color: #e0e7ff;
    }

    .urn-user-meta {
        display: flex;
        flex-direction: column;
    }

    .urn-user-name {
        font-weight: 600;
        font-size: 14px;
        color: var(--urn-text-primary);
    }

    .urn-user-sub {
        font-size: 11px;
        color: var(--urn-text-muted);
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .urn-badge {
        font-size: 11px;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 9999px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .urn-badge-danger {
        background: #fee2e2;
        color: #b91c1c;
    }

    .urn-badge-warning {
        background: #fef3c7;
        color: #b45309;
    }

    .urn-badge-success {
        background: #d1fae5;
        color: #047857;
    }

    .dark .urn-badge-danger {
        background: #7f1d1d;
        color: #fecaca;
    }

    .dark .urn-badge-warning {
        background: #78350f;
        color: #fde68a;
    }

    .dark .urn-badge-success {
        background: #064e3b;
        color: #a7f3d0;
    }

    .urn-body {
        font-size: 14px;
        line-height: 1.6;
        color: var(--urn-text-secondary);
        margin-bottom: 12px;
        white-space: pre-wrap;
    }

    .urn-replies {
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px dashed var(--urn-border);
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .urn-reply-item {
        background: var(--urn-reply-bg);
        border: 1px solid var(--urn-reply-border);
        border-radius: 8px;
        padding: 10px 14px;
        margin-left: 20px;
        position: relative;
    }

    .urn-reply-item::before {
        content: "";
        position: absolute;
        left: -14px;
        top: 14px;
        width: 10px;
        height: 2px;
        background: var(--urn-border);
    }

    .urn-reply-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 6px;
    }

    .urn-reply-author {
        font-size: 12px;
        font-weight: 600;
        color: var(--urn-text-primary);
    }

    .urn-reply-time {
        font-size: 11px;
        color: var(--urn-text-muted);
    }

    .urn-reply-text {
        font-size: 13px;
        color: var(--urn-text-secondary);
        line-height: 1.5;
        margin: 0;
    }

    .urn-empty {
        text-align: center;
        padding: 24px;
        color: var(--urn-text-muted);
        font-size: 13px;
    }
</style>

<div class="urn-container">
    @forelse($notes as $note)
        @php
            $isOpen = $note->status === \App\Enums\ReviewNoteStatus::OPEN;
            $isResolved = $note->status === \App\Enums\ReviewNoteStatus::RESOLVED;
            $isSupervisory = $note->type === \App\Enums\ReviewNoteType::SUPERVISORY_NOTE;
            $cardClass = $isResolved ? 'is-resolved' : ($isSupervisory ? 'is-supervisory' : ($isOpen ? 'is-open' : ''));
            $initials = collect(explode(' ', $note->user->name ?? 'User'))->map(fn($w) => mb_substr($w, 0, 1))->take(2)->join('');
        @endphp
        <div class="urn-card {{ $cardClass }}">
            <div class="urn-header">
                <div class="urn-user-info">
                    <div class="urn-avatar">{{ strtoupper($initials) }}</div>
                    <div class="urn-user-meta">
                        <span class="urn-user-name">{{ $note->user->name ?? 'Pengguna' }}</span>
                        <span class="urn-user-sub">
                            @if($note->section)
                                <span>Bagian: <strong>{{ str($note->section)->replace('_', ' ')->title() }}</strong></span>
                                <span>•</span>
                            @endif
                            <span>{{ $note->created_at->diffForHumans() }} ({{ $note->created_at->format('d M Y H:i') }})</span>
                        </span>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span class="urn-badge urn-badge-{{ $note->type->getColor() }}">
                        {{ $note->type->getLabel() }}
                    </span>
                    <span class="urn-badge urn-badge-{{ $note->status->getColor() }}">
                        {{ $note->status->getLabel() }}
                    </span>
                </div>
            </div>

            <div class="urn-body">{{ $note->note }}</div>

            @if($note->replies->isNotEmpty())
                <div class="urn-replies">
                    <div style="font-size: 11px; font-weight: 700; color: var(--urn-text-muted); text-transform: uppercase; letter-spacing: 0.5px;">
                        Riwayat Balasan ({{ $note->replies->count() }})
                    </div>
                    @foreach($note->replies as $reply)
                        <div class="urn-reply-item">
                            <div class="urn-reply-header">
                                <span class="urn-reply-author">{{ $reply->user->name ?? 'Pengguna' }}</span>
                                <span class="urn-reply-time">{{ $reply->created_at->format('d M Y H:i') }}</span>
                            </div>
                            <p class="urn-reply-text">{{ $reply->note }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @empty
        <div class="urn-empty">
            <svg style="width: 28px; height: 28px; margin: 0 auto 8px auto; opacity: 0.5;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            Belum ada catatan review atau revisi.
        </div>
    @endforelse
</div>
