<div class="sso-status-page" x-data>
    <style>
        .sso-status-page {
            --sso-bg-card: #ffffff;
            --sso-bg-soft: #f9fafb;
            --sso-border: #e5e7eb;
            --sso-text-main: #111827;
            --sso-text-muted: #6b7280;
            --sso-badge-active-bg: #dcfce7;
            --sso-badge-active-text: #166534;
            --sso-badge-none-bg: #f3f4f6;
            --sso-badge-none-text: #4b5563;
            --sso-warn-bg: #fef3c7;
            --sso-warn-border: #f59e0b;
            --sso-warn-text: #92400e;
            --sso-accent: #b45309;
            --sso-shadow: 0 1px 3px rgba(17, 24, 39, 0.08);

            display: grid;
            gap: 1.25rem;
            max-width: 46rem;
        }

        .dark .sso-status-page {
            --sso-bg-card: #1f2937;
            --sso-bg-soft: #111827;
            --sso-border: #374151;
            --sso-text-main: #f9fafb;
            --sso-text-muted: #9ca3af;
            --sso-badge-active-bg: #14532d;
            --sso-badge-active-text: #bbf7d0;
            --sso-badge-none-bg: #374151;
            --sso-badge-none-text: #d1d5db;
            --sso-warn-bg: #451a03;
            --sso-warn-border: #d97706;
            --sso-warn-text: #fde68a;
            --sso-accent: #f59e0b;
            --sso-shadow: 0 1px 3px rgba(0, 0, 0, 0.4);
        }

        .sso-status-page__card {
            background: var(--sso-bg-card);
            border: 1px solid var(--sso-border);
            border-radius: 0.75rem;
            box-shadow: var(--sso-shadow);
            padding: 1.5rem;
            display: grid;
            gap: 1rem;
        }

        .sso-status-page__info {
            background: var(--sso-bg-soft);
            border-left: 4px solid var(--sso-accent);
            border-radius: 0.5rem;
            padding: 0.875rem 1.125rem;
            font-size: 0.875rem;
            color: var(--sso-text-muted);
            line-height: 1.6;
        }

        .sso-status-page__row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .sso-status-page__badge {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.02em;
        }

        .sso-status-page__badge--active {
            background: var(--sso-badge-active-bg);
            color: var(--sso-badge-active-text);
        }

        .sso-status-page__badge--none {
            background: var(--sso-badge-none-bg);
            color: var(--sso-badge-none-text);
        }

        .sso-status-page__identity {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 0.25rem 1rem;
            font-size: 0.875rem;
            color: var(--sso-text-muted);
        }

        .sso-status-page__identity dt {
            font-weight: 600;
            color: var(--sso-text-main);
        }

        .sso-status-page__identity dd {
            margin: 0;
        }

        .sso-status-page__warn {
            background: var(--sso-warn-bg);
            border: 1px solid var(--sso-warn-border);
            border-radius: 0.5rem;
            padding: 0.875rem 1.125rem;
            font-size: 0.875rem;
            color: var(--sso-warn-text);
            line-height: 1.6;
        }

        .sso-status-page__button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--sso-accent);
            color: #ffffff;
            font-weight: 600;
            font-size: 0.875rem;
            padding: 0.625rem 1.25rem;
            border: none;
            border-radius: 0.5rem;
            text-decoration: none;
            transition: opacity 150ms ease;
        }

        .sso-status-page__button:hover {
            opacity: 0.85;
            color: #ffffff;
            text-decoration: none;
        }

        .sso-status-page__faq {
            display: grid;
            gap: 0.75rem;
        }

        .sso-status-page__faq details {
            border: 1px solid var(--sso-border);
            border-radius: 0.5rem;
            background: var(--sso-bg-card);
            padding: 0.75rem 1rem;
        }

        .sso-status-page__faq summary {
            cursor: pointer;
            font-weight: 600;
            font-size: 0.875rem;
            color: var(--sso-text-main);
        }

        .sso-status-page__faq p {
            margin: 0.5rem 0 0;
            font-size: 0.8125rem;
            color: var(--sso-text-muted);
            line-height: 1.6;
        }
    </style>

    <div class="sso-status-page__info">
        Akun SSO memungkinkan Anda masuk ke aplikasi ini langsung dari Portal SSO terpusat
        tanpa mengetik ulang password. Setelah akun tertaut, aplikasi akan muncul di daftar
        aplikasi Portal SSO milik Anda.
    </div>

    <div class="sso-status-page__card">
        <div class="sso-status-page__row">
            <h2 style="margin: 0; font-size: 1rem; font-weight: 700; color: var(--sso-text-main);">
                Status Penautan
            </h2>

            @if (!empty($activeLink))
                <span class="sso-status-page__badge sso-status-page__badge--active">&#9679; Aktif</span>
            @else
                <span class="sso-status-page__badge sso-status-page__badge--none">&#9679; Belum Tertaut</span>
            @endif
        </div>

        @if (!empty($activeLink))
            <dl class="sso-status-page__identity">
                <dt>Nama SSO</dt>
                <dd>{{ $activeLink['sso_name'] ?? '-' }}</dd>

                <dt>Email SSO</dt>
                <dd>{{ $activeLink['sso_email'] ?? '-' }}</dd>

                <dt>Tanggal Tertaut</dt>
                <dd>{{ optional($activeLink['linked_at'])->format('d F Y H:i') ?? '-' }}</dd>

                <dt>Sinkronisasi Terakhir</dt>
                <dd>{{ optional($activeLink['last_synced_at'])->format('d F Y H:i') ?? '-' }}</dd>
            </dl>
        @elseif ($isConfigured)
            <p style="margin: 0; font-size: 0.875rem; color: var(--sso-text-muted);">
                Akun Anda belum tertaut dengan Portal SSO. Klik tombol di bawah untuk memulai —
                Anda akan diarahkan ke halaman konfirmasi Portal SSO.
            </p>

            <div class="sso-status-page__row">
                <a class="sso-status-page__button" href="{{ route('sso.link.initiate') }}">
                    Kaitkan Akun dengan SSO
                </a>
            </div>
        @else
            <div class="sso-status-page__warn">
                Fitur SSO belum dikonfigurasi oleh administrator. Silakan hubungi administrator
                sistem untuk mengaktifkan penautan akun SSO.
            </div>
        @endif
    </div>

    @if (!empty($ssoError))
        <div class="sso-status-page__warn" role="alert">
            {{ $ssoError }}
        </div>
    @endif

    @if ($hasUnlinkedHistory && empty($activeLink))
        <div class="sso-status-page__warn">
            Riwayat: penautan akun Anda sebelumnya pernah diputus dari Portal SSO (UNLINKED).
            Bila Anda merasa ini tidak disengaja, hubungi administrator untuk mengaktifkan kembali.
        </div>
    @endif

    <div class="sso-status-page__faq">
        <details>
            <summary>Kenapa saya perlu menautkan akun?</summary>
            <p>
                Dengan akun tertaut, satu klik dari Portal SSO cukup untuk masuk ke aplikasi ini —
                tanpa password tambahan. Nama dan email SSO Anda juga tersinkron otomatis.
            </p>
        </details>

        <details>
            <summary>Apakah aman?</summary>
            <p>
                Proses penautan divalidasi dua arah antara aplikasi ini dan Portal SSO menggunakan
                tanda tangan kriptografi (HMAC). Aplikasi tidak pernah menerima atau menyimpan
                password Portal SSO Anda.
            </p>
        </details>

        <details>
            <summary>Bagaimana cara memutus penautan?</summary>
            <p>
                Pemutusan dilakukan dari sisi Portal SSO (halaman profil &rarr; daftar aplikasi
                tertaut). Setelah diputus, status di halaman ini berubah otomatis menjadi tidak aktif.
            </p>
        </details>
    </div>
</div>
