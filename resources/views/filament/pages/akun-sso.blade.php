<div class="sso-status-page">
    <style>
        .sso-status-page {
            --sso-bg-card: #ffffff;
            --sso-bg-soft: #fffbeb;
            --sso-bg-inset: #f9fafb;
            --sso-border: #e5e7eb;
            --sso-border-strong: #d1d5db;
            --sso-text-main: #111827;
            --sso-text-muted: #6b7280;
            --sso-accent: #b45309;
            --sso-accent-strong: #92400e;
            --sso-accent-soft: #fef3c7;
            --sso-ok-bg: #dcfce7;
            --sso-ok-ring: #86efac;
            --sso-ok-text: #166534;
            --sso-neutral-bg: #f3f4f6;
            --sso-neutral-text: #4b5563;
            --sso-warn-bg: #fffbeb;
            --sso-warn-border: #f59e0b;
            --sso-warn-text: #92400e;
            --sso-shadow-sm: 0 1px 2px rgba(17, 24, 39, 0.06);
            --sso-shadow-md: 0 4px 12px rgba(17, 24, 39, 0.08);
            --sso-radius: 0.875rem;

            /* Center vertikal & horizontal di dalam area kerja panel.
               Tinggi efektif = viewport dikurangi topbar Filament (4rem).
               Centering memakai margin:auto pada anak pertama/terakhir
               (bukan justify-content:center) agar tidak ter-clipping
               saat konten lebih tinggi dari layar pada perangkat kecil. */
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
            min-height: calc(100dvh - var(--filament-topbar-height, 4rem));
            padding-block: 1rem;
        }

        .dark .sso-status-page {
            --sso-bg-card: #1c2431;
            --sso-bg-soft: #26210f;
            --sso-bg-inset: #111827;
            --sso-border: #374151;
            --sso-border-strong: #4b5563;
            --sso-text-main: #f9fafb;
            --sso-text-muted: #9ca3af;
            --sso-accent: #f59e0b;
            --sso-accent-strong: #fbbf24;
            --sso-accent-soft: #451a03;
            --sso-ok-bg: #14532d;
            --sso-ok-ring: #22c55e;
            --sso-ok-text: #bbf7d0;
            --sso-neutral-bg: #374151;
            --sso-neutral-text: #d1d5db;
            --sso-warn-bg: #451a03;
            --sso-warn-border: #d97706;
            --sso-warn-text: #fde68a;
            --sso-shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.35);
            --sso-shadow-md: 0 4px 12px rgba(0, 0, 0, 0.45);
        }

        /* ── Kartu utama ─────────────────────────────── */

        .sso-card {
            background: var(--sso-bg-card);
            border: 1px solid var(--sso-border);
            border-radius: var(--sso-radius);
            box-shadow: var(--sso-shadow-md);
            overflow: hidden;
            width: min(52rem, 100%);
        }

        /* Center vertikal: ruang sisa viewport dibagi rata antara tepi atas
           anak pertama dan tepi bawah anak terakhir, sehingga SELURUH gugus
           konten (kartu + info + FAQ) berada di tengah secara vertikal.
           Memakai margin auto (bukan justify-content:center) agar konten
           tetap bisa di-scroll penuh saat melebihi tinggi layar. */
        .sso-status-page > :first-child {
            margin-top: auto;
        }

        .sso-status-page > :last-child {
            margin-bottom: auto;
        }

        /* Blok pendukung (info/FAQ) selebar kartu, rapat ke bawahnya. */
        .sso-status-page > :not(:first-child) {
            width: min(52rem, 100%);
            margin-top: 1rem;
        }

        .sso-card__band {
            background:
                radial-gradient(120% 180% at 0% 0%, var(--sso-accent-soft) 0%, transparent 55%),
                var(--sso-bg-card);
            border-bottom: 1px solid var(--sso-border);
            padding: 1.25rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        /* ── Lingkaran ikon status ───────────────────── */

        .sso-orb {
            width: 3.25rem;
            height: 3.25rem;
            border-radius: 9999px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }

        .sso-orb svg {
            width: 1.625rem;
            height: 1.625rem;
        }

        .sso-orb--active {
            background: var(--sso-ok-bg);
            box-shadow: 0 0 0 6px color-mix(in srgb, var(--sso-ok-ring) 18%, transparent);
            color: var(--sso-ok-text);
        }

        .sso-orb--none {
            background: var(--sso-neutral-bg);
            box-shadow: 0 0 0 6px color-mix(in srgb, var(--sso-border) 35%, transparent);
            color: var(--sso-neutral-text);
        }

        @keyframes sso-pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.45; }
        }

        .sso-orb--active .sso-dot {
            animation: sso-pulse 2.4s ease-in-out infinite;
        }

        .sso-card__heading {
            flex: 1 1 auto;
            min-width: 12rem;
        }

        .sso-card__title {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 800;
            letter-spacing: -0.01em;
            color: var(--sso-text-main);
        }

        .sso-card__subtitle {
            margin: 0.125rem 0 0;
            font-size: 0.8125rem;
            color: var(--sso-text-muted);
        }

        /* ── Badge status ────────────────────────────── */

        .sso-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.3125rem 0.875rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        .sso-badge--active {
            background: var(--sso-ok-bg);
            color: var(--sso-ok-text);
            border: 1px solid color-mix(in srgb, var(--sso-ok-ring) 60%, transparent);
        }

        .sso-badge--none {
            background: var(--sso-neutral-bg);
            color: var(--sso-neutral-text);
            border: 1px solid var(--sso-border-strong);
        }

        /* ── Isi kartu: identitas + aksi ─────────────── */

        .sso-card__body {
            padding: 1.5rem;
            display: grid;
            gap: 1.25rem;
        }

        .sso-identity {
            display: grid;
            gap: 0.625rem;
        }

        .sso-identity__row {
            display: grid;
            grid-template-columns: 11rem 1fr;
            align-items: baseline;
            gap: 0.75rem;
            background: var(--sso-bg-inset);
            border: 1px solid var(--sso-border);
            border-radius: 0.625rem;
            padding: 0.625rem 0.875rem;
        }

        .sso-identity__label {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--sso-text-muted);
        }

        .sso-identity__label svg {
            width: 0.9375rem;
            height: 0.9375rem;
            flex-shrink: 0;
        }

        .sso-identity__value {
            font-size: 0.875rem;
            color: var(--sso-text-main);
            word-break: break-word;
        }

        /* ── Tombol utama ────────────────────────────── */

        .sso-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .sso-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(180deg, var(--sso-accent) 0%, var(--sso-accent-strong) 100%);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 0.6875rem 1.5rem;
            border: none;
            border-radius: 0.625rem;
            text-decoration: none;
            box-shadow: var(--sso-shadow-sm);
            transition: transform 120ms ease, box-shadow 120ms ease, filter 120ms ease;
        }

        .sso-button:hover {
            transform: translateY(-1px);
            box-shadow: var(--sso-shadow-md);
            filter: brightness(1.05);
            color: #ffffff;
            text-decoration: none;
        }

        .sso-button:active {
            transform: translateY(0);
        }

        .sso-button:focus-visible {
            outline: 2px solid var(--sso-accent);
            outline-offset: 2px;
        }

        .sso-button svg {
            width: 1.0625rem;
            height: 1.0625rem;
        }

        .sso-hint {
            font-size: 0.75rem;
            color: var(--sso-text-muted);
            max-width: 20rem;
            line-height: 1.5;
        }

        /* ── Banner peringatan / info ────────────────── */

        .sso-note {
            display: flex;
            gap: 0.75rem;
            align-items: flex-start;
            border-radius: 0.625rem;
            padding: 0.875rem 1.125rem;
            font-size: 0.8438rem;
            line-height: 1.6;
        }

        .sso-note svg {
            width: 1.125rem;
            height: 1.125rem;
            flex-shrink: 0;
            margin-top: 0.0625rem;
        }

        .sso-note--info {
            background: var(--sso-bg-soft);
            border: 1px solid color-mix(in srgb, var(--sso-accent) 30%, transparent);
            color: var(--sso-accent-strong);
        }

        .sso-note--warn {
            background: var(--sso-warn-bg);
            border: 1px solid var(--sso-warn-border);
            color: var(--sso-warn-text);
        }

        .sso-status-page {
            --sso-danger-bg: #fef2f2;
            --sso-danger-border: #ef4444;
            --sso-danger-text: #991b1b;
        }

        .dark .sso-status-page {
            --sso-danger-bg: #450a0a;
            --sso-danger-border: #dc2626;
            --sso-danger-text: #fecaca;
        }

        .sso-note--danger {
            background: var(--sso-danger-bg);
            border: 1px solid var(--sso-danger-border);
            color: var(--sso-danger-text);
        }

        /* ── Langkah cara kerja ──────────────────────── */

        .sso-steps {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.875rem;
        }

        @media (max-width: 640px) {
            .sso-steps {
                grid-template-columns: 1fr;
            }
        }

        .sso-step {
            position: relative;
            background: var(--sso-bg-card);
            border: 1px solid var(--sso-border);
            border-radius: 0.625rem;
            padding: 0.875rem 1rem 1rem;
            box-shadow: var(--sso-shadow-sm);
        }

        .sso-step__num {
            display: inline-grid;
            place-items: center;
            width: 1.5rem;
            height: 1.5rem;
            border-radius: 9999px;
            background: var(--sso-accent-soft);
            color: var(--sso-accent-strong);
            font-size: 0.75rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .sso-step__text {
            margin: 0;
            font-size: 0.8125rem;
            color: var(--sso-text-muted);
            line-height: 1.55;
        }

        .sso-step__text strong {
            display: block;
            color: var(--sso-text-main);
            font-size: 0.8438rem;
            margin-bottom: 0.125rem;
        }

        /* ── FAQ ─────────────────────────────────────── */

        .sso-faq {
            display: grid;
            gap: 0.625rem;
        }

        .sso-faq details {
            background: var(--sso-bg-card);
            border: 1px solid var(--sso-border);
            border-radius: 0.625rem;
            padding: 0.75rem 1rem;
            transition: border-color 120ms ease;
        }

        .sso-faq details[open] {
            border-color: color-mix(in srgb, var(--sso-accent) 45%, var(--sso-border));
        }

        .sso-faq summary {
            cursor: pointer;
            font-weight: 600;
            font-size: 0.875rem;
            color: var(--sso-text-main);
            list-style: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .sso-faq summary::-webkit-details-marker {
            display: none;
        }

        .sso-faq summary::after {
            content: '+';
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--sso-accent);
            line-height: 1;
            transition: transform 150ms ease;
        }

        .sso-faq details[open] summary::after {
            transform: rotate(45deg);
        }

        .sso-faq p {
            margin: 0.625rem 0 0;
            font-size: 0.8125rem;
            color: var(--sso-text-muted);
            line-height: 1.65;
        }
    </style>

    {{-- ══ Kartu status ══ --}}
    <div class="sso-card">
        <div class="sso-card__band">
            @if (!empty($activeLink))
                <span class="sso-orb sso-orb--active">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
                <div class="sso-card__heading">
                    <h2 class="sso-card__title">Akun Anda Tertaut dengan Portal SSO</h2>
                    <p class="sso-card__subtitle">Anda dapat masuk ke aplikasi ini langsung dari Portal SSO.</p>
                </div>
                <span class="sso-badge sso-badge--active"><span class="sso-dot">&#9679;</span> Aktif</span>
            @else
                <span class="sso-orb sso-orb--none">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                    </svg>
                </span>
                <div class="sso-card__heading">
                    <h2 class="sso-card__title">Status Penautan Akun SSO</h2>
                    <p class="sso-card__subtitle">Hubungkan akun lokal Anda dengan Portal SSO terpusat untuk login satu klik.</p>
                </div>
                <span class="sso-badge sso-badge--none">Belum Tertaut</span>
            @endif
        </div>

        <div class="sso-card__body">
            @if (!empty($ssoError))
                <div class="sso-note sso-note--danger" role="alert">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                    </svg>
                    <span><strong>Penautan akun gagal.</strong><br>{{ $ssoError }}</span>
                </div>
            @endif

            @if (!empty($activeLink))
                <dl class="sso-identity">
                    <div class="sso-identity__row">
                        <dt class="sso-identity__label">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            </svg>
                            Nama SSO
                        </dt>
                        <dd class="sso-identity__value">{{ $activeLink['sso_name'] ?? '-' }}</dd>
                    </div>

                    <div class="sso-identity__row">
                        <dt class="sso-identity__label">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                            </svg>
                            Email SSO
                        </dt>
                        <dd class="sso-identity__value">{{ $activeLink['sso_email'] ?? '-' }}</dd>
                    </div>

                    <div class="sso-identity__row">
                        <dt class="sso-identity__label">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                            </svg>
                            Tanggal Tertaut
                        </dt>
                        <dd class="sso-identity__value">{{ optional($activeLink['linked_at'])->translatedFormat('d F Y H:i') ?? '-' }}</dd>
                    </div>

                    <div class="sso-identity__row">
                        <dt class="sso-identity__label">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                            </svg>
                            Sinkronisasi Terakhir
                        </dt>
                        <dd class="sso-identity__value">{{ optional($activeLink['last_synced_at'])->translatedFormat('d F Y H:i') ?? '-' }}</dd>
                    </div>
                </dl>
            @elseif ($isConfigured)
                <div class="sso-steps">
                    <div class="sso-step">
                        <span class="sso-step__num">1</span>
                        <p class="sso-step__text"><strong>Klik tombol di bawah</strong>Anda akan diarahkan ke halaman konfirmasi Portal SSO.</p>
                    </div>
                    <div class="sso-step">
                        <span class="sso-step__num">2</span>
                        <p class="sso-step__text"><strong>Setujui di Portal</strong>Periksa identitas yang ditampilkan, lalu tekan tombol konfirmasi penautan.</p>
                    </div>
                    <div class="sso-step">
                        <span class="sso-step__num">3</span>
                        <p class="sso-step__text"><strong>Tertaut otomatis</strong>Halaman ini menampilkan status Aktif dan aplikasi muncul di Portal SSO Anda.</p>
                    </div>
                </div>

                <div class="sso-actions">
                    <a class="sso-button" href="{{ route('sso.link.initiate') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                        </svg>
                        Kaitkan Akun dengan SSO
                    </a>
                    <p class="sso-hint">
                        Proses ini aman &mdash; aplikasi tidak pernah menerima atau menyimpan password Portal SSO Anda.
                    </p>
                </div>
            @else
                <div class="sso-note sso-note--warn">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                    </svg>
                    <span>
                        <strong>Fitur SSO belum dikonfigurasi oleh administrator.</strong><br>
                        Silakan hubungi administrator sistem untuk mengaktifkan penautan akun SSO.
                    </span>
                </div>
            @endif

            @if ($hasUnlinkedHistory && empty($activeLink))
                <div class="sso-note sso-note--warn">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
                    </svg>
                    <span>
                        <strong>Riwayat pemutusan terdeteksi.</strong><br>
                        Penautan akun Anda sebelumnya pernah diputus dari Portal SSO (UNLINKED).
                        Bila ini tidak disengaja, hubungi administrator untuk mengaktifkan kembali.
                    </span>
                </div>
            @endif
        </div>
    </div>

    {{-- ══ Info singkat ══ --}}
    <div class="sso-note sso-note--info">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.562.562 0 0 0 1.073.298l.708-2.836a2.063 2.063 0 0 0-2.923-2.337l-.04.02m.657 5.873-.53 2.121c-.09.358-.005.738.231 1.008.236.27.58.423.941.423h.007M12 18h.008v.008H12V18Zm-3.04-11.593a4.5 4.5 0 0 1 7.737-3.114 4.5 4.5 0 0 1 .786 5.284 4.497 4.497 0 0 1 1.773 2.235 4.5 4.5 0 0 1-1.61 5.052 4.497 4.497 0 0 1-1.152 3.284 4.5 4.5 0 0 1-6.888-.6 4.5 4.5 0 0 1-3.62-7.29 4.5 4.5 0 0 1 .98-6.551Z" />
        </svg>
        <span>
            Setelah akun tertaut, aplikasi ini akan muncul sebagai daftar aplikasi di Portal SSO Anda
            dan bisa dibuka dari sana tanpa login ulang.
        </span>
    </div>

    {{-- ═─ FAQ ══ --}}
    <div class="sso-faq">
        <details>
            <summary>Kenapa saya perlu menautkan akun?</summary>
            <p>Dengan akun tertaut, satu klik dari Portal SSO cukup untuk masuk ke aplikasi ini — tanpa password tambahan. Nama dan email SSO Anda juga tersinkron otomatis.</p>
        </details>

        <details>
            <summary>Apakah aman?</summary>
            <p>Proses penautan divalidasi dua arah antara aplikasi ini dan Portal SSO menggunakan tanda tangan kriptografi (HMAC SHA-256). Aplikasi tidak pernah menerima atau menyimpan password Portal SSO Anda.</p>
        </details>

        <details>
            <summary>Bagaimana cara memutus penautan?</summary>
            <p>Pemutusan dilakukan dari sisi Portal SSO (halaman profil &rarr; daftar aplikasi tertaut). Setelah diputus, status di halaman ini berubah otomatis menjadi tidak aktif.</p>
        </details>
    </div>
</div>
