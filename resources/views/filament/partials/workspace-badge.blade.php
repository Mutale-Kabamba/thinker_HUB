@php
    $panelId = filament()->getCurrentPanel()?->getId();
    $user = auth()->user();

    $roleInfo = match ($panelId) {
        'admin' => [
            'label' => 'Admin Workspace',
            'short' => 'Admin',
            'icon' => 'fa-shield-halved',
            'color' => '#6d28d9',
            'bg' => 'rgba(124, 58, 237, 0.1)',
            'border' => 'rgba(139, 92, 246, 0.28)',
            'dot' => '#7c3aed',
        ],
        'instructor' => [
            'label' => 'Instructor Workspace',
            'short' => 'Instructor',
            'icon' => 'fa-chalkboard-user',
            'color' => '#ea580c',
            'bg' => 'rgba(249, 115, 22, 0.1)',
            'border' => 'rgba(249, 115, 22, 0.28)',
            'dot' => '#f97316',
        ],
        'student' => [
            'label' => 'Student Portal',
            'short' => 'Student',
            'icon' => 'fa-graduation-cap',
            'color' => '#6d28d9',
            'bg' => 'rgba(124, 58, 237, 0.1)',
            'border' => 'rgba(139, 92, 246, 0.28)',
            'dot' => '#7c3aed',
        ],
        'contributor' => match ($user?->role) {
            'blogger' => [
                'label' => 'Blogger Workspace',
                'short' => 'Blogger',
                'icon' => 'fa-pen-nib',
                'color' => '#7c3aed',
                'bg' => 'rgba(124, 58, 237, 0.08)',
                'border' => 'rgba(124, 58, 237, 0.2)',
                'dot' => '#8b5cf6',
            ],
            'researcher' => [
                'label' => 'Researcher Workspace',
                'short' => 'Researcher',
                'icon' => 'fa-flask-vial',
                'color' => '#ea580c',
                'bg' => 'rgba(249, 115, 22, 0.09)',
                'border' => 'rgba(249, 115, 22, 0.25)',
                'dot' => '#f97316',
            ],
            'employer' => [
                'label' => 'Employer Workspace',
                'short' => 'Employer',
                'icon' => 'fa-briefcase',
                'color' => '#4f46e5',
                'bg' => 'rgba(79, 70, 229, 0.09)',
                'border' => 'rgba(79, 70, 229, 0.24)',
                'dot' => '#6366f1',
            ],
            default => [
                'label' => 'Contributor Portal',
                'short' => 'Contributor',
                'icon' => 'fa-sparkles',
                'color' => '#6d28d9',
                'bg' => 'rgba(124, 58, 237, 0.1)',
                'border' => 'rgba(139, 92, 246, 0.28)',
                'dot' => '#7c3aed',
            ],
        },
        'parent' => [
            'label' => 'Parents Portal',
            'short' => 'Parent',
            'icon' => 'fa-user-group',
            'color' => '#6d28d9',
            'bg' => 'rgba(124, 58, 237, 0.1)',
            'border' => 'rgba(249, 115, 22, 0.28)',
            'dot' => '#f97316',
        ],
        default => [
            'label' => ucfirst((string) $panelId) . ' Portal',
            'short' => ucfirst((string) $panelId),
            'icon' => 'fa-user',
            'color' => '#475569',
            'bg' => 'rgba(71, 85, 105, 0.08)',
            'border' => 'rgba(71, 85, 105, 0.2)',
            'dot' => '#64748b',
        ],
    };

    $position = $position ?? 'topbar';
@endphp

@if ($position === 'sidebar')
    <div class="hub-sidebar-rail-head" x-data="{}">
        <div
            class="hub-sidebar-brand-row"
            x-bind:class="{ 'is-collapsed': !$store.sidebar.isOpen }"
        >
            <div class="hub-sidebar-brand-mark" title="{{ $roleInfo['label'] }}">
                <i class="fa-solid {{ $roleInfo['icon'] }}" style="font-size: 0.9rem;"></i>
            </div>

            <div class="hub-sidebar-brand-text" x-show="$store.sidebar.isOpen" x-transition.opacity.duration.150ms>
                <span class="hub-sidebar-brand-title">{{ strtoupper($roleInfo['short']) }}</span>
                <span class="hub-sidebar-brand-sub">{{ $roleInfo['label'] }}</span>
            </div>

            <button
                type="button"
                x-on:click="$store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open()"
                class="hub-sidebar-rail-toggle hidden lg:inline-flex"
                x-bind:aria-label="$store.sidebar.isOpen ? 'Collapse navigation rail' : 'Expand navigation rail'"
                x-bind:title="$store.sidebar.isOpen ? 'Collapse rail' : 'Expand rail'"
            >
                <svg x-show="$store.sidebar.isOpen" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                <svg x-show="!$store.sidebar.isOpen" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        </div>

        <button
            type="button"
            x-on:click="$store.sidebar.isOpen = false; $store.sidebar.close(); document.querySelectorAll('.fi-sidebar, .fi-main-sidebar').forEach(el => el.classList.remove('fi-sidebar-open'))"
            class="hub-sidebar-mobile-close lg:hidden fixed top-3 right-3 z-9999 flex items-center justify-center w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white border border-slate-200/80 dark:border-slate-700/80 shadow-xs cursor-pointer transition-all active:scale-95"
            aria-label="Close navigation"
            title="Close navigation"
        >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
@else
    <div class="hub-topbar-badge hidden md:flex items-center gap-1.5 py-1 px-2.5 rounded-lg text-xs font-semibold tracking-wide shadow-2xs"
         style="background: {{ $roleInfo['bg'] }}; color: {{ $roleInfo['color'] }}; border: 1px solid {{ $roleInfo['border'] }};">
        <span class="hub-badge-dot inline-block w-1.5 h-1.5 rounded-full"
              style="background: {{ $roleInfo['dot'] ?? $roleInfo['color'] }};"></span>
        <i class="fa-solid {{ $roleInfo['icon'] }} text-[10px]"></i>
        <span>{{ $roleInfo['label'] }}</span>
    </div>
@endif
