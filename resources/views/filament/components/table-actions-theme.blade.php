<style>
    /* Screen-only: document exports retain their own layout. */
    @media screen {
        :root {
            --table-action-bg: #ffffff;
            --table-action-alt-bg: #f9fafb;
            --table-action-border: #e5e7eb;
            --table-action-text: #18181b;
            --table-action-shadow: -5px 0 8px -6px rgb(0 0 0 / 25%);
        }

        .dark {
            --table-action-bg: #18181b;
            --table-action-alt-bg: #242427;
            --table-action-border: #3f3f46;
            --table-action-text: #fafafa;
            --table-action-shadow: -5px 0 8px -6px rgb(0 0 0 / 70%);
        }

        .fi-ta-table > thead > tr > .fi-ta-actions-header-cell,
        .fi-ta-table:has(> tbody > tr > td > .fi-ta-actions) > thead > tr > th:last-child,
        .fi-ta-table > tbody > tr > td:has(> .fi-ta-actions),
        th.table-action-heading,
        td.table-action-cell {
            position: sticky;
            right: 0;
            z-index: 2;
            width: 1%;
            white-space: nowrap;
            background: var(--table-action-bg);
            border-left: 1px solid var(--table-action-border);
            box-shadow: var(--table-action-shadow);
        }

        .fi-ta-table > thead > tr > .fi-ta-actions-header-cell,
        .fi-ta-table:has(> tbody > tr > td > .fi-ta-actions) > thead > tr > th:last-child,
        th.table-action-heading {
            z-index: 3;
            background: var(--table-action-alt-bg);
            text-align: right;
        }

        .fi-ta-table > tbody > tr.fi-striped > td:has(> .fi-ta-actions),
        .fi-ta-table > tbody > tr.fi-selected > td:has(> .fi-ta-actions),
        .fi-ta-table > tbody > tr:hover > td:has(> .fi-ta-actions) {
            background: var(--table-action-alt-bg);
        }

        .fi-ta-table > tbody > tr > td > .fi-ta-actions {
            justify-content: flex-end;
        }

        td.table-action-cell {
            text-align: right !important;
        }

        /* A menu opened in an earlier row must also cover later sticky cells. */
        .fi-ta-table > tbody > tr > td:has(> .fi-ta-actions):focus-within,
        .fi-ta-table > tbody > tr > td:has(> .fi-ta-actions .fi-dropdown-panel[style*="display: block"]),
        td.table-action-cell:focus-within,
        td.table-action-cell:has(.fi-dropdown-panel[style*="display: block"]) {
            z-index: 4;
        }

        .table-row-actions {
            display: inline-flex;
            justify-content: flex-end;
        }

        .table-row-actions-menu[popover] {
            position: fixed;
            inset: auto;
            margin: 0;
            padding: 0.25rem;
            width: 14rem;
            max-width: calc(100vw - 16px);
            overflow: auto;
            background: var(--table-action-bg);
            color: var(--table-action-text);
            border: 1px solid var(--table-action-border);
            border-radius: 0.5rem;
            box-shadow: 0 4px 12px rgb(0 0 0 / 18%);
        }

        .table-row-actions-menu a,
        .table-row-actions-menu button {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0.75rem;
            text-decoration: none;
            color: inherit;
            white-space: nowrap;
            width: 100%;
            text-align: left;
        }

        .table-row-actions-menu a:hover,
        .table-row-actions-menu button:hover {
            background: var(--table-action-alt-bg);
        }

        .table-row-actions-single a,
        .table-row-actions-single button {
            width: auto;
            border: 1px solid var(--table-action-border);
            border-radius: 0.5rem;
            background: var(--table-action-bg);
            color: var(--table-action-text);
        }
    }
</style>
