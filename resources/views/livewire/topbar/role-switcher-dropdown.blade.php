<div class="role-switcher-wrapper" x-data="{ open: false }" @click.away="open = false">
    @if ($isImpersonating)
        {{-- Banner Impersonasi Aktif --}}
        <div class="impersonate-badge" title="Sedang login sebagai user lain">
            <span class="pulse-dot-red"></span>
            <span class="badge-text">
                👤 Mode Impersonasi: <strong>{{ $user?->name }}</strong>
            </span>
            <button wire:click="stopImpersonation" class="btn-action-badge danger" title="Kembali ke akun Super Admin">
                ✕ Kembali ke {{ $impersonatorName }}
            </button>
        </div>
    @elseif ($simulatedRole)
        {{-- Banner Simulasi Role & Unit Aktif --}}
        <div class="simulation-badge" title="Mode simulasi peran & unit aktif">
            <span class="pulse-dot-orange"></span>
            <span class="badge-text">
                🧪 Simulasi: <strong>{{ \App\Models\User::getRoleLabel($simulatedRole) }}</strong>
                @if ($simulatedOrgName)
                    <span class="badge-sub-org">({{ $simulatedOrgName }})</span>
                @endif
            </span>
            <button wire:click="resetSimulation" class="btn-action-badge warning" title="Reset Mode Simulasi">
                ✕ Reset
            </button>
        </div>
    @elseif ($isMultiRole || $isSuperAdmin)
        {{-- Dropdown Trigger Button --}}
        <button @click="open = !open" type="button" class="role-switcher-btn" title="Ganti konteks peran atau mode simulasi">
            <span class="role-icon">🎭</span>
            <span class="role-label">
                @if ($activeRole && $activeRole !== 'ALL')
                    {{ \App\Models\User::getRoleLabel($activeRole) }}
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
                <div class="header-title">Konteks & Peran Pengguna</div>
                <div class="header-sub">Atur fokus kerja atau beralih simulasi hak akses</div>
            </div>

            {{-- Opsi Peran Mandiri (Model C) --}}
            <div class="dropdown-section">
                <div class="section-tag">Peran Saya</div>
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
                    @if (in_array($role, \App\Models\User::hiddenRolesFromSwitcher()))
                        @continue
                    @endif
                    <button type="button" 
                            wire:click="switchRole('{{ $role }}')" 
                            class="role-item {{ $activeRole === $role ? 'active-item' : '' }}">
                        <span class="item-icon">
                            @if (str_contains($role, 'KEPALA')) 👔
                            @elseif ($role === 'UNIT') 🏫
                            @elseif (str_contains($role, 'PIC')) 📌
                            @elseif (str_contains($role, 'KEUANGAN')) 💰
                            @elseif (str_contains($role, 'PLH') || str_contains($role, 'YAYASAN')) 🏛️
                            @elseif (str_contains($role, 'MANAJEMEN')) 🏢
                            @elseif (str_contains($role, 'PURCHASING')) 🛒
                            @elseif (str_contains($role, 'SUPER_ADMIN')) ⚡
                            @else 👤
                            @endif
                        </span>
                        <div class="item-text">
                            <div class="item-title">{{ \App\Models\User::getRoleLabel($role) }}</div>
                            <div class="item-desc">
                                @if ($role === 'PIC')
                                    Fokus pada menu dan alur tugas Project / Program Kerja
                                @elseif ($role === 'PIC_EVENT')
                                    Fokus pada menu dan alur tugas Kegiatan / Event
                                @else
                                    Fokus pada menu dan alur tugas {{ \App\Models\User::getRoleLabel($role) }}
                                @endif
                            </div>
                        </div>
                        @if ($activeRole === $role)
                            <span class="check-mark">✓</span>
                        @endif
                    </button>
                @endforeach
            </div>

            {{-- Bagian Khusus Super Admin: Simulasi Peran & Unit (Model A) --}}
            @if ($isSuperAdmin)
                <div class="dropdown-divider"></div>
                <div class="dropdown-section admin-section">
                    <div class="section-tag admin-tag">🧪 Mode Simulasi Peran & Unit</div>
                    
                    {{-- Unit Picker untuk Simulasi --}}
                    <div class="sim-unit-box">
                        <label class="sim-unit-label">Filter Unit Simulasi:</label>
                        <select wire:model.live="selectedSimulatedOrgId" class="sim-unit-select">
                            <option value="">-- Semua / Unit Bawaan --</option>
                            @foreach ($organizations as $org)
                                <option value="{{ $org->id }}">{{ $org->nama_organization }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Role Chips --}}
                    <div class="admin-quick-grid">
                        @foreach (['KEPALA_UNIT', 'UNIT', 'PLH', 'KEUANGAN', 'MANAJEMEN', 'YAYASAN', 'PENGURUS_YAYASAN', 'PURCHASING', 'PIC', 'PIC_EVENT'] as $sRole)
                            <button type="button" wire:click="simulateRole('{{ $sRole }}')" class="btn-simulate-chip" title="Simulasi {{ \App\Models\User::getRoleLabel($sRole) }}">
                                {{ \App\Models\User::getRoleLabel($sRole) }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Bagian Khusus Super Admin: Quick Impersonation --}}
                <div class="dropdown-divider"></div>
                <div class="dropdown-section admin-section">
                    <div class="section-tag admin-tag">👤 Impersonasi Pengguna Cepat</div>
                    
                    <div class="impersonate-search-box">
                        <input type="text" 
                               wire:model.live.debounce.300ms="searchUser" 
                               placeholder="Ketik min. 2 huruf nama/email..." 
                               class="impersonate-search-input" />
                    </div>

                    @if ($searchedUsers->isNotEmpty())
                        <div class="searched-users-list">
                            @foreach ($searchedUsers as $sUser)
                                <div class="searched-user-row">
                                    <div class="user-info">
                                        <div class="user-name">{{ $sUser->name }}</div>
                                        <div class="user-sub">
                                            {{ $sUser->email }}
                                            @if ($sUser->organizations->isNotEmpty())
                                                • {{ $sUser->organizations->pluck('nama_organization')->join(', ') }}
                                            @endif
                                        </div>
                                    </div>
                                    <button type="button" 
                                            wire:click="impersonateUser({{ $sUser->id }})" 
                                            class="btn-quick-login" 
                                            title="Login sebagai {{ $sUser->name }}">
                                        Masuk ➔
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @elseif (strlen(trim($searchUser)) >= 2)
                        <div class="search-empty-note">Tidak ada pengguna ditemukan.</div>
                    @endif
                </div>
            @endif
        </div>
    @endif

    <style>
        :root {
            --rs-bg-panel: #ffffff;
            --rs-bg-hover: #f3f4f6;
            --rs-border: #e5e7eb;
            --rs-text-primary: #1f2937;
            --rs-text-secondary: #6b7280;
            --rs-amber-bg: rgba(245, 158, 11, 0.12);
            --rs-amber-border: rgba(245, 158, 11, 0.35);
            --rs-amber-text: #d97706;
            --rs-red-bg: #fee2e2;
            --rs-red-border: #fca5a5;
            --rs-red-text: #991b1b;
            --rs-input-bg: #f9fafb;
        }

        .dark, [data-theme="dark"], html.dark {
            --rs-bg-panel: #1f2937;
            --rs-bg-hover: #374151;
            --rs-border: #4b5563;
            --rs-text-primary: #f9fafb;
            --rs-text-secondary: #9ca3af;
            --rs-amber-bg: rgba(245, 158, 11, 0.2);
            --rs-amber-border: rgba(245, 158, 11, 0.5);
            --rs-amber-text: #fbbf24;
            --rs-red-bg: rgba(239, 68, 68, 0.2);
            --rs-red-border: rgba(239, 68, 68, 0.5);
            --rs-red-text: #fca5a5;
            --rs-input-bg: #111827;
        }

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
            background: var(--rs-amber-bg);
            color: var(--rs-amber-text);
            border: 1px solid var(--rs-amber-border);
            border-radius: 9999px;
            padding: 5px 13px;
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .role-switcher-btn:hover {
            background: rgba(245, 158, 11, 0.25);
            border-color: var(--rs-amber-text);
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
            width: 320px;
            max-height: 82vh;
            overflow-y: auto;
            background: var(--rs-bg-panel);
            border: 1px solid var(--rs-border);
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            padding: 10px;
            z-index: 999;
        }

        .dropdown-header {
            padding: 4px 8px 8px;
        }

        .header-title {
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--rs-text-primary);
        }

        .header-sub {
            font-size: 0.6875rem;
            color: var(--rs-text-secondary);
        }

        .dropdown-section {
            display: flex;
            flex-direction: column;
            gap: 4px;
            margin-top: 4px;
        }

        .section-tag {
            font-size: 0.6875rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--rs-text-secondary);
            padding: 4px 8px;
        }

        .admin-tag {
            color: #d97706;
        }

        .role-item {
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

        .role-item:hover {
            background: var(--rs-bg-hover);
        }

        .role-item.active-item {
            background: var(--rs-amber-bg);
            border: 1px solid var(--rs-amber-border);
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
            color: var(--rs-text-primary);
        }

        .item-desc {
            font-size: 0.6875rem;
            color: var(--rs-text-secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .check-mark {
            color: var(--rs-amber-text);
            font-weight: bold;
            font-size: 0.875rem;
        }

        .dropdown-divider {
            height: 1px;
            background: var(--rs-border);
            margin: 8px 0;
        }

        .sim-unit-box {
            padding: 4px 8px;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .sim-unit-label {
            font-size: 0.6875rem;
            font-weight: 600;
            color: var(--rs-text-secondary);
        }

        .sim-unit-select {
            width: 100%;
            font-size: 0.75rem;
            padding: 5px 8px;
            border-radius: 6px;
            border: 1px solid var(--rs-border);
            background: var(--rs-input-bg);
            color: var(--rs-text-primary);
            outline: none;
        }

        .sim-unit-select:focus {
            border-color: #f59e0b;
        }

        .admin-quick-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 5px;
            padding: 4px 8px;
        }

        .btn-simulate-chip {
            font-size: 0.6875rem;
            font-weight: 600;
            padding: 5px 8px;
            border-radius: 6px;
            border: 1px solid var(--rs-border);
            background: var(--rs-input-bg);
            color: var(--rs-text-primary);
            cursor: pointer;
            text-align: center;
            transition: all 0.15s ease;
        }

        .btn-simulate-chip:hover {
            background: var(--rs-amber-bg);
            border-color: #f59e0b;
            color: var(--rs-amber-text);
        }

        .impersonate-search-box {
            padding: 4px 8px;
        }

        .impersonate-search-input {
            width: 100%;
            font-size: 0.75rem;
            padding: 6px 10px;
            border-radius: 6px;
            border: 1px solid var(--rs-border);
            background: var(--rs-input-bg);
            color: var(--rs-text-primary);
            outline: none;
            box-sizing: border-box;
        }

        .impersonate-search-input:focus {
            border-color: #3b82f6;
        }

        .searched-users-list {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 4px 8px;
            max-height: 180px;
            overflow-y: auto;
        }

        .searched-user-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 6px 8px;
            border-radius: 6px;
            background: var(--rs-bg-hover);
        }

        .user-info {
            flex: 1;
            min-width: 0;
        }

        .user-name {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--rs-text-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .user-sub {
            font-size: 0.625rem;
            color: var(--rs-text-secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .btn-quick-login {
            font-size: 0.6875rem;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 4px;
            border: none;
            background: #2563eb;
            color: #ffffff;
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.15s ease;
        }

        .btn-quick-login:hover {
            background: #1d4ed8;
        }

        .search-empty-note {
            font-size: 0.6875rem;
            color: var(--rs-text-secondary);
            padding: 6px 8px;
            text-align: center;
            font-style: italic;
        }

        /* Impersonation & Simulation Badges */
        .impersonate-badge, .simulation-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 12px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .impersonate-badge {
            background: var(--rs-red-bg);
            color: var(--rs-red-text);
            border: 1px solid var(--rs-red-border);
        }

        .simulation-badge {
            background: var(--rs-amber-bg);
            color: var(--rs-amber-text);
            border: 1px solid var(--rs-amber-border);
        }

        .badge-sub-org {
            font-weight: normal;
            opacity: 0.9;
        }

        .btn-action-badge {
            border: 1px solid rgba(0,0,0,0.15);
            border-radius: 9999px;
            padding: 2px 8px;
            font-size: 0.6875rem;
            font-weight: 700;
            cursor: pointer;
            background: var(--rs-bg-panel);
            color: inherit;
            transition: opacity 0.15s ease;
        }

        .btn-action-badge:hover {
            opacity: 0.85;
        }

        .pulse-dot-red {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #dc2626;
            box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.7);
            animation: pulse-red 1.5s infinite;
        }

        .pulse-dot-orange {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #ea580c;
            box-shadow: 0 0 0 0 rgba(234, 88, 12, 0.7);
            animation: pulse-orange 1.5s infinite;
        }

        @keyframes pulse-red {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(220, 38, 38, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
        }

        @keyframes pulse-orange {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(234, 88, 12, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(234, 88, 12, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(234, 88, 12, 0); }
        }
    </style>
</div>

