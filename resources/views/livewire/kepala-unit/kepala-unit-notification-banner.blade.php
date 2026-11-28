<div>
@if($isVisible)
<div x-data="{ 
    openIndex: 0, 
    showBanner: false,
    init() {
        const expiry = localStorage.getItem('hideKepalaUnitBannerUntil');
        if (!expiry || new Date().getTime() > parseInt(expiry)) {
            if ({{ $this->notifications->count() }} > 0) {
                this.showBanner = true;
            }
        }
    },
    dismissTemporarily() {
        const threeDays = 3 * 24 * 60 * 60 * 1000;
        localStorage.setItem('hideKepalaUnitBannerUntil', new Date().getTime() + threeDays);
        this.showBanner = false;
    }
}" 
x-show="showBanner" 
x-transition:enter="banner-fade-enter"
x-transition:enter-start="banner-fade-start"
x-transition:enter-end="banner-fade-end"
x-transition:leave="banner-fade-leave"
x-transition:leave-start="banner-fade-end"
x-transition:leave-end="banner-fade-start"
class="banner-overlay"
style="display: none;"
>
    <style>
        .banner-overlay {
            position: fixed;
            inset: 0;
            z-index: 999999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
        }
        .banner-modal {
            position: relative;
            width: 100%;
            max-width: 680px;
            background: #ffffff;
            border-radius: 24px;
            border: 1px solid #f1f5f9;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            overflow: hidden;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            transition: all 0.3s ease;
        }
        .dark .banner-modal {
            background: #090d16;
            border-color: #1e293b;
        }
        .banner-top-gradient {
            height: 6px;
            width: 100%;
            background: linear-gradient(90deg, #6366f1, #3b82f6, #06b6d4);
        }
        .banner-header {
            padding: 24px 24px 16px 24px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
        }
        .dark .banner-header {
            border-bottom-color: #1e293b;
        }
        .banner-header-left {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .banner-icon-container {
            padding: 10px;
            background: #e0e7ff;
            border-radius: 12px;
            color: #4f46e5;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .dark .banner-icon-container {
            background: rgba(79, 70, 229, 0.15);
            color: #818cf8;
        }
        .banner-icon-svg {
            width: 24px;
            height: 24px;
        }
        .banner-title {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.2;
        }
        .dark .banner-title {
            color: #f8fafc;
        }
        .banner-subtitle {
            margin: 4px 0 0 0;
            font-size: 12px;
            color: #64748b;
        }
        .dark .banner-subtitle {
            color: #94a3b8;
        }
        .banner-close-btn {
            background: transparent;
            border: none;
            padding: 6px;
            border-radius: 8px;
            color: #94a3b8;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .banner-close-btn:hover {
            color: #475569;
            background: #f1f5f9;
        }
        .dark .banner-close-btn:hover {
            color: #e2e8f0;
            background: #1e293b;
        }
        
        .banner-body {
            padding: 20px 24px;
            max-height: 55vh;
            overflow-y: auto;
        }
        .accordion-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .accordion-item {
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.2s ease;
            background: #f8fafc;
        }
        .dark .accordion-item {
            border-color: #1e293b;
            background: #0d1527;
        }
        .accordion-item.active {
            border-color: #cbd5e1;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            background: #ffffff;
        }
        .dark .accordion-item.active {
            border-color: #334155;
            background: #0f1a36;
        }
        .accordion-trigger {
            width: 100%;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: transparent;
            border: none;
            cursor: pointer;
            text-align: left;
        }
        .accordion-title-area {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .accordion-category-badge {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 2px 8px;
            border-radius: 6px;
            align-self: flex-start;
        }
        
        /* Badges styling based on notification type */
        .badge-deactivation { background: #fee2e2; color: #ef4444; }
        .dark .badge-deactivation { background: rgba(239, 68, 68, 0.15); color: #fca5a5; }
        
        .badge-event-tambahan, .badge-proposal { background: #ffedd5; color: #f97316; }
        .dark .badge-event-tambahan, .dark .badge-proposal { background: rgba(249, 115, 22, 0.15); color: #fdbb2f; }
        
        .badge-lpj { background: #e0f2fe; color: #0284c7; }
        .dark .badge-lpj { background: rgba(2, 132, 199, 0.15); color: #7dd3fc; }
        
        .badge-honor { background: #fae8ff; color: #d946ef; }
        .dark .badge-honor { background: rgba(217, 70, 239, 0.15); color: #f5d0fe; }
        
        .badge-perencanaan { background: #dcfce7; color: #16a34a; }
        .dark .badge-perencanaan { background: rgba(22, 163, 74, 0.15); color: #86efac; }
        
        .badge-project { background: #e0e7ff; color: #4f46e5; }
        .dark .badge-project { background: rgba(79, 70, 229, 0.15); color: #a5b4fc; }

        .badge-project-report { background: #fef3c7; color: #b45309; }
        .dark .badge-project-report { background: rgba(217, 119, 6, 0.15); color: #fcd34d; }

        .badge-anggaran-tambahan { background: #fce7f3; color: #be185d; }
        .dark .badge-anggaran-tambahan { background: rgba(219, 39, 119, 0.15); color: #f9a8d4; }

        .badge-activity-approval { background: #cffafe; color: #0e7490; }
        .dark .badge-activity-approval { background: rgba(6, 182, 212, 0.15); color: #67e8f9; }

        .accordion-main-title {
            font-size: 14px;
            font-weight: 700;
            color: #1e293b;
        }
        .dark .accordion-main-title {
            color: #f1f5f9;
        }
        .accordion-chevron {
            color: #94a3b8;
            transition: transform 0.2s;
        }
        .accordion-item.active .accordion-chevron {
            transform: rotate(180deg);
        }
        .accordion-content {
            padding: 0 20px 20px 20px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .dark .accordion-content {
            border-top-color: #1e293b;
        }
        .detail-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            padding-top: 16px;
        }
        @media(max-width: 480px) {
            .detail-grid {
                grid-template-columns: 1fr;
            }
        }
        .detail-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .detail-label {
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #94a3b8;
        }
        .detail-value {
            font-size: 13px;
            font-weight: 600;
            color: #334155;
        }
        .dark .detail-value {
            color: #cbd5e1;
        }
        .detail-footer-btn-container {
            display: flex;
            justify-content: flex-end;
            margin-top: 8px;
        }
        .detail-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.2s;
            box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.2);
        }
        .detail-btn:hover {
            opacity: 0.95;
            transform: translateY(-1px);
            box-shadow: 0 6px 12px -1px rgba(79, 70, 229, 0.3);
        }

        .banner-footer {
            padding: 16px 24px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .dark .banner-footer {
            border-top-color: #1e293b;
        }
        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            user-select: none;
        }
        .checkbox-input {
            width: 16px;
            height: 16px;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            accent-color: #4f46e5;
        }
        .dark .checkbox-input {
            border-color: #475569;
        }
        .checkbox-label {
            font-size: 12px;
            color: #64748b;
            font-weight: 500;
        }
        .dark .checkbox-label {
            color: #94a3b8;
        }
        .footer-close-btn {
            padding: 8px 20px;
            background: #f1f5f9;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .footer-close-btn:hover {
            background: #e2e8f0;
            color: #1e293b;
        }
        .dark .footer-close-btn {
            background: #1e293b;
            color: #cbd5e1;
        }
        .dark .footer-close-btn:hover {
            background: #334155;
            color: #ffffff;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes scaleUp {
            from { transform: scale(0.95); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
        .banner-fade-enter {
            animation: fadeIn 0.2s ease-out forwards;
        }
        .banner-fade-leave {
            animation: fadeIn 0.2s ease-in reverse forwards;
        }
    </style>

    <div class="banner-modal" @click.away="showBanner = false">
        <div class="banner-top-gradient"></div>
        
        <div class="banner-header">
            <div class="banner-header-left">
                <div class="banner-icon-container">
                    <svg class="banner-icon-svg" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h3 class="banner-title">Persetujuan Pending Unit</h3>
                    <p class="banner-subtitle">Berikut adalah daftar {{ $this->notifications->count() }} pengajuan pending di unit Anda yang memerlukan persetujuan.</p>
                </div>
            </div>
            <button @click="showBanner = false" class="banner-close-btn">
                <svg style="width: 18px; height: 18px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="banner-body">
            <div class="accordion-list">
                @foreach($this->notifications as $index => $notif)
                    <div class="accordion-item" :class="openIndex === {{ $index }} ? 'active' : ''">
                        <button class="accordion-trigger" @click="openIndex = (openIndex === {{ $index }} ? -1 : {{ $index }})">
                            <div class="accordion-title-area">
                                <span class="accordion-category-badge badge-{{ $notif['type'] }}">
                                    {{ $notif['badge'] }}
                                </span>
                                <span class="accordion-main-title">{{ $notif['title'] }}</span>
                            </div>
                            <svg class="accordion-chevron" style="width: 18px; height: 18px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        
                        <div class="accordion-content" x-show="openIndex === {{ $index }}" x-collapse style="display: none;">
                            <div class="detail-grid">
                                <div class="detail-item">
                                    <span class="detail-label">Project / Proker</span>
                                    <span class="detail-value">{{ $notif['project_name'] }}</span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">{{ $notif['pic_label'] ?? 'PIC' }}</span>
                                    <span class="detail-value">{{ $notif['pic_name'] }}</span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Tanggal Pelaksanaan</span>
                                    <span class="detail-value">{{ $notif['date_string'] }}</span>
                                </div>
                                @if($notif['details'])
                                <div class="detail-item" style="grid-column: span 2;">
                                    <span class="detail-label">Keterangan / Detail</span>
                                    <span class="detail-value" style="font-weight: normal; font-style: italic;">{{ $notif['details'] }}</span>
                                </div>
                                @endif
                            </div>
                            
                            <div class="detail-footer-btn-container">
                                <a href="{{ $notif['url'] }}" class="detail-btn">
                                    <span>Tinjau Pengajuan</span>
                                    <svg style="width: 14px; height: 14px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="banner-footer">
            <label class="checkbox-container">
                <input type="checkbox" class="checkbox-input" @change="dismissTemporarily()">
                <span class="checkbox-label">Jangan tampilkan lagi selama 3 hari</span>
            </label>
            <button @click="showBanner = false" class="footer-close-btn">Tutup</button>
        </div>
    </div>
</div>
@endif
</div>
