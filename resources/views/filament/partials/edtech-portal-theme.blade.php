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

        --color-brand-primary: #3b0764 !important;
        --color-brand-primary-hover: #2e1065 !important;
        --color-brand-secondary: #f97316 !important;

        --hub-bg: #f9f8fe !important;
        --hub-card: #ffffff !important;
        --hub-surface: #ffffff !important;
        --hub-surface-soft: #f5f3ff !important;
        --hub-border: #ede9fe !important;
        --hub-ink: #18181b !important;
        --hub-muted: #64748b !important;
        --hub-primary: #3b0764 !important;
        --hub-primary-ring: #7c3aed;
        --hub-primary-soft: #f3e8ff !important;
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

    /* =========================================================================
       MINIMAL FLOATING PILL SIDEBAR (LIGHT & DARK, EXPANDED & COLLAPSED RAIL)
       ========================================================================= */
    body.fi-body .fi-sidebar,
    body.fi-body .fi-main-sidebar {
        background: #fafafc !important;
        border-right: 1px solid #e6e4ef !important;
        transition: width 220ms cubic-bezier(0.22, 1, 0.36, 1),
                    min-width 220ms cubic-bezier(0.22, 1, 0.36, 1),
                    transform 250ms cubic-bezier(0.4, 0, 0.2, 1) !important;
    }

    .dark body.fi-body .fi-sidebar,
    .dark body.fi-body .fi-main-sidebar {
        background: #131218 !important;
        border-color: rgba(255, 255, 255, 0.08) !important;
    }

    @media (max-width: 1023px) {
        body.fi-body .fi-sidebar,
        body.fi-body .fi-main-sidebar {
            border-radius: 0 !important;
        }

        body.fi-body .fi-sidebar-header-ctn,
        body.fi-body .fi-sidebar-header,
        body.fi-body .fi-sidebar .fi-logo,
        body.fi-body .fi-sidebar a.fi-logo {
            display: none !important;
            height: 0 !important;
            min-height: 0 !important;
            padding: 0 !important;
            margin: 0 !important;
            border: none !important;
        }
    }

    @media (min-width: 1024px) {
        body.fi-body .fi-sidebar,
        body.fi-body .fi-main-sidebar {
            position: sticky !important;
            top: 4rem !important;
            height: calc(100dvh - 4rem) !important;
            max-height: calc(100dvh - 4rem) !important;
            margin: 0 !important;
            padding-bottom: 0 !important;
            border-radius: 0 !important;
            border-top: none !important;
            border-bottom: none !important;
            border-left: none !important;
            border-right: 1px solid #e6e4ef !important;
            box-shadow: none !important;
            overflow: visible !important;
        }

        .dark body.fi-body .fi-sidebar,
        .dark body.fi-body .fi-main-sidebar {
            border-right: 1px solid rgba(255, 255, 255, 0.08) !important;
            box-shadow: none !important;
        }

        body.fi-body .fi-sidebar.fi-sidebar-open,
        body.fi-body .fi-main-sidebar.fi-sidebar-open {
            width: 16rem !important;
            min-width: 16rem !important;
        }

        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open),
        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-main-sidebar:not(.fi-sidebar-open) {
            width: 4.35rem !important;
            min-width: 4.35rem !important;
        }
    }

    /* Sidebar top brand/workspace row + collapse toggle (pinned above scrollable nav) */
    body.fi-body .hub-sidebar-rail-head {
        padding: 0.75rem 0.75rem 0.65rem;
        margin: 0;
        border-bottom: 1px solid rgba(148, 163, 184, 0.16);
        flex-shrink: 0;
    }

    .dark body.fi-body .hub-sidebar-rail-head {
        border-bottom-color: rgba(255, 255, 255, 0.08);
    }

    body.fi-body .hub-sidebar-brand-row {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        min-height: 2.35rem;
    }

    body.fi-body .hub-sidebar-brand-row.is-collapsed {
        flex-direction: column;
        justify-content: center;
        gap: 0.45rem;
    }

    body.fi-body .hub-sidebar-brand-mark {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.1rem;
        height: 2.1rem;
        border-radius: 0.65rem;
        flex-shrink: 0;
        background: #18181b;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(24, 24, 27, 0.16);
    }

    .dark body.fi-body .hub-sidebar-brand-mark {
        background: #f4f4f5;
        color: #18181b;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
    }

    body.fi-body .hub-sidebar-brand-text {
        display: flex;
        flex-direction: column;
        min-width: 0;
        flex: 1 1 auto;
    }

    body.fi-body .hub-sidebar-brand-title {
        font-size: 0.82rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        line-height: 1.15;
        color: #18181b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dark body.fi-body .hub-sidebar-brand-title {
        color: #fafafa;
    }

    body.fi-body .hub-sidebar-brand-sub {
        font-size: 0.67rem;
        font-weight: 500;
        color: #71717a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dark body.fi-body .hub-sidebar-brand-sub {
        color: #a1a1aa;
    }

    body.fi-body .fi-sidebar .hub-sidebar-rail-toggle {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        width: 1.75rem;
        height: 1.75rem;
        border-radius: 9999px;
        border: 1px solid #e4e4e7;
        background: #ffffff;
        color: #52525b;
        flex-shrink: 0;
        cursor: pointer;
        transition: background-color 150ms ease, color 150ms ease, border-color 150ms ease;
    }

    body.fi-body .fi-sidebar .hub-sidebar-rail-toggle:hover {
        background: #f4f4f5;
        color: #18181b;
        border-color: #d4d4d8;
    }

    .dark body.fi-body .fi-sidebar .hub-sidebar-rail-toggle {
        border-color: rgba(255, 255, 255, 0.12);
        background: #1f1e26;
        color: #a1a1aa;
    }

    .dark body.fi-body .fi-sidebar .hub-sidebar-rail-toggle:hover {
        background: #2b2935;
        color: #ffffff;
    }

    /* Navigation scroll & group dividers */
    body.fi-body .fi-sidebar .fi-sidebar-nav {
        padding: 0.75rem 0.75rem !important;
        gap: 0.4rem !important;
        scrollbar-width: none !important;
        scrollbar-gutter: auto !important;
    }

    body.fi-body .fi-sidebar .fi-sidebar-nav::-webkit-scrollbar {
        width: 0px !important;
        height: 0px !important;
        display: none !important;
    }

    body.fi-body .fi-sidebar .fi-sidebar-nav-groups {
        margin-inline: 0 !important;
        gap: 0.65rem !important;
    }

    body.fi-body .fi-sidebar .fi-sidebar-group + .fi-sidebar-group {
        padding-top: 0.65rem !important;
        border-top: 1px solid rgba(148, 163, 184, 0.16) !important;
    }

    .dark body.fi-body .fi-sidebar .fi-sidebar-group + .fi-sidebar-group {
        border-top-color: rgba(255, 255, 255, 0.08) !important;
    }

    body.fi-body .fi-sidebar .fi-sidebar-group-btn {
        padding: 0.2rem 0.65rem 0.3rem !important;
        margin-top: 0 !important;
    }

    body.fi-body .fi-sidebar .fi-sidebar-group-label {
        font-size: 0.65rem !important;
        font-weight: 700 !important;
        letter-spacing: 0.1em !important;
        text-transform: uppercase !important;
        color: #9ca3af !important;
    }

    .dark body.fi-body .fi-sidebar .fi-sidebar-group-label {
        color: #71717a !important;
    }

    /* Pill Nav Items & Signature Outlined Active Pill */
    body.fi-body .fi-sidebar .fi-sidebar-item-btn {
        border-radius: 9999px !important;
        padding: 0.5rem 0.8rem !important;
        gap: 0.68rem !important;
        border: 1px solid transparent !important;
        background: transparent !important;
        color: #3f3f46 !important;
        box-shadow: none !important;
        transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease, box-shadow 160ms ease !important;
    }

    body.fi-body .fi-sidebar .fi-sidebar-item-btn .fi-sidebar-item-icon,
    body.fi-body .fi-sidebar .fi-sidebar-item-btn svg {
        color: #52525b !important;
        width: 1.15rem !important;
        height: 1.15rem !important;
    }

    body.fi-body .fi-sidebar .fi-sidebar-item-btn .fi-sidebar-item-label {
        color: inherit !important;
        font-size: 0.825rem !important;
        font-weight: 500 !important;
    }

    body.fi-body .fi-sidebar .fi-sidebar-item-btn:hover {
        background: rgba(124, 58, 237, 0.055) !important;
        color: #18181b !important;
    }

    body.fi-body .fi-sidebar .fi-sidebar-item-btn:hover svg {
        color: #18181b !important;
    }

    body.fi-body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
    body.fi-body .fi-sidebar .fi-sidebar-item-active > .fi-sidebar-item-btn,
    body.fi-body .fi-sidebar .fi-sidebar-item-button.fi-active,
    body.fi-body .fi-sidebar .fi-sidebar-item-button[aria-current="page"] {
        background: #ffffff !important;
        color: #18181b !important;
        border: 1px solid #d4d4de !important;
        box-shadow: 0 2px 8px -3px rgba(24, 24, 27, 0.1) !important;
    }

    body.fi-body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-label,
    body.fi-body .fi-sidebar .fi-sidebar-item-active > .fi-sidebar-item-btn .fi-sidebar-item-label {
        color: #18181b !important;
        font-weight: 600 !important;
    }

    body.fi-body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-icon,
    body.fi-body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn svg,
    body.fi-body .fi-sidebar .fi-sidebar-item-active > .fi-sidebar-item-btn svg {
        color: #6d28d9 !important;
    }

    .dark body.fi-body .fi-sidebar .fi-sidebar-item-btn {
        color: #d4d4d8 !important;
    }

    .dark body.fi-body .fi-sidebar .fi-sidebar-item-btn .fi-sidebar-item-icon,
    .dark body.fi-body .fi-sidebar .fi-sidebar-item-btn svg {
        color: #a1a1aa !important;
    }

    .dark body.fi-body .fi-sidebar .fi-sidebar-item-btn:hover {
        background: rgba(255, 255, 255, 0.06) !important;
        color: #ffffff !important;
    }

    .dark body.fi-body .fi-sidebar .fi-sidebar-item-btn:hover svg {
        color: #ffffff !important;
    }

    .dark body.fi-body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
    .dark body.fi-body .fi-sidebar .fi-sidebar-item-active > .fi-sidebar-item-btn,
    .dark body.fi-body .fi-sidebar .fi-sidebar-item-button.fi-active,
    .dark body.fi-body .fi-sidebar .fi-sidebar-item-button[aria-current="page"] {
        background: #1d1b24 !important;
        color: #ffffff !important;
        border: 1px solid rgba(255, 255, 255, 0.16) !important;
        box-shadow: 0 3px 10px -3px rgba(0, 0, 0, 0.5) !important;
    }

    .dark body.fi-body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-label,
    .dark body.fi-body .fi-sidebar .fi-sidebar-item-active > .fi-sidebar-item-btn .fi-sidebar-item-label {
        color: #ffffff !important;
        font-weight: 600 !important;
    }

    .dark body.fi-body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-icon,
    .dark body.fi-body .fi-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn svg,
    .dark body.fi-body .fi-sidebar .fi-sidebar-item-active > .fi-sidebar-item-btn svg {
        color: #c4b5fd !important;
    }

    /* Collapsed Desktop Icon-Rail Geometry (matches circular pill icons in mockup) */
    @media (min-width: 1024px) {
        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group-header,
        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group-btn,
        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group-button,
        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group-label,
        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-item-label,
        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-item-badge-ctn {
            display: none !important;
        }

        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group {
            margin-bottom: 0 !important;
        }

        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group + .fi-sidebar-group {
            padding-top: 0.55rem !important;
        }

        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group-items {
            display: flex !important;
            gap: 0.2rem !important;
        }

        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-nav {
            padding: 0.75rem 0.45rem !important;
            align-items: center !important;
        }

        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-nav-groups,
        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group,
        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group-items {
            width: 100% !important;
            align-items: center !important;
        }

        body.fi-body.fi-body-has-sidebar-collapsible-on-desktop .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-item-btn {
            width: 2.5rem !important;
            height: 2.5rem !important;
            padding: 0 !important;
            margin-inline: auto !important;
            justify-content: center !important;
            border-radius: 9999px !important;
        }
    }

    /* Circular Numeric Badges in Sidebar */
    body.fi-body .fi-sidebar .fi-sidebar-item-badge-ctn .fi-badge {
        min-width: 1.35rem !important;
        height: 1.35rem !important;
        padding: 0 0.36rem !important;
        border-radius: 9999px !important;
        font-size: 0.68rem !important;
        font-weight: 700 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        background: #e4e4e7 !important;
        color: #3f3f46 !important;
        box-shadow: none !important;
        border: none !important;
    }

    .dark body.fi-body .fi-sidebar .fi-sidebar-item-badge-ctn .fi-badge {
        background: #27272f !important;
        color: #e4e4e7 !important;
    }

    /* Bottom Pinned User Profile Pill Card */
    body.fi-body .hub-sidebar-footer-wrap {
        position: relative;
        padding: 0.5rem 0.75rem 0.75rem;
        margin-top: auto;
    }

    body.fi-body .hub-sidebar-user-card {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        width: 100%;
        padding: 0.5rem 0.65rem;
        border-radius: 1rem;
        background: #ededf1;
        border: 1px solid rgba(24, 24, 27, 0.05);
        color: #18181b;
        text-align: left;
        cursor: pointer;
        transition: background-color 160ms ease, border-color 160ms ease;
    }

    body.fi-body .hub-sidebar-user-card:hover {
        background: #e5e5eb;
    }

    body.fi-body .hub-sidebar-user-card.is-collapsed {
        flex-direction: column;
        justify-content: center;
        gap: 0.35rem;
        padding: 0.45rem 0.25rem;
        background: transparent;
        border-color: transparent;
    }

    body.fi-body .hub-sidebar-user-card.is-collapsed:hover {
        background: rgba(124, 58, 237, 0.06);
    }

    .dark body.fi-body .hub-sidebar-user-card {
        background: #201e27;
        border-color: rgba(255, 255, 255, 0.07);
        color: #fafafa;
    }

    .dark body.fi-body .hub-sidebar-user-card:hover {
        background: #282532;
    }

    .dark body.fi-body .hub-sidebar-user-card.is-collapsed {
        background: transparent;
        border-color: transparent;
    }

    .dark body.fi-body .hub-sidebar-user-card.is-collapsed:hover {
        background: rgba(255, 255, 255, 0.06);
    }

    body.fi-body .hub-sidebar-collapsed-dots {
        color: #71717a;
        line-height: 1;
    }

    .dark body.fi-body .hub-sidebar-collapsed-dots {
        color: #a1a1aa;
    }

    body.fi-body .hub-sidebar-user-avatar {
        width: 2.15rem;
        height: 2.15rem;
        border-radius: 9999px;
        overflow: hidden;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 700;
        border: 1.5px solid rgba(255, 255, 255, 0.9);
    }

    .dark body.fi-body .hub-sidebar-user-avatar {
        border-color: rgba(255, 255, 255, 0.16);
    }

    body.fi-body .hub-sidebar-user-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    body.fi-body .hub-sidebar-user-meta {
        display: flex;
        flex-direction: column;
        min-width: 0;
        flex: 1 1 auto;
    }

    body.fi-body .hub-sidebar-user-name {
        font-size: 0.78rem;
        font-weight: 700;
        line-height: 1.2;
        color: inherit;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    body.fi-body .hub-sidebar-user-role {
        font-size: 0.67rem;
        font-weight: 500;
        color: #71717a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dark body.fi-body .hub-sidebar-user-role {
        color: #a1a1aa;
    }

    body.fi-body .hub-sidebar-user-dots {
        color: #71717a;
        flex-shrink: 0;
    }

    .dark body.fi-body .hub-sidebar-user-dots {
        color: #a1a1aa;
    }

    body.fi-body .hub-sidebar-user-popover {
        position: absolute;
        left: 0.75rem;
        right: 0.75rem;
        bottom: calc(100% + 0.25rem);
        z-index: 60;
        border-radius: 1rem;
        padding: 0.35rem;
        background: #ffffff;
        border: 1px solid #e4e4ec;
        box-shadow: 0 18px 40px -12px rgba(15, 23, 42, 0.22);
    }

    body.fi-body .hub-sidebar-user-popover.is-collapsed-flyout {
        left: calc(100% + 0.5rem);
        right: auto;
        bottom: 0.75rem;
        width: 13.5rem;
    }

    .dark body.fi-body .hub-sidebar-user-popover {
        background: #1b1922;
        border-color: rgba(255, 255, 255, 0.12);
        box-shadow: 0 20px 44px -12px rgba(0, 0, 0, 0.7);
    }

    body.fi-body .hub-sidebar-popover-item {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.5rem 0.65rem;
        border-radius: 0.65rem;
        font-size: 0.78rem;
        font-weight: 500;
        color: #27272a;
        cursor: pointer;
        text-decoration: none;
        transition: background-color 140ms ease, color 140ms ease;
    }

    body.fi-body .hub-sidebar-popover-item:hover {
        background: #f4f4f7;
        color: #18181b;
    }

    .dark body.fi-body .hub-sidebar-popover-item {
        color: #e4e4e7;
    }

    .dark body.fi-body .hub-sidebar-popover-item:hover {
        background: rgba(255, 255, 255, 0.08);
        color: #ffffff;
    }

    body.fi-body .hub-sidebar-popover-item.is-danger {
        color: #e11d48;
    }

    .dark body.fi-body .hub-sidebar-popover-item.is-danger {
        color: #fb7185;
    }

    body.fi-body .hub-sidebar-popover-divider {
        height: 1px;
        margin: 0.25rem 0.35rem;
        background: rgba(148, 163, 184, 0.2);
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

    /* Deep Dark Purple Primary Buttons & Orange Accent Buttons */
    body.fi-body .fi-btn-color-primary,
    body.fi-body .fi-color-primary.fi-btn,
    body.fi-body .fi-btn.fi-color-primary,
    body.fi-body [data-color="primary"].fi-btn,
    body.fi-body .hub-btn-primary,
    body.fi-body .et-btn-purple,
    body.fi-body :is(.fi-form-actions, .fi-sc-actions, #content\.form-actions) button[type="submit"]:not(.fi-btn-color-gray):not(.fi-btn-color-danger),
    body.fi-body .fi-modal-footer-actions button[type="submit"]:not(.fi-btn-color-gray):not(.fi-btn-color-danger) {
        background: linear-gradient(135deg, #3b0764 0%, #2e1065 100%) !important;
        color: #ffffff !important;
        border-color: #2e1065 !important;
    }

    body.fi-body .fi-btn-color-primary:hover,
    body.fi-body .fi-color-primary.fi-btn:hover,
    body.fi-body .fi-btn.fi-color-primary:hover,
    body.fi-body [data-color="primary"].fi-btn:hover,
    body.fi-body .hub-btn-primary:hover,
    body.fi-body .et-btn-purple:hover {
        background: linear-gradient(135deg, #2e1065 0%, #1b083b 100%) !important;
        transform: translateY(-1px) !important;
    }

    body.fi-body .bg-\[\#7C3AED\],
    body.fi-body .bg-\[\#7c3aed\],
    body.fi-body .bg-\[\#6d28d9\],
    body.fi-body .bg-purple-600,
    body.fi-body .bg-purple-700 {
        background-color: #3b0764 !important;
    }

    body.fi-body .fi-modal-header {
        border-bottom-color: rgba(59, 7, 100, 0.14) !important;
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
        background: linear-gradient(90deg, #3b0764, #4c1d95, #f97316) !important;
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

    /* Landscape Tablets (1024px - 1279px): compact expanded sidebar so main workspace breathes */
    @media (min-width: 1024px) and (max-width: 1279px) {
        body.fi-body .fi-sidebar.fi-sidebar-open,
        body.fi-body .fi-main-sidebar.fi-sidebar-open {
            width: 15.25rem !important;
            min-width: 15.25rem !important;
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

    /* System-wide flat UI across portals: kill all shadows cleanly */
    :root,
    .dark {
        --tw-shadow: 0 0 #0000 !important;
        --tw-shadow-colored: 0 0 #0000 !important;
        --tw-drop-shadow: drop-shadow(0 0 #0000) !important;
    }

    body.fi-body *,
    body.fi-body *::before,
    body.fi-body *::after {
        --tw-shadow: 0 0 #0000 !important;
        --tw-shadow-colored: 0 0 #0000 !important;
        --tw-drop-shadow: drop-shadow(0 0 #0000) !important;
        box-shadow: none !important;
        text-shadow: none !important;
    }
</style>
