<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=fraunces:600,700,800|plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

<style>
    body.fi-body {
        --color-canvas: #f9f8fe !important;
        --color-surface: #ffffff !important;
        --color-surface-hover: #f5f3ff !important;
        --color-border: #ede9fe !important;
        --color-text-main: #18181b !important;
        --color-text-muted: #64748b !important;

        --color-brand-primary: #7c3aed !important;
        --color-brand-primary-hover: #6d28d9 !important;
        --color-brand-secondary: #f97316 !important;

        --hub-bg: #f9f8fe !important;
        --hub-card: #ffffff !important;
        --hub-surface: #ffffff !important;
        --hub-surface-soft: #f5f3ff !important;
        --hub-border: #ede9fe !important;
        --hub-ink: #18181b !important;
        --hub-muted: #64748b !important;
        --hub-primary: #7c3aed !important;
        --hub-primary-soft: #f5f3ff !important;
        --hub-accent: #f97316 !important;

        font-family: 'Plus Jakarta Sans', 'Sora', 'Segoe UI', sans-serif !important;
    }

    .dark body.fi-body,
    body.fi-body.dark,
    .dark .fi-layout {
        --color-canvas: #0f0d1a !important;
        --color-surface: #171329 !important;
        --color-surface-hover: #211c3a !important;
        --color-border: #2a2447 !important;
        --color-text-main: #f5f3ff !important;
        --color-text-muted: #a5b4fc !important;

        --hub-bg: #0f0d1a !important;
        --hub-card: #171329 !important;
        --hub-surface: #171329 !important;
        --hub-surface-soft: #211c3a !important;
        --hub-border: #2a2447 !important;
        --hub-ink: #f5f3ff !important;
        --hub-muted: #a5b4fc !important;
        --hub-primary-soft: #2e1065 !important;
    }

    body.fi-body .et-serif,
    body.fi-body .fi-header-heading {
        font-family: 'Fraunces', Georgia, 'Times New Roman', serif !important;
        letter-spacing: -0.02em !important;
    }

    /* Clean white topbar & lavender hairline border */
    body.fi-body .fi-topbar {
        background: rgba(255, 255, 255, 0.96) !important;
        backdrop-filter: blur(12px) !important;
        -webkit-backdrop-filter: blur(12px) !important;
        border-bottom: 1px solid #ede9fe !important;
        box-shadow: 0 2px 16px -10px rgba(109, 40, 217, 0.14) !important;
    }

    .dark body.fi-body .fi-topbar {
        background: rgba(23, 19, 41, 0.94) !important;
        border-bottom-color: #2a2447 !important;
    }

    /* Crisp white sidebar with purple active indicator */
    body.fi-body .fi-sidebar {
        background: #ffffff !important;
        border-right: 1px solid #ede9fe !important;
    }

    .dark body.fi-body .fi-sidebar {
        background: #141024 !important;
        border-right-color: #2a2447 !important;
    }

    body.fi-body .fi-sidebar-group-label {
        font-size: 0.68rem !important;
        font-weight: 800 !important;
        letter-spacing: 0.12em !important;
        color: #94a3b8 !important;
    }

    body.fi-body .fi-sidebar-item-btn {
        border-radius: 0.9rem !important;
        padding-block: 0.55rem !important;
    }

    body.fi-body .fi-sidebar-item-btn:hover {
        background: #f9f8fe !important;
        color: #6d28d9 !important;
    }

    body.fi-body .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
    body.fi-body .fi-sidebar-item-active > .fi-sidebar-item-btn {
        background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%) !important;
        color: #6d28d9 !important;
        box-shadow: inset 3px 0 0 #7c3aed !important;
    }

    body.fi-body .fi-sidebar-item.fi-active .fi-sidebar-item-label,
    body.fi-body .fi-sidebar-item-active .fi-sidebar-item-label,
    body.fi-body .fi-sidebar-item.fi-active .fi-sidebar-item-icon,
    body.fi-body .fi-sidebar-item-active .fi-sidebar-item-icon {
        color: #6d28d9 !important;
        font-weight: 700 !important;
    }

    .dark body.fi-body .fi-sidebar-item-btn:hover {
        background: rgba(124, 58, 237, 0.12) !important;
        color: #ddd6fe !important;
    }

    .dark body.fi-body .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
    .dark body.fi-body .fi-sidebar-item-active > .fi-sidebar-item-btn {
        background: linear-gradient(135deg, rgba(124, 58, 237, 0.25) 0%, rgba(109, 40, 217, 0.18) 100%) !important;
        color: #ede9fe !important;
        box-shadow: inset 3px 0 0 #a78bfa !important;
    }

    .dark body.fi-body .fi-sidebar-item.fi-active .fi-sidebar-item-label,
    .dark body.fi-body .fi-sidebar-item-active .fi-sidebar-item-label,
    .dark body.fi-body .fi-sidebar-item.fi-active .fi-sidebar-item-icon,
    .dark body.fi-body .fi-sidebar-item-active .fi-sidebar-item-icon {
        color: #ddd6fe !important;
    }

    /* Editorial cards & containers */
    body.fi-body .fi-section,
    body.fi-body .fi-ta-ctn,
    body.fi-body .fi-wi-stats-overview-stat,
    body.fi-body .edtech-card,
    body.fi-body .hub-card:not(.hub-card-dark) {
        border-radius: 1.35rem !important;
        border: 1px solid #ede9fe !important;
        box-shadow: 0 12px 32px -18px rgba(91, 33, 182, 0.14) !important;
    }

    .dark body.fi-body .fi-section,
    .dark body.fi-body .fi-ta-ctn,
    .dark body.fi-body .fi-wi-stats-overview-stat,
    .dark body.fi-body .edtech-card,
    .dark body.fi-body .hub-card:not(.hub-card-dark) {
        background: #171329 !important;
        border-color: #2a2447 !important;
        box-shadow: 0 10px 28px -12px rgba(0, 0, 0, 0.5) !important;
    }

    /* Purple Primary Buttons & Orange Accent Buttons */
    body.fi-body .fi-btn-color-primary,
    body.fi-body .fi-color-primary.fi-btn,
    body.fi-body .fi-btn.fi-color-primary,
    body.fi-body [data-color="primary"].fi-btn,
    body.fi-body .hub-btn-primary,
    body.fi-body .et-btn-purple,
    body.fi-body :is(.fi-form-actions, .fi-sc-actions, #content\.form-actions) button[type="submit"]:not(.fi-btn-color-gray):not(.fi-btn-color-danger),
    body.fi-body .fi-modal-footer-actions button[type="submit"]:not(.fi-btn-color-gray):not(.fi-btn-color-danger) {
        background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%) !important;
        color: #ffffff !important;
        border-color: #7c3aed !important;
        box-shadow: 0 8px 20px -6px rgba(124, 58, 237, 0.45) !important;
    }

    body.fi-body .fi-btn-color-primary:hover,
    body.fi-body .fi-color-primary.fi-btn:hover,
    body.fi-body .fi-btn.fi-color-primary:hover,
    body.fi-body [data-color="primary"].fi-btn:hover,
    body.fi-body .hub-btn-primary:hover,
    body.fi-body .et-btn-purple:hover {
        background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%) !important;
        transform: translateY(-1px) !important;
        box-shadow: 0 12px 24px -6px rgba(124, 58, 237, 0.52) !important;
    }

    body.fi-body .et-btn-orange {
        background: linear-gradient(135deg, #fb923c 0%, #f97316 100%) !important;
        color: #ffffff !important;
        border-color: #f97316 !important;
        border-radius: 9999px !important;
        box-shadow: 0 8px 20px -6px rgba(249, 115, 22, 0.45) !important;
    }

    body.fi-body .et-btn-orange:hover {
        background: linear-gradient(135deg, #f97316 0%, #ea580c 100%) !important;
        transform: translateY(-1px) !important;
    }

    /* Top Search Bar & Inputs Focus */
    body.fi-body .hub-top-search {
        border-radius: 9999px !important;
        border: 1px solid #ddd6fe !important;
        background: #f9f8fe !important;
    }

    body.fi-body .hub-top-search:focus,
    body.fi-body .fi-input-wrp:focus-within {
        border-color: #7c3aed !important;
        box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.16) !important;
        background: #ffffff !important;
    }

    .dark body.fi-body .hub-top-search {
        border-color: #2a2447 !important;
        background: #1f1938 !important;
        color: #f5f3ff !important;
    }

    /* Pagination & NProgress */
    body.fi-body #nprogress .bar {
        background: linear-gradient(90deg, #7c3aed, #8b5cf6, #f97316) !important;
    }

    /* =========================================================================
       COMPACT MODERN TABLES, INTERACTIVE FILTERS & LIVE SEARCH SYSTEM
       ========================================================================= */

    body.fi-body .fi-ta-header-toolbar {
        padding: 0.55rem 0.85rem !important;
        gap: 0.5rem !important;
        background: linear-gradient(180deg, #ffffff 0%, #fcfaff 100%) !important;
        border-bottom: 1px solid #ede9fe !important;
    }

    .dark body.fi-body .fi-ta-header-toolbar {
        background: linear-gradient(180deg, #171329 0%, #141024 100%) !important;
        border-bottom-color: #2a2447 !important;
    }

    body.fi-body .fi-ta-search-field .fi-input-wrp {
        border-radius: 9999px !important;
        background: #f9f8fe !important;
        border: 1px solid #ddd6fe !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease !important;
    }

    .dark body.fi-body .fi-ta-search-field .fi-input-wrp {
        background: #1f1938 !important;
        border-color: #2a2447 !important;
    }

    body.fi-body .fi-ta-header-cell,
    body.fi-body .hub-table thead th {
        background: #faf9ff !important;
        padding: 0.44rem 0.72rem !important;
        font-size: 0.68rem !important;
        font-weight: 800 !important;
        letter-spacing: 0.055em !important;
        text-transform: uppercase !important;
        color: #5b21b6 !important;
        border-bottom: 1px solid #ede9fe !important;
    }

    .dark body.fi-body .fi-ta-header-cell,
    .dark body.fi-body .hub-table thead th {
        background: #1e1833 !important;
        color: #c4b5fd !important;
        border-bottom-color: #2a2447 !important;
    }

    body.fi-body .fi-ta-cell,
    body.fi-body .hub-table tbody td {
        padding: 0.42rem 0.72rem !important;
        font-size: 0.8rem !important;
        line-height: 1.35 !important;
    }

    body.fi-body .fi-ta-row,
    body.fi-body .hub-table tbody tr {
        transition: background-color 0.12s ease !important;
    }

    body.fi-body .fi-ta-row:hover,
    body.fi-body .hub-table tbody tr:hover {
        background-color: rgba(124, 58, 237, 0.045) !important;
    }

    .dark body.fi-body .fi-ta-row:hover,
    .dark body.fi-body .hub-table tbody tr:hover {
        background-color: rgba(139, 92, 246, 0.11) !important;
    }

    body.fi-body .fi-ta-filter-indicators {
        background: #f5f3ff !important;
        border-bottom: 1px solid #ede9fe !important;
        padding: 0.4rem 0.85rem !important;
    }

    .dark body.fi-body .fi-ta-filter-indicators {
        background: #1f1938 !important;
        border-bottom-color: #2a2447 !important;
    }

    body.fi-body .fi-ta-pagination {
        padding: 0.5rem 0.85rem !important;
        border-top: 1px solid #ede9fe !important;
    }

    .dark body.fi-body .fi-ta-pagination {
        border-top-color: #2a2447 !important;
    }

    /* Shared Interactive Filter & Search Toolbar for Custom Portal Views */
    body.fi-body .hub-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
        padding: 0.7rem 0.9rem;
        border-radius: 1.15rem;
        border: 1px solid #ede9fe;
        background: #ffffff;
        box-shadow: 0 8px 24px -16px rgba(91, 33, 182, 0.14);
    }

    .dark body.fi-body .hub-toolbar {
        background: #171329;
        border-color: #2a2447;
    }

    body.fi-body .hub-search-wrap {
        position: relative;
        flex: 1 1 220px;
        min-width: 190px;
    }

    body.fi-body .hub-search-input {
        width: 100%;
        border-radius: 9999px;
        border: 1px solid #ddd6fe;
        background: #f9f8fe;
        padding: 0.45rem 2.1rem 0.45rem 2.2rem;
        font-size: 0.78rem;
        font-weight: 500;
        color: #1e1b4b;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
    }

    body.fi-body .hub-search-input:focus {
        outline: none;
        background: #ffffff;
        border-color: #7c3aed;
        box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.15);
    }

    .dark body.fi-body .hub-search-input {
        background: #1f1938;
        border-color: #2a2447;
        color: #f5f3ff;
    }

    body.fi-body .hub-filter-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.36rem 0.75rem;
        border-radius: 9999px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        font-size: 0.72rem;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    body.fi-body .hub-filter-chip:hover {
        border-color: #c4b5fd;
        background: #f5f3ff;
        color: #6d28d9;
    }

    body.fi-body .hub-filter-chip.is-active {
        background: #7c3aed;
        border-color: #7c3aed;
        color: #ffffff;
        box-shadow: 0 4px 12px -4px rgba(124, 58, 237, 0.45);
    }

    .dark body.fi-body .hub-filter-chip {
        background: #1f1938;
        border-color: #2a2447;
        color: #cbd5e1;
    }

    .dark body.fi-body .hub-filter-chip.is-active {
        background: #7c3aed;
        border-color: #7c3aed;
        color: #ffffff;
    }

    body.fi-body .hub-sort-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        background: transparent;
        border: none;
        padding: 0;
        font: inherit;
        color: inherit;
        text-transform: inherit;
        letter-spacing: inherit;
        cursor: pointer;
        transition: color 0.15s ease;
    }

    body.fi-body .hub-sort-btn:hover {
        color: #7c3aed;
    }

    /* =========================================================================
       TABLET OPTIMIZATIONS (Portrait 768px-1023px & Landscape 1024px-1279px)
       ========================================================================= */

    /* Tablet-friendly grids: step smoothly 1 -> 2 -> 3/4 instead of crowding */
    @media (min-width: 768px) and (max-width: 1279px) {
        body.fi-body .edtech-stat-grid,
        body.fi-body .hub-grid-3,
        body.fi-body .hub-grid-4,
        body.fi-body .hub-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }

        body.fi-body .edtech-table-wrapper,
        body.fi-body .hub-table-wrap,
        body.fi-body .fi-ta-ctn,
        body.fi-body .fi-ta-content {
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
            scrollbar-width: thin;
        }

        body.fi-body .fi-modal-window {
            max-width: min(92vw, 44rem) !important;
            max-height: calc(100dvh - 3rem) !important;
            border-radius: 1.5rem !important;
        }

        body.fi-body .fi-header-actions {
            flex-wrap: wrap !important;
            gap: 0.5rem !important;
        }

        body.fi-body .fi-btn,
        body.fi-body .hub-btn,
        body.fi-body .et-btn-purple,
        body.fi-body .et-btn-orange,
        body.fi-body .fi-tabs-item {
            min-height: 42px;
        }
    }

    /* Portrait Tablets (768px - 1023px): comfortable off-canvas shell & spacing */
    @media (min-width: 768px) and (max-width: 1023px) {
        html, body.fi-body, body.fi-body .fi-layout, body.fi-body .fi-main {
            overflow-x: clip !important;
            max-width: 100vw !important;
        }

        body.fi-body .fi-main-ctn {
            width: 100% !important;
            max-width: 100% !important;
        }

        body.fi-body .fi-main {
            padding-inline: 1.25rem !important;
            padding-bottom: max(2rem, env(safe-area-inset-bottom, 1rem)) !important;
        }

        body.fi-body .fi-topbar {
            padding: 0.45rem 1rem !important;
            gap: 0.65rem !important;
        }

        body.fi-body .fi-topbar-open-sidebar-btn,
        body.fi-body .fi-topbar-close-sidebar-btn {
            min-width: 44px !important;
            min-height: 44px !important;
            width: 2.75rem !important;
            height: 2.75rem !important;
        }

        body.fi-body .hub-top-bar-group {
            max-width: 28rem !important;
        }

        body.fi-body .fi-sidebar,
        body.fi-body .fi-main-sidebar {
            width: min(320px, 78vw) !important;
            max-width: min(320px, 78vw) !important;
        }

        body.fi-body .edtech-dashboard-grid {
            grid-template-columns: 1fr !important;
            gap: 1.25rem !important;
        }
    }

    /* Landscape Tablets (1024px - 1279px): compact sidebar so main workspace breathes */
    @media (min-width: 1024px) and (max-width: 1279px) {
        body.fi-body .fi-sidebar,
        body.fi-body .fi-main-sidebar {
            width: 15.25rem !important;
        }

        body.fi-body .fi-main {
            padding-inline: 1.25rem !important;
        }

        body.fi-body .hub-topbar-badge {
            display: none !important;
        }

        body.fi-body .edtech-dashboard-grid {
            grid-template-columns: 1fr !important;
            gap: 1.25rem !important;
        }
    }

    /* Wide Desktop Split for Overview right-rail */
    @media (min-width: 1200px) and (max-width: 1279px) {
        body.fi-body .edtech-dashboard-grid {
            grid-template-columns: 1fr 320px !important;
        }
    }

    @media (max-width: 1023px) and (pointer: coarse) {
        body.fi-body input[type="text"],
        body.fi-body input[type="email"],
        body.fi-body input[type="search"],
        body.fi-body input[type="number"],
        body.fi-body select:not(.hub-toolbar-select),
        body.fi-body textarea {
            font-size: 16px !important;
        }

        body.fi-body .hub-action-btn,
        body.fi-body .fi-btn,
        body.fi-body .fi-tabs-item {
            min-height: 44px;
        }
    }

    /* Compact Minimal Mobile Search & Filter Toolbars (< 768px) */
    @media (max-width: 767px) {
        body.fi-body .hub-toolbar {
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            gap: 0.45rem !important;
            border-radius: 0 !important;
        }

        body.fi-body .hub-toolbar .hub-search-wrap {
            flex: 1 1 0% !important;
            min-width: 0 !important;
        }

        body.fi-body .hub-toolbar .hub-search-input {
            background: #ffffff !important;
            border-color: #e9e4fa !important;
            box-shadow: 0 1px 2px rgba(91, 33, 182, 0.05) !important;
            min-height: 38px !important;
            height: 38px !important;
            padding: 0.25rem 1.75rem 0.25rem 2rem !important;
        }

        .dark body.fi-body .hub-toolbar .hub-search-input {
            background: #171329 !important;
            border-color: #2a2447 !important;
        }

        body.fi-body .hub-toolbar .hub-toolbar-select {
            background: #ffffff !important;
            border-color: #e9e4fa !important;
            box-shadow: 0 1px 2px rgba(91, 33, 182, 0.05) !important;
            min-height: 38px !important;
            height: 38px !important;
            padding: 0.2rem 1.45rem 0.2rem 0.65rem !important;
            font-size: 0.72rem !important;
            line-height: 1.2 !important;
            width: auto !important;
            max-width: 6.5rem !important;
        }

        .dark body.fi-body .hub-toolbar .hub-toolbar-select {
            background: #171329 !important;
            border-color: #2a2447 !important;
        }

        body.fi-body .hub-toolbar .hub-filter-chip {
            padding: 0.32rem 0.35rem !important;
            min-height: 30px !important;
            font-size: 0.6875rem !important;
            border-radius: 0.55rem !important;
            border: none !important;
            background: transparent !important;
            justify-content: center !important;
        }

        body.fi-body .hub-toolbar .hub-filter-chip.is-active {
            background: #ffffff !important;
            color: #7c3aed !important;
            box-shadow: 0 1px 3px rgba(91, 33, 182, 0.14) !important;
        }

        .dark body.fi-body .hub-toolbar .hub-filter-chip.is-active {
            background: #2a2447 !important;
            color: #ffffff !important;
        }
    }

    /* Zambia 360px-767px Mobile GPU Perf, Curved-Edge Clearance & Touch Ergonomics */
    @media (max-width: 767px) {
        body.fi-body,
        body.fi-body .fi-layout,
        body.fi-body .fi-main,
        body.fi-body .fi-page,
        body.fi-body .fi-page-content {
            min-width: 0 !important;
            max-width: 100% !important;
            overflow-x: clip !important;
        }

        body.fi-body .fi-topbar,
        body.fi-body .fi-sidebar,
        body.fi-body .fi-modal-window,
        body.fi-body .fi-dropdown-panel,
        body.fi-body .hub-glass {
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
        }

        body.fi-body .fi-topbar {
            background-color: rgba(255, 255, 255, 0.98) !important;
            padding-top: max(0.45rem, env(safe-area-inset-top, 0px)) !important;
            padding-bottom: 0.45rem !important;
            padding-left: max(0.65rem, env(safe-area-inset-left, 0px)) !important;
            padding-right: max(0.65rem, env(safe-area-inset-right, 0px)) !important;
            min-height: calc(3.35rem + env(safe-area-inset-top, 0px)) !important;
            height: auto !important;
            max-width: 100% !important;
            overflow-x: clip !important;
        }

        .dark body.fi-body .fi-topbar {
            background-color: rgba(23, 19, 41, 0.98) !important;
        }

        body.fi-body .fi-topbar-open-sidebar-btn,
        body.fi-body .fi-topbar-close-sidebar-btn {
            min-width: 40px !important;
            min-height: 40px !important;
            width: 2.5rem !important;
            height: 2.5rem !important;
        }

        body.fi-body .fi-sidebar,
        body.fi-body .fi-main-sidebar {
            padding-top: env(safe-area-inset-top, 0px) !important;
            padding-bottom: max(1rem, env(safe-area-inset-bottom, 0px)) !important;
        }

        body.fi-body .fi-simple-layout,
        body.fi-body .fi-simple-main-ctn {
            min-height: 100dvh !important;
            padding-top: max(1rem, env(safe-area-inset-top, 0px)) !important;
            padding-bottom: max(1.5rem, env(safe-area-inset-bottom, 0px)) !important;
            padding-left: max(0.75rem, env(safe-area-inset-left, 0px)) !important;
            padding-right: max(0.75rem, env(safe-area-inset-right, 0px)) !important;
        }

        body.fi-body .fi-main {
            padding-top: 0.25rem !important;
            padding-left: max(0.75rem, env(safe-area-inset-left, 0px)) !important;
            padding-right: max(0.75rem, env(safe-area-inset-right, 0px)) !important;
            padding-bottom: max(1.5rem, calc(env(safe-area-inset-bottom, 0px) + 1rem)) !important;
        }

        body.fi-body .fi-btn-group,
        body.fi-body .fi-ac-btn-action {
            gap: 0.5rem;
        }
    }

    @media (max-width: 390px) {
        body.fi-body .fi-page-header-main-ctn {
            gap: 0.5rem !important;
        }

        body.fi-body .fi-header-heading {
            font-size: 1.25rem !important;
            line-height: 1.3 !important;
        }
    }
</style>
