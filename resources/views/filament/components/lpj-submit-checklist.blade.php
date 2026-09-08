@php
    $validation = $getRecord()->getLpjSubmitValidationDetails();
    $canSubmit = $validation['can_submit'];
    $reasons = $validation['reasons'];
    $isSubmitted = $getRecord()->lpj_submitted_at !== null && !$getRecord()->approvalLpj?->status_approved?->isRejected();
    $isRejected = (bool) $getRecord()->approvalLpj?->status_approved?->isRejected();
@endphp

@if(!$isSubmitted)
    <style>
        .lpj-rejection-banner {
            margin-bottom: 1.5rem;
            border-radius: 0.75rem;
            border: 1px solid #f87171;
            padding: 1.25rem;
            box-shadow: 0 2px 4px rgba(239, 68, 68, 0.12);
            background-color: rgba(254, 242, 242, 0.95);
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }

        :is(.dark .lpj-rejection-banner) {
            background-color: rgba(69, 10, 10, 0.45);
            border-color: rgba(239, 68, 68, 0.6);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.35);
        }

        .lpj-rejection-icon-box {
            padding: 0.5rem;
            border-radius: 0.5rem;
            flex-shrink: 0;
            background-color: #fee2e2;
            color: #dc2626;
        }

        :is(.dark .lpj-rejection-icon-box) {
            background-color: rgba(153, 27, 27, 0.5);
            color: #fca5a5;
        }

        .lpj-rejection-body {
            flex: 1 1 0%;
            min-width: 0;
        }

        .lpj-rejection-badge-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 0.375rem;
        }

        .lpj-rejection-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.2rem 0.65rem;
            font-size: 0.75rem;
            line-height: 1rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-radius: 9999px;
            background-color: #fecaca;
            color: #991b1b;
        }

        :is(.dark .lpj-rejection-badge) {
            background-color: rgba(185, 28, 28, 0.6);
            color: #fecdd3;
        }

        .lpj-rejection-date {
            font-size: 0.75rem;
            color: #6b7280;
        }

        :is(.dark .lpj-rejection-date) {
            color: #9ca3af;
        }

        .lpj-rejection-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #991b1b;
            margin: 0 0 0.5rem 0;
        }

        :is(.dark .lpj-rejection-title) {
            color: #fca5a5;
        }

        .lpj-rejection-note-card {
            background-color: #ffffff;
            border-left: 4px solid #ef4444;
            border-radius: 0.375rem;
            padding: 0.75rem 1rem;
            margin: 0.625rem 0;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        :is(.dark .lpj-rejection-note-card) {
            background-color: rgba(30, 41, 59, 0.7);
            border-left-color: #f87171;
        }

        .lpj-rejection-note-label {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #b91c1c;
            margin-bottom: 0.25rem;
        }

        :is(.dark .lpj-rejection-note-label) {
            color: #f87171;
        }

        .lpj-rejection-note-text {
            font-size: 0.875rem;
            line-height: 1.4;
            color: #1f2937;
            font-style: italic;
        }

        :is(.dark .lpj-rejection-note-text) {
            color: #f1f5f9;
        }

        .lpj-rejection-instruction {
            font-size: 0.85rem;
            line-height: 1.35;
            color: #7f1d1d;
            margin-top: 0.5rem;
        }

        :is(.dark .lpj-rejection-instruction) {
            color: #fecaca;
        }

        .lpj-checklist-wrapper {
            margin-bottom: 1.5rem;
            border-radius: 0.75rem;
            border: 1px solid #fcd34d;
            padding: 1.25rem;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            transition: all 0.2s ease-in-out;
            background-color: rgba(254, 243, 199, 0.9);
        }
        .lpj-checklist-wrapper.is-can-submit {
            background-color: rgba(236, 253, 245, 0.9);
            border-color: #6ee7b7;
        }

        :is(.dark .lpj-checklist-wrapper) {
            background-color: rgba(69, 26, 3, 0.3);
            border-color: rgba(180, 83, 9, 0.6);
        }
        :is(.dark .lpj-checklist-wrapper.is-can-submit) {
            background-color: rgba(6, 78, 59, 0.3);
            border-color: rgba(4, 120, 87, 0.6);
        }

        .lpj-checklist-header-box {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }

        .lpj-checklist-icon-box {
            padding: 0.5rem;
            border-radius: 0.5rem;
            flex-shrink: 0;
            background-color: #fef3c7;
            color: #b45309;
        }
        .lpj-checklist-icon-box.is-can-submit {
            background-color: #d1fae5;
            color: #047857;
        }

        :is(.dark .lpj-checklist-icon-box) {
            background-color: rgba(120, 53, 15, 0.5);
            color: #fcd34d;
        }
        :is(.dark .lpj-checklist-icon-box.is-can-submit) {
            background-color: rgba(6, 78, 59, 0.5);
            color: #6ee7b7;
        }

        .lpj-checklist-icon-svg {
            width: 1.5rem;
            height: 1.5rem;
            display: block;
        }

        .lpj-checklist-body {
            flex: 1 1 0%;
            min-width: 0;
        }

        .lpj-checklist-title-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 0.25rem;
        }

        .lpj-checklist-title {
            font-size: 1rem;
            line-height: 1.5rem;
            font-weight: 600;
            margin: 0;
            color: #78350f;
        }
        .lpj-checklist-title.is-can-submit {
            color: #064e3b;
        }

        :is(.dark .lpj-checklist-title) {
            color: #fde68a;
        }
        :is(.dark .lpj-checklist-title.is-can-submit) {
            color: #a7f3d0;
        }

        .lpj-checklist-badge {
            padding: 0.125rem 0.625rem;
            font-size: 0.75rem;
            line-height: 1rem;
            font-weight: 600;
            border-radius: 9999px;
            background-color: rgba(253, 230, 138, 0.8);
            color: #92400e;
        }
        .lpj-checklist-badge.is-can-submit {
            background-color: rgba(167, 243, 208, 0.8);
            color: #065f46;
        }

        :is(.dark .lpj-checklist-badge) {
            background-color: #78350f;
            color: #fde68a;
        }
        :is(.dark .lpj-checklist-badge.is-can-submit) {
            background-color: #064e3b;
            color: #a7f3d0;
        }

        .lpj-checklist-description {
            font-size: 0.875rem;
            line-height: 1.25rem;
            margin-top: 0;
            margin-bottom: 0.75rem;
            color: #b45309;
        }
        .lpj-checklist-description.is-can-submit {
            color: #047857;
        }

        :is(.dark .lpj-checklist-description) {
            color: #fcd34d;
        }
        :is(.dark .lpj-checklist-description.is-can-submit) {
            color: #6ee7b7;
        }

        .lpj-checklist-items {
            display: flex;
            flex-direction: column;
            gap: 0.625rem;
        }

        .lpj-checklist-item {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.625rem;
            border-radius: 0.5rem;
            border: 1px solid #fde68a;
            font-size: 0.875rem;
            line-height: 1.25rem;
            transition: all 0.15s ease-in-out;
            background-color: rgba(255, 255, 255, 0.8);
            color: #111827;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        }
        .lpj-checklist-item.is-done {
            background-color: rgba(255, 255, 255, 0.7);
            border-color: rgba(167, 243, 208, 0.7);
            color: #1f2937;
            box-shadow: none;
        }

        :is(.dark .lpj-checklist-item) {
            background-color: rgba(17, 24, 39, 0.6);
            border-color: rgba(154, 52, 18, 0.6);
            color: #f9fafb;
        }
        :is(.dark .lpj-checklist-item.is-done) {
            background-color: rgba(17, 24, 39, 0.4);
            border-color: rgba(6, 78, 59, 0.4);
            color: #e5e7eb;
        }

        .lpj-checklist-status-icon-wrapper {
            margin-top: 0.125rem;
            flex-shrink: 0;
        }

        .lpj-checklist-status-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.25rem;
            height: 1.25rem;
            border-radius: 9999px;
            background-color: #ffe4e6;
            color: #e11d48;
        }
        .lpj-checklist-status-badge.is-done {
            background-color: #d1fae5;
            color: #059669;
        }

        :is(.dark .lpj-checklist-status-badge) {
            background-color: rgba(136, 19, 55, 0.6);
            color: #fb7185;
        }
        :is(.dark .lpj-checklist-status-badge.is-done) {
            background-color: rgba(6, 78, 59, 0.6);
            color: #34d399;
        }

        .lpj-checklist-item-content {
            flex: 1 1 0%;
            min-width: 0;
        }

        .lpj-checklist-item-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .lpj-checklist-item-label {
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #6b7280;
        }

        :is(.dark .lpj-checklist-item-label) {
            color: #9ca3af;
        }

        .lpj-checklist-action-link {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.75rem;
            font-weight: 600;
            color: #b45309;
            text-decoration: underline;
            transition: color 0.15s ease-in-out;
        }
        .lpj-checklist-action-link:hover {
            color: #78350f;
        }

        :is(.dark .lpj-checklist-action-link) {
            color: #fbbf24;
        }
        :is(.dark .lpj-checklist-action-link:hover) {
            color: #fde68a;
        }

        .lpj-checklist-item-message {
            font-size: 0.875rem;
            margin-top: 0.125rem;
            margin-bottom: 0;
            line-height: 1.375;
            color: #881337;
            font-weight: 500;
        }
        .lpj-checklist-item-message.is-done {
            color: #4b5563;
            font-weight: 400;
        }

        :is(.dark .lpj-checklist-item-message) {
            color: #fecdd3;
        }
        :is(.dark .lpj-checklist-item-message.is-done) {
            color: #d1d5db;
        }
    </style>

    @if($isRejected)
        <div class="lpj-rejection-banner">
            <div class="lpj-rejection-icon-box">
                <svg style="width: 1.5rem; height: 1.5rem; display: block;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="lpj-rejection-body">
                <div class="lpj-rejection-badge-row">
                    <span class="lpj-rejection-badge">
                        ⚠️ LPJ Ditolak (Perlu Perbaikan)
                    </span>
                    @if($getRecord()->approvalLpj?->updated_at)
                        <span class="lpj-rejection-date">
                            Ditolak pada: {{ $getRecord()->approvalLpj->updated_at->translatedFormat('d F Y H:i') }}
                        </span>
                    @endif
                </div>
                <h4 class="lpj-rejection-title">
                    Status: {{ $getRecord()->approvalLpj?->status_approved?->getLabel() ?? 'Ditolak' }}
                </h4>
                @if(!empty($getRecord()->approvalLpj?->catatan))
                    <div class="lpj-rejection-note-card">
                        <div class="lpj-rejection-note-label">Catatan / Alasan Penolakan:</div>
                        <div class="lpj-rejection-note-text">"{{ $getRecord()->approvalLpj->catatan }}"</div>
                    </div>
                @endif
                <div class="lpj-rejection-instruction">
                    Silakan lakukan perbaikan pada data <strong>Nota Realisasi Anggaran</strong>, <strong>Realisasi Anggaran</strong>, atau <strong>Linimasa Event</strong> di bawah ini. Setelah selesai, klik tombol <strong>"Submit Ulang LPJ Event"</strong> pada bagian kanan atas halaman ini.
                </div>
            </div>
        </div>
    @endif

    <div class="lpj-checklist-wrapper {{ $canSubmit ? 'is-can-submit' : '' }}">
        <div class="lpj-checklist-header-box">
            <div class="lpj-checklist-icon-box {{ $canSubmit ? 'is-can-submit' : '' }}">
                @if($canSubmit)
                    <svg class="lpj-checklist-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                @else
                    <svg class="lpj-checklist-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                @endif
            </div>

            <div class="lpj-checklist-body">
                <div class="lpj-checklist-title-row">
                    <h3 class="lpj-checklist-title {{ $canSubmit ? 'is-can-submit' : '' }}">
                        {{ $canSubmit ? '✅ Syarat Submit LPJ Terpenuhi' : '⚠️ Syarat Submit LPJ Belum Lengkap' }}
                    </h3>
                    <span class="lpj-checklist-badge {{ $canSubmit ? 'is-can-submit' : '' }}">
                        {{ $canSubmit ? 'Siap Submit' : 'Perlu Tindakan' }}
                    </span>
                </div>

                <p class="lpj-checklist-description {{ $canSubmit ? 'is-can-submit' : '' }}">
                    {{ $canSubmit 
                        ? 'Seluruh kegiatan linimasa dan output kunci pelaksanaan telah aktual selesai. Anda dapat menekan tombol "Submit LPJ Event" di bagian kanan atas.' 
                        : 'Sebelum dapat men-submit LPJ Event, mohon selesaikan dan pastikan poin-poin berikut telah aktual selesai:' }}
                </p>

                <div class="lpj-checklist-items">
                    @foreach($reasons as $reason)
                        <div class="lpj-checklist-item {{ $reason['status'] ? 'is-done' : '' }}">
                            <div class="lpj-checklist-status-icon-wrapper">
                                @if($reason['status'])
                                    <span class="lpj-checklist-status-badge is-done">
                                        <svg style="width: 0.875rem; height: 0.875rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                @else
                                    <span class="lpj-checklist-status-badge">
                                        <svg style="width: 0.875rem; height: 0.875rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </span>
                                @endif
                            </div>

                            <div class="lpj-checklist-item-content">
                                <div class="lpj-checklist-item-header">
                                    <span class="lpj-checklist-item-label">
                                        {{ $reason['label'] }}
                                    </span>
                                    @if(!empty($reason['action_url']))
                                        <a href="{{ $reason['action_url'] }}" class="lpj-checklist-action-link">
                                            <span>{{ $reason['action_label'] ?? 'Buka Halaman' }}</span>
                                            <svg style="width: 0.75rem; height: 0.75rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                                <p class="lpj-checklist-item-message {{ $reason['status'] ? 'is-done' : '' }}">
                                    {{ $reason['message'] }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endif
