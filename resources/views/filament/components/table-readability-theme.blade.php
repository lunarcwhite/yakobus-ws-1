<style>
    /* Preserve full text and existing theme colors; apply only to opted-in columns. */
    @media screen {
        .bp-table th, .pm-table th, .lkp-table th, .bsc-table th,
        .table-readable-headings th {
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .table-readable-text {
            min-width: 10rem;
            max-width: 22rem;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .table-readable-measure {
            min-width: 6rem;
        }

        .pdm-container .table-readable-text .pdm-badge-neutral {
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .eval-detail-table .table-readable-text .badge-status {
            max-width: 100%;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .eval-detail-table .table-readable-measure {
            min-width: 8rem;
        }

        .eval-detail-table.table-readable-headings th:first-child,
        .eval-detail-table.table-readable-headings td.row-num {
            min-width: 3rem;
            white-space: nowrap;
        }

        .pdm-container .pdm-table th:first-child,
        .pdm-container .pdm-table td:first-child {
            min-width: 3rem;
            white-space: nowrap;
        }

        .pdm-container .pdm-table .table-readable-schedule {
            min-width: 6rem;
        }
    }
</style>
