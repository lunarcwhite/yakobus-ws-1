<style>
    .recurring-plan-copy-modal {
        width: min(56rem, calc(100vw - 2rem));
        max-width: calc(100vw - 2rem);
    }

    .rpc-summary {
        --rpc-bg: #ffffff;
        --rpc-panel: #f8fafc;
        --rpc-text: #172033;
        --rpc-muted: #475569;
        --rpc-border: #dbe3ee;
        --rpc-accent: #155e75;
        --rpc-accent-bg: #ecfeff;
        --rpc-warn: #854d0e;
        --rpc-warn-bg: #fffbeb;
        --rpc-warn-border: #fcd34d;
        display: grid;
        gap: 1rem;
        min-width: 0;
        color: var(--rpc-text);
        line-height: 1.5;
        text-align: left;
    }

    .dark .rpc-summary {
        --rpc-bg: #111827;
        --rpc-panel: #1f2937;
        --rpc-text: #f1f5f9;
        --rpc-muted: #cbd5e1;
        --rpc-border: #475569;
        --rpc-accent: #a5f3fc;
        --rpc-accent-bg: #164e63;
        --rpc-warn: #fde68a;
        --rpc-warn-bg: #422d10;
        --rpc-warn-border: #a16207;
    }

    .rpc-summary *, .rpc-summary *::before, .rpc-summary *::after { box-sizing: border-box; }
    .rpc-summary p, .rpc-summary h3 { margin: 0; }
    .rpc-summary__identities { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem; }
    .rpc-summary__identity { display: grid; align-content: start; gap: 0.4rem; padding: 1rem; border: 1px solid var(--rpc-border); border-radius: 0.75rem; background: var(--rpc-panel); box-shadow: 0 1px 3px rgb(0 0 0 / 5%); min-width: 0; }
    .rpc-summary__label { color: var(--rpc-muted); font-weight: 600; }
    .rpc-summary__date { color: var(--rpc-accent); font-weight: 700; }
    .rpc-summary__name { overflow-wrap: anywhere; }
    .rpc-summary__stage { font-size: 0.85em; color: var(--rpc-muted); }
    .rpc-summary__section { display: grid; gap: 0.5rem; min-width: 0; }
    .rpc-summary__title { font-size: inherit; font-weight: 700; }
    .rpc-summary__table-wrap { border: 1px solid var(--rpc-border); border-radius: 0.75rem; overflow-x: auto; background: var(--rpc-bg); }
    .rpc-summary__table { width: 100%; border-collapse: collapse; text-align: left; }
    .rpc-summary__table th, .rpc-summary__table td { padding: 0.6rem 0.85rem; border-bottom: 1px solid var(--rpc-border); vertical-align: top; white-space: normal; overflow-wrap: anywhere; }
    .rpc-summary__table th { font-weight: 600; background: var(--rpc-panel); }
    .rpc-summary__table th:first-child { width: 54%; }
    .rpc-summary__table th:not(:first-child), .rpc-summary__table td:not(:first-child) { text-align: right; font-variant-numeric: tabular-nums; }
    .rpc-summary__table tr:last-child td { border-bottom: 0; }
    .rpc-summary__notes { display: grid; gap: 0.45rem; padding: 0.85rem 1rem; border-radius: 0.75rem; background: var(--rpc-accent-bg); color: var(--rpc-accent); }
    .rpc-summary__warning { display: grid; gap: 0.35rem; padding: 0.85rem 1rem; border: 1px solid var(--rpc-warn-border); border-radius: 0.75rem; background: var(--rpc-warn-bg); color: var(--rpc-warn); }
    .rpc-summary__hint { color: var(--rpc-muted); }
    .rpc-summary__empty { padding: 1rem; border: 1px dashed var(--rpc-border); border-radius: 0.75rem; background: var(--rpc-panel); color: var(--rpc-muted); }

    @media (max-width: 640px) {
        .rpc-summary__identities { grid-template-columns: minmax(0, 1fr); }
        .rpc-summary__identity { padding: 0.75rem; }
        .rpc-summary__table th, .rpc-summary__table td { padding: 0.6rem; }
        .rpc-summary__table th:first-child { width: 44%; }
    }
</style>

<div class="rpc-summary" aria-live="polite">
    @if ($summary === null)
        <p class="rpc-summary__empty">Pilih frekuensi sumber untuk melihat rencana yang akan disalin dan data tujuan yang akan diganti.</p>
    @else
        <div class="rpc-summary__identities">
            <section class="rpc-summary__identity" aria-label="Sumber rencana">
                <h3 class="rpc-summary__label">Sumber</h3>
                <p class="rpc-summary__date">{{ $summary['source']['schedule'] }}</p>
                <p class="rpc-summary__name">{{ $summary['source']['name'] }}</p>
                @if (!empty($summary['source']['stage']))
                    <p class="rpc-summary__stage">Sumber data: {{ $summary['source']['stage'] }}</p>
                @endif
            </section>
            <section class="rpc-summary__identity" aria-label="Tujuan salinan">
                <h3 class="rpc-summary__label">Tujuan</h3>
                <p class="rpc-summary__date">{{ $summary['target']['schedule'] }}</p>
                <p class="rpc-summary__name">{{ $summary['target']['name'] }}</p>
            </section>
        </div>

        <section class="rpc-summary__section" aria-label="Ringkasan penggantian rencana">
            <h3 class="rpc-summary__title">Ringkasan penggantian rencana</h3>
            <div class="rpc-summary__table-wrap">
                <table class="rpc-summary__table table-readable-headings">
                    <thead>
                        <tr><th scope="col">Bagian rencana</th><th scope="col">Disalin dari sumber</th><th scope="col">Data tujuan diganti</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($summary['rows'] as $row)
                            <tr><td>{{ $row['label'] }}</td><td>{{ $row['source'] }}</td><td>{{ $row['target'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="rpc-summary__hint">Angka menunjukkan jumlah data pada setiap bagian sebelum penyalinan.</p>
        </section>

        <div class="rpc-summary__warning" role="note">
            <strong>Data rencana tujuan akan diganti</strong>
            <p>Bagian sumber yang kosong juga akan mengosongkan bagian rencana tujuan. Lampiran pada linimasa yang diganti tidak dibawa ke baris baru.</p>
            @if (!empty($summary['rundown_overflow_warning']))
                <p>{{ $summary['rundown_overflow_warning'] }}</p>
            @endif
        </div>
        <div class="rpc-summary__notes">
            @if (!empty($summary['date_mode_label']))
                <p><strong>Tanggal linimasa:</strong> {{ $summary['date_mode_label'] }}.</p>
            @endif
            <p><strong>Desain/RKT tetap.</strong> Baris Desain tujuan yang sudah ada tidak diubah.</p>
            <p>Data rencana diambil dari versi Persiapan sumber (jika sudah tersedia) atau Perencanaan sumber, beserta sasaran dan rincian peserta. Status selesai, tanggal aktual, kehadiran, lampiran, persetujuan, transaksi keuangan, realisasi, dan LPJ sumber tidak ikut disalin.</p>
        </div>
    @endif
</div>
