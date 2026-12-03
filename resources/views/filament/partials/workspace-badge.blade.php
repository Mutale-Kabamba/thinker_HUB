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
                @switch($panelId)
                    @case('admin')
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                        @break
                    @case('instructor')
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342" />
                        </svg>
                        @break
                    @case('parent')
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                        </svg>
                        @break
                    @case('contributor')
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                        </svg>
                        @break
                    @default
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                        </svg>
                @endswitch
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
