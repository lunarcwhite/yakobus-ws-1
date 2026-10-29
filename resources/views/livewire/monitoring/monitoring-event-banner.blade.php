<div>
@if($isVisible)
<div x-data="{ 
    openIndex: 0, 
    showBanner: false,
    init() {
        const expiry = localStorage.getItem('hideMonitoringBannerUntil');
        if (!expiry || new Date().getTime() > parseInt(expiry)) {
            if ({{ $this->events->count() }} > 0) {
                this.showBanner = true;
            }
        }
    },
    dismissTemporarily() {
        const threeDays = 3 * 24 * 60 * 60 * 1000;
        localStorage.setItem('hideMonitoringBannerUntil', new Date().getTime() + threeDays);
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
        /* Modern Premium Vanilla CSS for Isolated Modal Styling */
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
            max-width: 640px;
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
            background: linear-gradient(90deg, #f59e0b, #f97316, #ef4444);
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
            background: #fffbeb;
            border-radius: 12px;
            color: #d97706;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .dark .banner-icon-container {
            background: rgba(217, 119, 6, 0.15);
            color: #fbbf24;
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
        
        /* Accordion Styling */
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
            background: #f8fafc;
            transition: all 0.2s ease;
        }
        .dark .accordion-item {
            border-color: #1e293b;
            background: rgba(30, 41, 59, 0.2);
        }
        .accordion-header {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px;
            background: transparent;
            border: none;
            cursor: pointer;
            text-align: left;
        }
        .accordion-header:hover {
            background: #f1f5f9;
        }
        .dark .accordion-header:hover {
            background: rgba(30, 41, 59, 0.4);
        }
        .project-tag {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: #d97706;
            letter-spacing: 0.05em;
            display: block;
        }
        .dark .project-tag {
            color: #fbbf24;
        }
        .event-title {
            margin: 4px 0 0 0;
            font-size: 14px;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.3;
        }
        .dark .event-title {
            color: #f1f5f9;
        }
        .event-subtitle {
            font-size: 11px;
            font-weight: 400;
            color: #64748b;
            display: block;
            margin-top: 2px;
        }
        .dark .event-subtitle {
            color: #94a3b8;
        }
        .accordion-header-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }
        
        /* Badges */
        .custom-badge {
            font-size: 11px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 9999px;
            display: inline-block;
            line-height: 1.2;
        }
        
        /* Color Mapping */
        .badge-red { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .dark .badge-red { background: rgba(153, 27, 27, 0.2); color: #fca5a5; border-color: rgba(239, 68, 68, 0.3); }
        .badge-amber { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .dark .badge-amber { background: rgba(146, 64, 14, 0.2); color: #fcd34d; border-color: rgba(245, 158, 11, 0.3); }
        .badge-emerald { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .dark .badge-emerald { background: rgba(6, 95, 70, 0.2); color: #6ee7b7; border-color: rgba(16, 185, 129, 0.3); }
        .badge-blue { background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; }
        .dark .badge-blue { background: rgba(30, 64, 175, 0.2); color: #93c5fd; border-color: rgba(59, 130, 246, 0.3); }
        .badge-slate { background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0; }
        .dark .badge-slate { background: rgba(51, 65, 85, 0.2); color: #cbd5e1; border-color: rgba(100, 116, 139, 0.3); }
        
        .arrow-svg {
            width: 18px;
            height: 18px;
            color: #94a3b8;
            transition: transform 0.2s ease;
        }
        .rotated {
            transform: rotate(180deg);
        }
        
        /* Accordion Body */
        .accordion-body {
            border-top: 1px solid #e2e8f0;
            background: #ffffff;
            padding: 16px;
        }
        .dark .accordion-body {
            border-top-color: #1e293b;
            background: rgba(15, 23, 42, 0.4);
        }
        .details-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
        }
        @media (min-width: 640px) {
            .details-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        .details-col-left {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .details-col-right {
            border-top: 1px dashed #e2e8f0;
            padding-top: 14px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        @media (min-width: 640px) {
            .details-col-right {
                border-top: none;
                border-left: 1px dashed #e2e8f0;
                padding-top: 0;
                padding-left: 16px;
            }
        }
        .dark .details-col-right {
            border-color: #1e293b;
        }
        
        .detail-item-title {
            font-size: 11px;
            font-weight: 500;
            color: #94a3b8;
            margin: 0;
            text-transform: uppercase;
        }
        .detail-item-value {
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin: 2px 0 0 0;
        }
        .dark .detail-item-value {
            color: #e2e8f0;
        }
        .unfinished-tasks-list {
            margin: 4px 0 0 0;
            padding-left: 16px;
            font-size: 13px;
            color: #475569;
        }
        .dark .unfinished-tasks-list {
            color: #cbd5e1;
        }
        .unfinished-tasks-list li {
            margin-bottom: 4px;
        }
        .tasks-empty {
            font-size: 12px;
            color: #94a3b8;
            font-style: italic;
        }
        
        .accordion-body-footer {
            margin-top: 16px;
            padding-top: 12px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            justify-content: flex-end;
        }
        .dark .accordion-body-footer {
            border-top-color: #1e293b;
        }
        
        /* Action Button styling */
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            background: #d97706;
            color: #ffffff;
            font-size: 12px;
            font-weight: 600;
            border-radius: 8px;
            text-decoration: none;
            transition: background 0.2s;
            border: none;
            cursor: pointer;
            line-height: 1.2;
        }
        .btn-action:hover {
            background: #b45309;
            text-decoration: none;
            color: #ffffff;
        }
        .btn-action-icon {
            width: 14px;
            height: 14px;
        }
        
        /* Modal Footer */
        .banner-footer {
            padding: 16px 24px;
            background: #f8fafc;
            border-top: 1px solid #f1f5f9;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        @media (min-width: 480px) {
            .banner-footer {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }
        }
        .dark .banner-footer {
            background: rgba(15, 23, 42, 0.4);
            border-top-color: #1e293b;
        }
        
        /* Checkbox Styling */
        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            background: transparent;
            border: none;
            padding: 0;
        }
        .custom-checkbox {
            width: 16px;
            height: 16px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }
        .dark .custom-checkbox {
            background: #1e293b;
            border-color: #475569;
        }
        .checkbox-container:hover .custom-checkbox {
            border-color: #d97706;
        }
        .check-svg {
            width: 10px;
            height: 10px;
            color: #d97706;
            display: none;
        }
        .checkbox-container:hover .check-svg {
            display: block;
        }
        .checkbox-label {
            font-size: 12px;
            font-weight: 500;
            color: #64748b;
            transition: color 0.2s;
        }
        .checkbox-container:hover .checkbox-label {
            color: #334155;
        }
        .dark .checkbox-container:hover .checkbox-label {
            color: #e2e8f0;
        }
        
        /* Close Button Styling */
        .btn-close {
            padding: 8px 16px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            color: #334155;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-close:hover {
            background: #f8fafc;
            border-color: #94a3b8;
        }
        .dark .btn-close {
            background: #1e293b;
            border-color: #475569;
            color: #cbd5e1;
        }
        .dark .btn-close:hover {
            background: #334155;
            border-color: #64748b;
        }
        
        /* Modal Transitions */
        .banner-fade-enter {
            transition: opacity 0.3s ease-out;
        }
        .banner-fade-start {
            opacity: 0;
        }
        .banner-fade-end {
            opacity: 1;
        }
        .banner-fade-leave {
            transition: opacity 0.2s ease-in;
        }
    </style>

    <!-- Modal Container -->
    <div 
        class="banner-modal"
        x-show="showBanner"
        x-transition:enter="transition ease-out duration-300 transform"
        x-transition:enter-start="opacity-0 scale-95 translate-y-4"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-200 transform"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-4"
    >
        <div class="banner-top-gradient"></div>

        <!-- Header -->
        <div class="banner-header">
            <div class="banner-header-left">
                <div class="banner-icon-container">
                    <svg class="banner-icon-svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.03 0 1.9.693 2.166 1.638m-7.377 12.408.097-1.067a1.5 1.5 0 0 1 .44-1.07l4.733-4.733m0 0-2.247-2.247m2.247 2.247a1.5 1.5 0 0 1 2.12 2.12l-4.733 4.73a1.5 1.5 0 0 1-1.07.44l-1.068.097c-.247.023-.47-.197-.448-.444Z" />
                    </svg>
                </div>
                <div>
                    <h3 class="banner-title">Pemantauan Event Berjalan</h3>
                    <p class="banner-subtitle">Berikut adalah daftar 3 event terdekat Anda yang perlu dipantau.</p>
                </div>
            </div>
            <button @click="showBanner = false" class="banner-close-btn">
                <svg style="width: 20px; height: 20px;" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Content (Accordion List) -->
        <div class="banner-body">
            <div class="accordion-list">
                @foreach ($this->events as $index => $event)
                    @php
                        $fase = $this->getFaseBerjalan($event);
                        $faseColor = $this->getFaseColor($fase);
                        $status = $this->getStatusEvent($event);
                        $statusColor = $this->getStatusColor($status);
                        
                        $badgeFaseClasses = match($faseColor) {
                            'danger' => 'badge-red',
                            'warning' => 'badge-amber',
                            'success' => 'badge-emerald',
                            'info' => 'badge-blue',
                            default => 'badge-slate',
                        };

                        $badgeStatusClasses = match($statusColor) {
                            'danger' => 'badge-red',
                            'warning' => 'badge-amber',
                            'success' => 'badge-emerald',
                            'info' => 'badge-blue',
                            default => 'badge-slate',
                        };

                        $incompleteTasks = $event->linimasaProgramKerja()
                            ->where(function ($query) {
                                $query->where('status', '!=', 1)
                                    ->orWhereNull('status');
                            })
                            ->pluck('kegiatan')
                            ->unique()
                            ->take(3)
                            ->toArray();
                    @endphp
                    
                    <div class="accordion-item">
                        <!-- Accordion Header -->
                        <button 
                            @click="openIndex = (openIndex === {{ $index }} ? null : {{ $index }})" 
                            class="accordion-header"
                        >
                            <div style="flex: 1; padding-right: 16px;">
                                <span class="project-tag">
                                    {{ $event->tanggalPelaksanaanKegiatan?->programKerja?->nama_program_kerja }}
                                </span>
                                <h4 class="event-title">
                                    {{ $event->tanggalPelaksanaanKegiatan?->nama_kegiatan }}
                                    @if($event->nama_sub_kegiatan)
                                        <span class="event-subtitle">{{ $event->nama_sub_kegiatan }}</span>
                                    @endif
                                </h4>
                            </div>
                            <div class="accordion-header-right">
                                <span class="custom-badge {{ $badgeFaseClasses }}">
                                    {{ $fase }}
                                </span>
                                <svg 
                                    class="arrow-svg" 
                                    :class="{ 'rotated': openIndex === {{ $index }} }"
                                    fill="none" 
                                    viewBox="0 0 24 24" 
                                    stroke-width="2.5" 
                                    stroke="currentColor"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </div>
                        </button>

                        <!-- Accordion Body -->
                        <div x-show="openIndex === {{ $index }}" class="accordion-body" style="display: none;">
                            <div class="details-grid">
                                <!-- Left Details -->
                                <div class="details-col-left">
                                    <div>
                                        <p class="detail-item-title">PIC</p>
                                        <p class="detail-item-value">{{ $this->getPic($event) }}</p>
                                    </div>
                                    <div>
                                        <p class="detail-item-title">Tanggal Pelaksanaan</p>
                                        <p class="detail-item-value">{{ $this->getTanggalPelaksanaan($event) }}</p>
                                    </div>
                                    <div>
                                        <p class="detail-item-title" style="margin-bottom: 4px;">Status Event</p>
                                        <span class="custom-badge {{ $badgeStatusClasses }}">
                                            {{ $status }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Right Details (Incomplete Tasks) -->
                                <div class="details-col-right">
                                    <p class="detail-item-title">Kegiatan Belum Selesai</p>
                                    @if (count($incompleteTasks) > 0)
                                        <ul class="unfinished-tasks-list">
                                            @foreach ($incompleteTasks as $task)
                                                <li>{{ $task }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <span class="tasks-empty">Semua kegiatan selesai</span>
                                    @endif
                                </div>
                            </div>

                            <!-- Action Button -->
                            <div class="accordion-body-footer">
                                <a href="{{ $this->getUrl($event) }}" class="btn-action">
                                    <span>Lihat Detail</span>
                                    <svg class="btn-action-icon" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Footer -->
        <div class="banner-footer">
            <button @click="dismissTemporarily()" class="checkbox-container">
                <div class="custom-checkbox">
                    <svg class="check-svg" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                    </svg>
                </div>
                <span class="checkbox-label">Jangan tampilkan lagi selama 3 hari</span>
            </button>
            <div style="display: flex; justify-content: flex-end;">
                <button @click="showBanner = false" class="btn-close">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endif
</div>
