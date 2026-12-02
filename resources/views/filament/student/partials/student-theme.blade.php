<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=fraunces:600,700,800|plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

<style>
    .fi-panel-student {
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

    .dark.fi-panel-student,
    .dark .fi-panel-student {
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

    .fi-panel-student .et-serif,
    .fi-panel-student .fi-header-heading {
        font-family: 'Fraunces', Georgia, 'Times New Roman', serif !important;
        letter-spacing: -0.02em !important;
    }

    /* Clean white topbar & lavender hairline border */
    .fi-panel-student .fi-topbar {
        background: rgba(255, 255, 255, 0.96) !important;
        backdrop-filter: blur(12px) !important;
        -webkit-backdrop-filter: blur(12px) !important;
        border-bottom: 1px solid #ede9fe !important;
        box-shadow: 0 2px 16px -10px rgba(109, 40, 217, 0.14) !important;
    }

    .dark .fi-panel-student .fi-topbar {
        background: rgba(23, 19, 41, 0.94) !important;
        border-bottom-color: #2a2447 !important;
    }

    /* Crisp white sidebar with purple active indicator */
    .fi-panel-student .fi-sidebar {
        background: #ffffff !important;
        border-right: 1px solid #ede9fe !important;
    }

    .dark .fi-panel-student .fi-sidebar {
        background: #141024 !important;
        border-right-color: #2a2447 !important;
    }

    .fi-panel-student .fi-sidebar-group-label {
        font-size: 0.68rem !important;
        font-weight: 800 !important;
        letter-spacing: 0.12em !important;
        color: #94a3b8 !important;
    }

    .fi-panel-student .fi-sidebar-item-btn {
        border-radius: 0.9rem !important;
        padding-block: 0.55rem !important;
    }

    .fi-panel-student .fi-sidebar-item-btn:hover {
        background: #f9f8fe !important;
        color: #6d28d9 !important;
    }

    .fi-panel-student .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
    .fi-panel-student .fi-sidebar-item-active > .fi-sidebar-item-btn {
        background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%) !important;
        color: #6d28d9 !important;
        box-shadow: inset 3px 0 0 #7c3aed !important;
    }

    .fi-panel-student .fi-sidebar-item.fi-active .fi-sidebar-item-label,
    .fi-panel-student .fi-sidebar-item-active .fi-sidebar-item-label,
    .fi-panel-student .fi-sidebar-item.fi-active .fi-sidebar-item-icon,
    .fi-panel-student .fi-sidebar-item-active .fi-sidebar-item-icon {
        color: #6d28d9 !important;
        font-weight: 700 !important;
    }

    .dark .fi-panel-student .fi-sidebar-item-btn:hover {
        background: rgba(124, 58, 237, 0.12) !important;
        color: #ddd6fe !important;
    }

    .dark .fi-panel-student .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
    .dark .fi-panel-student .fi-sidebar-item-active > .fi-sidebar-item-btn {
        background: linear-gradient(135deg, rgba(124, 58, 237, 0.25) 0%, rgba(109, 40, 217, 0.18) 100%) !important;
        color: #ede9fe !important;
        box-shadow: inset 3px 0 0 #a78bfa !important;
    }

    .dark .fi-panel-student .fi-sidebar-item.fi-active .fi-sidebar-item-label,
    .dark .fi-panel-student .fi-sidebar-item-active .fi-sidebar-item-label,
    .dark .fi-panel-student .fi-sidebar-item.fi-active .fi-sidebar-item-icon,
    .dark .fi-panel-student .fi-sidebar-item-active .fi-sidebar-item-icon {
        color: #ddd6fe !important;
    }

    /* Editorial cards & containers */
    .fi-panel-student .fi-section,
    .fi-panel-student .fi-ta-ctn,
    .fi-panel-student .fi-wi-stats-overview-stat,
    .fi-panel-student .edtech-card,
    .fi-panel-student .hub-card:not(.hub-card-dark) {
        border-radius: 1.35rem !important;
        border: 1px solid #ede9fe !important;
        box-shadow: 0 12px 32px -18px rgba(91, 33, 182, 0.14) !important;
    }

    .dark .fi-panel-student .fi-section,
    .dark .fi-panel-student .fi-ta-ctn,
    .dark .fi-panel-student .fi-wi-stats-overview-stat,
    .dark .fi-panel-student .edtech-card,
    .dark .fi-panel-student .hub-card:not(.hub-card-dark) {
        background: #171329 !important;
        border-color: #2a2447 !important;
        box-shadow: 0 10px 28px -12px rgba(0, 0, 0, 0.5) !important;
    }

    /* Purple Primary Buttons & Orange Accent Buttons */
    .fi-panel-student .fi-btn-color-primary,
    .fi-panel-student .fi-color-primary.fi-btn,
    .fi-panel-student .fi-btn.fi-color-primary,
    .fi-panel-student [data-color="primary"].fi-btn,
    .fi-panel-student .hub-btn-primary,
    .fi-panel-student .et-btn-purple,
    .fi-panel-student :is(.fi-form-actions, .fi-sc-actions, #content\.form-actions) button[type="submit"]:not(.fi-btn-color-gray):not(.fi-btn-color-danger),
    .fi-panel-student .fi-modal-footer-actions button[type="submit"]:not(.fi-btn-color-gray):not(.fi-btn-color-danger) {
        background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%) !important;
        color: #ffffff !important;
        border-color: #7c3aed !important;
        box-shadow: 0 8px 20px -6px rgba(124, 58, 237, 0.45) !important;
    }

    .fi-panel-student .fi-btn-color-primary:hover,
    .fi-panel-student .fi-color-primary.fi-btn:hover,
    .fi-panel-student .fi-btn.fi-color-primary:hover,
    .fi-panel-student [data-color="primary"].fi-btn:hover,
    .fi-panel-student .hub-btn-primary:hover,
    .fi-panel-student .et-btn-purple:hover {
        background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%) !important;
        transform: translateY(-1px) !important;
        box-shadow: 0 12px 24px -6px rgba(124, 58, 237, 0.52) !important;
    }

    .fi-panel-student .et-btn-orange {
        background: linear-gradient(135deg, #fb923c 0%, #f97316 100%) !important;
        color: #ffffff !important;
        border-color: #f97316 !important;
        border-radius: 9999px !important;
        box-shadow: 0 8px 20px -6px rgba(249, 115, 22, 0.45) !important;
    }

    .fi-panel-student .et-btn-orange:hover {
        background: linear-gradient(135deg, #f97316 0%, #ea580c 100%) !important;
        transform: translateY(-1px) !important;
    }

    /* Top Search Bar & Inputs Focus */
    .fi-panel-student .hub-top-search {
        border-radius: 9999px !important;
        border: 1px solid #ddd6fe !important;
        background: #f9f8fe !important;
    }

    .fi-panel-student .hub-top-search:focus,
    .fi-panel-student .fi-input-wrp:focus-within {
        border-color: #7c3aed !important;
        box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.16) !important;
        background: #ffffff !important;
    }

    .dark .fi-panel-student .hub-top-search {
        border-color: #2a2447 !important;
        background: #1f1938 !important;
        color: #f5f3ff !important;
    }

    /* Pagination & NProgress */
    .fi-panel-student #nprogress .bar {
        background: linear-gradient(90deg, #7c3aed, #8b5cf6, #f97316) !important;
    }
</style>
