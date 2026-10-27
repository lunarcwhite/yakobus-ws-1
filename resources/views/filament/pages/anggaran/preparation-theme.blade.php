<style>
    .prep-dashboard, .prep-sources { --prep-bg: #ffffff; --prep-text: #172033; --prep-muted: #526079; --prep-border: #dce3ed; --prep-soft: #f3f6fb; --prep-accent: #1d4ed8; color: var(--prep-text); min-width: 0; }
    .dark .prep-dashboard, .dark .prep-sources { --prep-bg: #182131; --prep-text: #edf2fa; --prep-muted: #b1bfd4; --prep-border: #39465b; --prep-soft: #222f43; --prep-accent: #93c5fd; }
    .prep-dashboard { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; }
    .prep-dashboard > * { min-width: 0; max-width: 100%; }
    .prep-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr)); gap: 1rem; }
    .prep-card, .prep-note { background: var(--prep-bg); border: 1px solid var(--prep-border); border-radius: .8rem; padding: 1.1rem; box-shadow: 0 2px 8px #00000008; }
    .prep-card h2 { font-size: .95rem; font-weight: 600; margin: 0 0 .55rem; }
    .prep-value { font-size: 1.35rem; font-weight: 700; color: var(--prep-accent); overflow-wrap: anywhere; font-variant-numeric: tabular-nums; }
    .prep-card p, .prep-note p { margin: .45rem 0 0; color: var(--prep-muted); line-height: 1.6; }
    .prep-sources h3 { font-size: 1.1rem; font-weight: 650; margin: 1rem 0 .65rem; }
    .prep-scroll { max-width: 100%; overflow-x: auto; border: 1px solid var(--prep-border); border-radius: .5rem; }
    .prep-sources table { width: 100%; min-width: 46rem; border-collapse: collapse; font-size: .9rem; }
    .prep-sources th, .prep-sources td { padding: .75rem; border-bottom: 1px solid var(--prep-border); text-align: left; vertical-align: top; }
    .prep-sources th:first-child, .prep-sources td:first-child { min-width: 18rem; }
    .prep-sources th:nth-child(2), .prep-sources td:nth-child(2) { min-width: 10rem; }
    .prep-sources th { background: var(--prep-soft); font-weight: 600; white-space: normal; }
    .prep-sources .prep-number { white-space: nowrap; text-align: right; font-variant-numeric: tabular-nums; }
    .prep-sources td { overflow-wrap: anywhere; }
    .prep-source-ref { font-family: ui-monospace, monospace; font-size: .85rem; color: var(--prep-muted); }
    .prep-sources details { margin-top: .5rem; }
    .prep-sources summary { cursor: pointer; color: var(--prep-accent); }
</style>
