<div class="role-switcher-wrapper" x-data="{ open: false }" @click.away="open = false">
    @if ($isImpersonating)
        {{-- Banner Impersonasi Aktif --}}
        <div class="impersonate-badge" title="Sedang login sebagai user lain">
            <span class="pulse-dot"></span>
            <span>👤 Mode Impersonasi: <strong>{{ $user?->name }}</strong></span>
            <button wire:click="stopImpersonation" class="btn-stop-impersonate" title="Kembali ke akun Super Admin">
                ✕ Kembali ke {{ $impersonatorName }}
            </button>
        </div>
    @elseif ($simulatedRole)
        {{-- Banner Simulasi Role Aktif --}}
        <div class="simulation-badge" title="Mode simulasi peran aktif">
            <span class="pulse-dot-orange"></span>
            <span>🧪 Simulasi: <strong>{{ $simulatedRole }}</strong></span>
            <button wire:click="resetSimulation" class="btn-stop-impersonate" title="Reset Simulasi">
                ✕ Reset
            </button>
        </div>
    @elseif ($isMultiRole || $isSuperAdmin)
        {{-- Dropdown Trigger Button --}}
        <button @click="open = !open" type="button" class="role-switcher-btn">
            <span class="role-icon">🎭</span>
            <span class="role-label">
                @if ($activeRole && $activeRole !== 'ALL')
                    {{ $activeRole }}
                @else
                    Semua Peran
                @endif
            </span>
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
             class="role-dropdown-panel" 
             style="display: none;">
            
            {{-- Header --}}
            <div class="dropdown-header">
                <div class="header-title">Ganti Peran Aktif</div>
                <div class="header-sub">Pilih konteks kerja Anda di aplikasi WS1</div>
            </div>

            {{-- Opsi Peran Mandiri (Model C) --}}
            <div class="dropdown-section">
                <button type="button" 
                        wire:click="switchRole('ALL')" 
                        class="role-item {{ (!$activeRole || $activeRole === 'ALL') ? 'active-item' : '' }}">
                    <span class="item-icon">🌐</span>
                    <div class="item-text">
                        <div class="item-title">Semua Peran (Gabungan)</div>
                        <div class="item-desc">Akses penuh sesuai seluruh role yang Anda miliki</div>
                    </div>
                    @if (!$activeRole || $activeRole === 'ALL')
                        <span class="check-mark">✓</span>
                    @endif
                </button>

                @foreach ($availableRoles as $role)
                    <button type="button" 
                            wire:click="switchRole('{{ $role }}')" 
                            class="role-item {{ $activeRole === $role ? 'active-item' : '' }}">
                        <span class="item-icon">
                            @if (str_contains($role, 'KEPALA')) 👔
                            @elseif (str_contains($role, 'PIC')) 📌
                            @elseif (str_contains($role, 'KEUANGAN')) 💰
                            @elseif (str_contains($role, 'PLH')) 🏛️
                            @else 👤
                            @endif
                        </span>
                        <div class="item-text">
                            <div class="item-title">{{ $role }}</div>
                            <div class="item-desc">Fokus pada menu dan alur tugas {{ $role }}</div>
                        </div>
                        @if ($activeRole === $role)
                            <span class="check-mark">✓</span>
                        @endif
                    </button>
                @endforeach
            </div>

            {{-- Bagian Khusus Super Admin: Simulasi Peran (Model A) --}}
            @if ($isSuperAdmin)
                <div class="dropdown-divider"></div>
                <div class="dropdown-header admin-header">
                    <div class="header-title">🧪 Mode Simulasi Super Admin</div>
                    <div class="header-sub">Lihat UI & akses dari kacamata role lain</div>
                </div>

                <div class="dropdown-section">
                    <div class="admin-quick-grid">
                        @foreach (['KEPALA_UNIT', 'PLH', 'KEUANGAN', 'YAYASAN', 'PURCHASING', 'PIC'] as $sRole)
                            <button type="button" wire:click="simulateRole('{{ $sRole }}')" class="btn-simulate-chip">
                                {{ $sRole }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    <style>
        .role-switcher-wrapper {
            position: relative;
            display: inline-flex;
            align-items: center;
            font-family: inherit;
            z-index: 50;
        }

        .role-switcher-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(245, 158, 11, 0.12);
            color: #d97706;
            border: 1px solid rgba(245, 158, 11, 0.3);
            border-radius: 9999px;
            padding: 4px 12px;
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .role-switcher-btn:hover {
            background: rgba(245, 158, 11, 0.2);
            border-color: #d97706;
        }

        .role-label {
            max-width: 140px;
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

        .role-dropdown-panel {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            width: 280px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            padding: 8px;
            z-index: 999;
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
            gap: 4px;
            margin-top: 4px;
        }

        .role-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 10px;
            border-radius: 8px;
            border: none;
            background: transparent;
            width: 100%;
            text-align: left;
            cursor: pointer;
            transition: background 0.15s ease;
        }

        .role-item:hover {
            background: #f3f4f6;
        }

        .role-item.active-item {
            background: rgba(245, 158, 11, 0.12);
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .item-icon {
            font-size: 1.125rem;
        }

        .item-text {
            flex: 1;
            min-width: 0;
        }

        .item-title {
            font-size: 0.8125rem;
            font-weight: 600;
            color: #1f2937;
        }

        .item-desc {
            font-size: 0.6875rem;
            color: #6b7280;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .check-mark {
            color: #d97706;
            font-weight: bold;
            font-size: 0.875rem;
        }

        .dropdown-divider {
            height: 1px;
            background: #e5e7eb;
            margin: 6px 0;
        }

        .admin-header {
            background: #fef3c7;
            border-radius: 6px;
            padding: 6px 8px;
        }

        .admin-quick-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 4px;
            margin-top: 6px;
        }

        .btn-simulate-chip {
            font-size: 0.6875rem;
            font-weight: 600;
            padding: 4px 6px;
            border-radius: 6px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #374151;
            cursor: pointer;
            text-align: center;
            transition: all 0.15s ease;
        }

        .btn-simulate-chip:hover {
            background: #fef3c7;
            border-color: #f59e0b;
            color: #b45309;
        }

        /* Impersonation & Simulation Badges */
        .impersonate-badge, .simulation-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .impersonate-badge {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #f87171;
        }

        .simulation-badge {
            background: #ffedd5;
            color: #9a3412;
            border: 1px solid #fb923c;
        }

        .btn-stop-impersonate {
            background: #ffffff;
            border: 1px solid rgba(0,0,0,0.15);
            border-radius: 9999px;
            padding: 2px 8px;
            font-size: 0.6875rem;
            font-weight: bold;
            cursor: pointer;
            color: inherit;
        }

        .pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #dc2626;
            box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.7);
            animation: pulse 1.5s infinite;
        }

        .pulse-dot-orange {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #ea580c;
            box-shadow: 0 0 0 0 rgba(234, 88, 12, 0.7);
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(220, 38, 38, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
        }
    </style>
</div>
