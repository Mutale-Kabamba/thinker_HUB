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
        body.fi-body select,
        body.fi-body textarea {
            font-size: 16px !important;
        }

        body.fi-body .hub-action-btn,
        body.fi-body .fi-btn,
        body.fi-body .fi-tabs-item {
            min-height: 44px;
        }
    }

    /* Zambia 360px-767px Mobile GPU Perf, Curved-Edge Clearance & Touch Ergonomics */
    @media (max-width: 767px) {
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
            padding-left: max(0.75rem, env(safe-area-inset-left)) !important;
            padding-right: max(0.75rem, env(safe-area-inset-right)) !important;
        }

        body.fi-body .fi-main {
            padding-left: max(0.75rem, env(safe-area-inset-left)) !important;
            padding-right: max(0.75rem, env(safe-area-inset-right)) !important;
            padding-bottom: max(1.25rem, env(safe-area-inset-bottom)) !important;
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
