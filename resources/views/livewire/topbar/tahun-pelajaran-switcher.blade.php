<div class="tahun-switcher-wrapper" x-data="{ open: false }" @click.away="open = false">
    @if ($canAccess)
        {{-- Dropdown Trigger Button --}}
        <button @click="open = !open" type="button" class="tahun-switcher-btn {{ $isOverridden ? 'is-override' : '' }}" title="{{ $isOverridden ? 'Tahun Pelajaran (Manual Override)' : 'Tahun Pelajaran Aktif' }}">
            <span class="tahun-icon">📅</span>
            <span class="tahun-label">
                {{ $currentYear?->tahun_pelajaran ?? 'Pilih Tahun' }}
            </span>
            @if ($isOverridden)
                <span class="override-pill">Custom</span>
            @endif
            <svg class="chevron-icon" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        {{-- Dropdown Menu --}}
        <div x-show="open" 
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 transform scale-95"
             x-transition:enter-end="opacity-100 transform scale-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 transform scale-100"
             x-transition:leave-end="opacity-0 transform scale-95"
             class="tahun-dropdown-panel" 
             style="display: none;">
            
            {{-- Header --}}
            <div class="dropdown-header">
                <div class="header-title">Filter Tahun Pelajaran</div>
                <div class="header-sub">Menyaring data operasional per tahun ajaran</div>
            </div>

            {{-- Reset to Active Button if Overridden --}}
            @if ($isOverridden)
                <div class="dropdown-section">
                    <button type="button" 
                            wire:click="switchYear('ACTIVE')" 
                            class="tahun-item reset-item">
                        <span class="item-icon">🔄</span>
                        <div class="item-text">
                            <div class="item-title">Kembali ke Tahun Aktif</div>
                            <div class="item-desc">Tahun resmi: {{ $activeYear?->tahun_pelajaran ?? '-' }}</div>
                        </div>
                    </button>
                </div>
                <div class="dropdown-divider"></div>
            @endif

            {{-- List of Years --}}
            <div class="dropdown-section">
                @foreach ($years as $year)
                    @php
                        $isSelected = $currentYear && $currentYear->id === $year->id;
                        $isOfficialActive = $year->is_active;
                    @endphp
                    <button type="button" 
                            wire:click="switchYear({{ $year->id }})" 
                            class="tahun-item {{ $isSelected ? 'active-item' : '' }}">
                        <span class="item-icon">{{ $isOfficialActive ? '⭐' : '📁' }}</span>
                        <div class="item-text">
                            <div class="item-title">
                                {{ $year->tahun_pelajaran }}
                                @if ($isOfficialActive)
                                    <span class="active-badge">Aktif</span>
                                @endif
                            </div>
                            <div class="item-desc">
                                {{ $isOfficialActive ? 'Tahun Ajaran Resmi Berjalan' : 'Arsip / Data Tahun Lain' }}
                            </div>
                        </div>
                        @if ($isSelected)
                            <span class="check-mark">✓</span>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    <style>
        .tahun-switcher-wrapper {
            position: relative;
            display: inline-flex;
            align-items: center;
            font-family: inherit;
            z-index: 49;
        }

        .tahun-switcher-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(59, 130, 246, 0.12);
            color: #2563eb;
            border: 1px solid rgba(59, 130, 246, 0.3);
            border-radius: 9999px;
            padding: 4px 12px;
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .tahun-switcher-btn:hover {
            background: rgba(59, 130, 246, 0.2);
            border-color: #2563eb;
        }

        .tahun-switcher-btn.is-override {
            background: rgba(234, 88, 12, 0.12);
            color: #c2410c;
            border-color: rgba(234, 88, 12, 0.35);
        }

        .tahun-switcher-btn.is-override:hover {
            background: rgba(234, 88, 12, 0.2);
            border-color: #ea580c;
        }

        .override-pill {
            background: #ea580c;
            color: #ffffff;
            font-size: 0.625rem;
            padding: 1px 5px;
            border-radius: 9999px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .active-badge {
            background: #10b981;
            color: #ffffff;
            font-size: 0.625rem;
            padding: 1px 5px;
            border-radius: 9999px;
            font-weight: 600;
            margin-left: 4px;
        }

        .tahun-label {
            max-width: 120px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .chevron-icon {
            width: 14px;
            height: 14px;
            transition: transform 0.2s ease;
        }

        .rotate-180 {
            transform: rotate(180deg);
        }

        .tahun-dropdown-panel {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            width: 260px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            padding: 8px;
            z-index: 999;
            max-height: 380px;
            overflow-y: auto;
        }

        .dropdown-header {
            padding: 6px 10px;
        }

        .header-title {
            font-size: 0.8125rem;
            font-weight: 700;
            color: #1f2937;
        }

        .header-sub {
            font-size: 0.6875rem;
            color: #6b7280;
        }

        .dropdown-section {
            display: flex;
            flex-direction: column;
            gap: 3px;
            margin-top: 4px;
        }

        .tahun-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 7px 10px;
            border-radius: 8px;
            border: none;
            background: transparent;
            width: 100%;
            text-align: left;
            cursor: pointer;
            transition: background 0.15s ease;
        }

        .tahun-item:hover {
            background: #f3f4f6;
        }

        .tahun-item.active-item {
            background: rgba(59, 130, 246, 0.12);
            border: 1px solid rgba(59, 130, 246, 0.3);
        }

        .tahun-item.reset-item {
            background: #fef3c7;
            border: 1px solid #fde68a;
        }

        .tahun-item.reset-item:hover {
            background: #fde68a;
        }

        .item-icon {
            font-size: 1rem;
        }

        .item-text {
            flex: 1;
            min-width: 0;
        }

        .item-title {
            font-size: 0.8125rem;
            font-weight: 600;
            color: #1f2937;
            display: flex;
            align-items: center;
        }

        .item-desc {
            font-size: 0.6875rem;
            color: #6b7280;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .check-mark {
            color: #2563eb;
            font-weight: bold;
            font-size: 0.875rem;
        }

        .dropdown-divider {
            height: 1px;
            background: #e5e7eb;
            margin: 6px 0;
        }
    </style>
</div>
