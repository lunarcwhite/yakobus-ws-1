<script>
    if (window.self !== window.top) {
        document.documentElement.classList.add('in-iframe');
    }
</script>
<style>
    /* ==========================================================================
       Portal Theme Alignment: Light Sidebar & Dark Navy Primary (#1f2b5b)
       ========================================================================== */
    html:not(.dark) .fi-sidebar.fi-main-sidebar {
        background-color: #ffffff !important;
        border-right: 1px solid #e2e8f0 !important;
        box-shadow: none !important;
    }

    html:not(.dark) .fi-sidebar .fi-sidebar-header-ctn {
        background-color: #ffffff !important;
    }

    html:not(.dark) .fi-sidebar .fi-sidebar-group-label {
        color: #94a3b8 !important;
        font-weight: 700 !important;
        letter-spacing: 0.05em;
    }

    html:not(.dark) .fi-sidebar .fi-sidebar-item > .fi-sidebar-item-btn {
        border-radius: 0.65rem !important;
        color: #334155 !important;
    }

    html:not(.dark) .fi-sidebar .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover {
        background-color: #f1f5f9 !important;
        color: #1f2b5b !important;
    }

    html:not(.dark) .fi-sidebar .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover > .fi-sidebar-item-icon,
    html:not(.dark) .fi-sidebar .fi-sidebar-item:not(.fi-active) > .fi-sidebar-item-btn:hover > .fi-sidebar-item-label {
        color: #1f2b5b !important;
    }

    .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
        background-color: #1f2b5b !important;
        color: #ffffff !important;
        box-shadow: 0 2px 8px rgba(31, 43, 91, 0.25) !important;
        border-radius: 0.65rem !important;
    }

    .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-sidebar-item-icon,
    .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-sidebar-item-label {
        color: #ffffff !important;
    }

    /* Hide logout controls when WS1 is opened inside Portal iframe */
    html.in-iframe form[action*="logout"],
    html.in-iframe .fi-account-widget-logout-form {
        display: none !important;
    }
</style>
