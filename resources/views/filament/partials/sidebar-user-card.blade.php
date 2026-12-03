@if ($user = auth()->user())
    @php
        $panel = filament()->getCurrentPanel();
        $panelId = $panel?->getId() ?? 'student';
        $avatarUrl = $user->getFilamentAvatarUrl();
        $initials = collect(explode(' ', trim((string) $user->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'TH';

        $roleSubtitle = match ($panelId) {
            'admin' => 'Administrator',
            'instructor' => 'Instructor',
            'parent' => 'Parent / Guardian',
            'contributor' => match ($user->role) {
                'blogger' => 'Blogger',
                'researcher' => 'Researcher',
                'employer' => 'Employer',
                default => 'Contributor',
            },
            default => trim((string) ($user->specialty ?: 'Student Learner')),
        };

        $settingsUrl = match ($panelId) {
            'parent' => route('filament.parent.pages.parent-settings'),
            'admin' => route('filament.admin.pages.settings'),
            'instructor' => route('filament.instructor.pages.settings'),
            'contributor' => route('filament.contributor.pages.settings'),
            default => route('filament.student.pages.settings'),
        };

        $logoutUrl = $panel?->getLogoutUrl() ?? route('logout');

        $switchLinks = collect([
            ['id' => 'admin', 'label' => 'Admin Portal', 'url' => '/manage', 'can' => $user->canSwitchToAdmin()],
            ['id' => 'instructor', 'label' => 'Instructor Hub', 'url' => '/teach', 'can' => $user->canSwitchToInstructor()],
            ['id' => 'student', 'label' => 'Student Portal', 'url' => '/learn', 'can' => $user->canSwitchToStudent()],
            ['id' => 'contributor', 'label' => 'Contributor Desk', 'url' => '/contribute', 'can' => $user->canSwitchToContributor()],
            ['id' => 'parent', 'label' => 'Parents Portal', 'url' => '/parent', 'can' => $user->canSwitchToParent()],
        ])->filter(fn (array $item): bool => $item['can'] && $item['id'] !== $panelId)->values();
    @endphp

    <div
        class="hub-sidebar-footer-wrap"
        x-data="{ menuOpen: false }"
        @click.outside="menuOpen = false"
        @keydown.escape.window="menuOpen = false"
    >
        {{-- Upward / flyout menu --}}
        <div
            x-show="menuOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-1 scale-95"
            class="hub-sidebar-user-popover"
            x-bind:class="{ 'is-collapsed-flyout': !$store.sidebar.isOpen }"
        >
            <a href="{{ $settingsUrl }}" class="hub-sidebar-popover-item" @click="menuOpen = false">
                <svg class="w-4 h-4 shrink-0 opacity-70" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                </svg>
                <span>Profile &amp; Settings</span>
            </a>

            <button
                type="button"
                class="hub-sidebar-popover-item w-full text-left"
                @click="
                    const isDark = document.documentElement.classList.contains('dark');
                    const nextTheme = isDark ? 'light' : 'dark';
                    window.dispatchEvent(new CustomEvent('theme-changed', { detail: nextTheme }));
                    menuOpen = false;
                "
            >
                <svg class="w-4 h-4 shrink-0 opacity-70" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                </svg>
                <span>Toggle Light / Dark</span>
            </button>

            @if ($switchLinks->isNotEmpty())
                <div class="hub-sidebar-popover-divider"></div>
                @foreach ($switchLinks as $link)
                    <a href="{{ $link['url'] }}" class="hub-sidebar-popover-item" @click="menuOpen = false">
                        <svg class="w-4 h-4 shrink-0 opacity-70" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                        </svg>
                        <span>{{ $link['label'] }}</span>
                    </a>
                @endforeach
            @endif

            <div class="hub-sidebar-popover-divider"></div>

            <form method="POST" action="{{ $logoutUrl }}">
                @csrf
                <button type="submit" class="hub-sidebar-popover-item is-danger w-full text-left">
                    <svg class="w-4 h-4 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                    </svg>
                    <span>Sign out</span>
                </button>
            </form>
        </div>

        {{-- Profile Pill Card (Expanded) & Stacked Dots+Avatar (Collapsed) --}}
        <button
            type="button"
            @click="menuOpen = !menuOpen"
            class="hub-sidebar-user-card"
            x-bind:class="{ 'is-collapsed': !$store.sidebar.isOpen }"
            aria-label="Account menu"
            x-bind:aria-expanded="menuOpen"
        >
            <span class="hub-sidebar-collapsed-dots" x-show="!$store.sidebar.isOpen" x-cloak aria-hidden="true">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                    <circle cx="6" cy="12" r="1.75" />
                    <circle cx="12" cy="12" r="1.75" />
                    <circle cx="18" cy="12" r="1.75" />
                </svg>
            </span>

            <span class="hub-sidebar-user-avatar">
                @if ($avatarUrl)
                    <img src="{{ $avatarUrl }}" alt="{{ $user->name }}" />
                @else
                    <span>{{ $initials }}</span>
                @endif
            </span>

            <span class="hub-sidebar-user-meta" x-show="$store.sidebar.isOpen" x-transition.opacity.duration.150ms>
                <span class="hub-sidebar-user-name">{{ $user->name }}</span>
                <span class="hub-sidebar-user-role">{{ $roleSubtitle }}</span>
            </span>

            <span class="hub-sidebar-user-dots" x-show="$store.sidebar.isOpen" aria-hidden="true">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                    <circle cx="6" cy="12" r="1.65" />
                    <circle cx="12" cy="12" r="1.65" />
                    <circle cx="18" cy="12" r="1.65" />
                </svg>
            </span>
        </button>
    </div>
@endif
