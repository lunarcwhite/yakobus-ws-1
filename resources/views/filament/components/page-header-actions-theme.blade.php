<style>
    @media screen {
        .fi-page > .fi-page-header-main-ctn > .fi-header {
            flex-wrap: wrap;
            align-items: flex-start;
        }

        .fi-page > .fi-page-header-main-ctn > .fi-header:has(.fi-dropdown-panel:not([style*="display: none"])),
        .fi-page > .fi-page-header-main-ctn > .fi-header:has(.fi-dropdown:focus-within) {
            position: relative;
            z-index: 50;
        }

        .fi-page > .fi-page-header-main-ctn > .fi-header > div:first-child {
            flex: 1 1 20rem;
            min-width: 0;
        }

        .fi-page > .fi-page-header-main-ctn > .fi-header .fi-header-heading {
            overflow-wrap: anywhere;
        }

        .fi-page > .fi-page-header-main-ctn > .fi-header > .fi-header-actions-ctn {
            flex: 0 1 auto;
            min-width: 0;
            max-width: 100%;
            margin-top: 0;
        }

        .fi-page > .fi-page-header-main-ctn > .fi-header .fi-header-actions-ctn > .fi-ac {
            flex-wrap: wrap;
            min-width: 0;
        }

        .fi-page > .fi-page-header-main-ctn > .fi-header .fi-header-actions-ctn > .fi-ac > .fi-btn,
        .fi-page > .fi-page-header-main-ctn > .fi-header .fi-header-actions-ctn > .fi-ac > .fi-dropdown {
            max-width: 100%;
        }

        .fi-page > .fi-page-header-main-ctn > .fi-header .fi-header-actions-ctn > .fi-ac > .fi-btn > .fi-btn-label {
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .fi-page > .fi-page-header-main-ctn > .fi-header .fi-dropdown-list-item-label {
            white-space: normal;
            overflow: visible;
            text-overflow: clip;
            overflow-wrap: anywhere;
        }

        @media (max-width: 639px) {
            .fi-page > .fi-page-header-main-ctn > .fi-header > div:first-child {
                flex-basis: auto;
            }
        }
    }
</style>
