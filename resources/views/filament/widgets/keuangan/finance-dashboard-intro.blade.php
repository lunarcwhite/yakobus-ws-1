<x-filament-widgets::widget>
    <style>
        .finance-workspace {
            --finance-ink: #172b3b;
            --finance-muted: #526979;
            --finance-border: #d5e2e4;
            --finance-surface: #f5faf9;
            --finance-accent: #0b6d65;
            --finance-accent-hover: #08564f;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            padding: 1.6rem 1.8rem;
            color: var(--finance-ink);
            background: linear-gradient(115deg, var(--finance-surface), #fff 75%);
            border: 1px solid var(--finance-border);
            border-radius: 1rem;
            box-shadow: 0 8px 24px rgba(30, 66, 72, .06);
        }
        .dark .finance-workspace {
            --finance-ink: #e8f5f3;
            --finance-muted: #afc7c5;
            --finance-border: #315452;
            --finance-surface: #173735;
            --finance-accent: #85d9cc;
            --finance-accent-hover: #a8eee3;
            background: linear-gradient(115deg, var(--finance-surface), #1a272d 75%);
        }
        .finance-workspace__eyebrow {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            color: var(--finance-accent);
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: .09em;
            text-transform: uppercase;
        }
        .finance-workspace__eyebrow::before {
            content: '';
            width: .5rem;
            height: .5rem;
            background: currentColor;
            border-radius: 50%;
        }
        .finance-workspace__title {
            margin: .45rem 0 .3rem;
            font-size: 1.35rem;
            line-height: 1.3;
            font-weight: 700;
        }
        .finance-workspace__description {
            max-width: 48rem;
            color: var(--finance-muted);
            line-height: 1.55;
            font-size: .875rem;
        }
        .finance-workspace__links { display: flex; flex-wrap: wrap; gap: .6rem; flex-shrink: 0; }
        .finance-workspace__link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 2.75rem;
            padding: .6rem .95rem;
            border: 1px solid var(--finance-border);
            border-radius: .6rem;
            color: var(--finance-accent);
            font-size: .875rem;
            font-weight: 650;
            text-decoration: none;
            transition: border-color .15s, color .15s;
        }
        .finance-workspace__link:hover { color: var(--finance-accent-hover); border-color: var(--finance-accent); }
        .finance-workspace__link:focus-visible { outline: 3px solid var(--finance-accent); outline-offset: 3px; }
        @media (max-width: 720px) {
            .finance-workspace { align-items: stretch; flex-direction: column; padding: 1.25rem; }
            .finance-workspace__links { width: 100%; }
            .finance-workspace__link { flex: 1 1 10rem; }
        }
    </style>
    <section class="finance-workspace" aria-labelledby="finance-workspace-title">
        <div>
            <span class="finance-workspace__eyebrow">Keuangan · Tahun pelajaran aktif</span>
            <h2 class="finance-workspace__title" id="finance-workspace-title">Monitoring &amp; antrean kerja keuangan</h2>
            <p class="finance-workspace__description">Pantau plafon unit, realisasi pencairan, kepatuhan LPJ, cash in/defisit, serta proses proposal, pencairan, honor, dan LPJ.</p>
        </div>
        <nav class="finance-workspace__links" aria-label="Halaman proses keuangan">
            <a class="finance-workspace__link" href="{{ \App\Filament\Pages\Event\ApprovalEvent::getUrl() }}">Approval proposal <span aria-hidden="true">&nbsp;↗</span></a>
            <a class="finance-workspace__link" href="{{ \App\Filament\Pages\Anggaran\PengajuanAnggaran::getUrl() }}">Pencairan dana <span aria-hidden="true">&nbsp;↗</span></a>
            <a class="finance-workspace__link" href="{{ \App\Filament\Pages\Anggaran\TransferPengajuan::getUrl() }}">Transfer pengajuan <span aria-hidden="true">&nbsp;↗</span></a>
            <a class="finance-workspace__link" href="{{ \App\Filament\Pages\Honor\ApprovalHonorKeuangan::getUrl() }}">Approval honor <span aria-hidden="true">&nbsp;↗</span></a>
            <a class="finance-workspace__link" href="{{ \App\Filament\Pages\Event\ApprovalLpj::getUrl() }}">Approval LPJ <span aria-hidden="true">&nbsp;↗</span></a>
            <a class="finance-workspace__link" href="{{ \App\Filament\Pages\Anggaran\DashboardAnggaran::getUrl() }}">Dashboard budget <span aria-hidden="true">&nbsp;↗</span></a>
        </nav>
    </section>
</x-filament-widgets::widget>
