@assets
    <script src="{{ asset('js/budget-dashboard-loading.js') }}?v=1"></script>
@endassets

<div class="budget-loading-status" x-cloak x-show="busy || failed" role="status" aria-live="polite">
    <span class="budget-loading-spinner" x-show="busy" aria-hidden="true"></span>
    <span x-text="failed ? 'Sebagian data gagal dimuat. Muat ulang halaman untuk mencoba kembali.' : 'Memperbarui data…'"></span>
    <span x-show="busy" aria-hidden="true"><span x-text="elapsed"></span> detik</span>
</div>

<style>
    .budget-loading-status { --budget-load-bg: #fffbeb; --budget-load-text: #78350f; --budget-load-border: #fcd34d; position: sticky; top: 4rem; z-index: 45; display: flex; flex-wrap: wrap; align-items: center; gap: .65rem; padding: .75rem 1rem; border: 1px solid var(--budget-load-border); border-radius: .65rem; background: var(--budget-load-bg); color: var(--budget-load-text); box-shadow: 0 2px 6px #00000012; }
    .dark .budget-loading-status { --budget-load-bg: #292318; --budget-load-text: #fde68a; --budget-load-border: #785e27; }
    .budget-loading-spinner { width: 1rem; height: 1rem; border: 2px solid currentColor; border-right-color: transparent; border-radius: 50%; animation: budget-loading-spin .8s linear infinite; }
    [data-budget-dashboard] [aria-busy="true"] .fi-section { opacity: .65; transition: opacity .15s; }
    @keyframes budget-loading-spin { to { transform: rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) { .budget-loading-spinner { animation: none; } }
</style>
