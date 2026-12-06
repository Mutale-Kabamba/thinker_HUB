@php
    $navItems = [
        ['label' => 'Home', 'route' => 'home', 'match' => 'home'],
        ['label' => 'Courses', 'route' => 'landing.courses', 'match' => 'landing.courses*'],
        ['label' => 'Network', 'route' => 'landing.instructors', 'match' => 'landing.instructors*'],
        ['label' => 'Jobs & Insights', 'route' => 'hub.index', 'match' => 'hub.*'],
        ['label' => 'Contact', 'route' => 'landing.contact', 'match' => 'landing.contact*'],
    ];

    $tickerAnnouncements = [];
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('promo_codes')) {
            $activePromos = \App\Models\PromoCode::query()
                ->active()
                ->with('course:id,title,code,is_active,is_open_enrollment')
                ->where(function ($q) {
                    $q->whereNotNull('course_id')
                        ->orWhere('discount_type', '!=', 'percentage')
                        ->orWhere('discount_value', '<', 100);
                })
                ->orderByRaw('CASE WHEN course_id IS NOT NULL THEN 0 ELSE 1 END')
                ->orderByDesc('discount_value')
                ->limit(5)
                ->get();

            foreach ($activePromos as $promo) {
                $discountLabel = $promo->isPercentage()
                    ? rtrim(rtrim(number_format((float) $promo->discount_value, 2), '0'), '.') . '% OFF'
                    : 'K' . number_format((float) $promo->discount_value, 0) . ' OFF';

                if ($promo->course && $promo->course->is_active && $promo->course->is_open_enrollment !== false) {
                    $tickerAnnouncements[] = [
                        'badge' => 'COURSE PROMO',
                        'badge_style' => 'background-color: #f97316; color: #ffffff;',
                        'icon' => 'fa-solid fa-tag',
                        'text' => "{$discountLabel} on {$promo->course->title}",
                        'code' => $promo->code,
                        'cta' => 'View Course',
                        'url' => route('landing.courses', ['promo' => $promo->code]) . '#courses-catalog',
                    ];
                } elseif (! $promo->course_id) {
                    $tickerAnnouncements[] = [
                        'badge' => 'SPECIAL OFFER',
                        'badge_style' => 'background-color: #fbbf24; color: #1e1b4b;',
                        'icon' => 'fa-solid fa-bolt',
                        'text' => $promo->description ?: "Save {$discountLabel} on eligible courses",
                        'code' => $promo->code,
                        'cta' => 'View Eligible Courses',
                        'url' => route('landing.courses', ['promo' => $promo->code]) . '#courses-catalog',
                    ];
                }
            }
        }
    } catch (\Throwable) {
        // Ignore if database is unavailable
    }

    $repeatsPerHalf = ! empty($tickerAnnouncements)
        ? max(2, (int) ceil(4 / count($tickerAnnouncements)))
        : 0;
@endphp

<header class="hub-public-header sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-purple-100/80" style="padding-top: env(safe-area-inset-top, 0px);">
    @if (! empty($tickerAnnouncements))
        <div class="hub-top-ticker overflow-hidden" style="background: linear-gradient(90deg, #2e1065 0%, #3b0764 50%, #1e0b42 100%); color: #ffffff; border-bottom: 1px solid rgba(255,255,255,0.12);">
            <div class="hub-ticker-viewport relative flex items-center h-8 overflow-hidden">
                <div class="hub-ticker-track flex items-center whitespace-nowrap">
                    @for ($copy = 0; $copy < 2; $copy++)
                        <div class="flex items-center shrink-0" @if ($copy === 1) aria-hidden="true" @endif>
                            @for ($rep = 0; $rep < $repeatsPerHalf; $rep++)
                                @foreach ($tickerAnnouncements as $item)
                                    <a href="{{ $item['url'] }}" class="group inline-flex items-center gap-2 px-6 text-[11px] leading-none transition-opacity hover:opacity-95" style="color: #ffffff;">
                                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9px] font-black uppercase tracking-wider" style="{{ $item['badge_style'] }}">
                                            <i class="{{ $item['icon'] }} text-[8px]"></i>
                                            <span>{{ $item['badge'] }}</span>
                                        </span>
                                        <span class="font-semibold" style="color: #f8fafc;">{{ $item['text'] }}</span>
                                        @if (! empty($item['code']))
                                            <span class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 font-mono text-[10px] font-extrabold tracking-wider" style="background-color: rgba(255,255,255,0.14); color: #fde047; border: 1px solid rgba(250, 204, 21, 0.45);">
                                                CODE: {{ $item['code'] }}
                                            </span>
                                        @endif
                                        <span class="font-bold group-hover:underline inline-flex items-center gap-1" style="color: #fdba74;">
                                            <span>{{ $item['cta'] }}</span>
                                            <i class="fa-solid fa-arrow-right text-[9px] transition-transform group-hover:translate-x-0.5"></i>
                                        </span>
                                    </a>
                                    <span class="text-[10px] select-none" style="color: #c4b5fd;">&bull;</span>
                                @endforeach
                            @endfor
                        </div>
                    @endfor
                </div>
            </div>
        </div>
    @endif

    <style>
        @keyframes hubTickerMarquee {
            0% { transform: translate3d(0, 0, 0); }
            100% { transform: translate3d(-50%, 0, 0); }
        }
        .hub-ticker-track {
            animation: hubTickerMarquee 34s linear infinite;
        }
        .hub-top-ticker:hover .hub-ticker-track {
            animation-play-state: paused;
        }
    </style>

    <div class="mx-auto flex max-w-7xl items-center justify-between gap-2.5 lg:gap-4 px-4 sm:px-6 lg:px-8 py-3.5">
        {{-- Brand Logo --}}
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2 lg:gap-2.5 text-slate-900 transition-opacity hover:opacity-90">
            <span class="inline-flex h-8 w-8 lg:h-9 lg:w-9 items-center justify-center rounded-full" style="background: linear-gradient(135deg, #4c1d95 0%, #2e1065 100%); color: #ffffff;">
                <i class="fa-solid fa-book-open-reader text-xs lg:text-sm"></i>
            </span>
            <span class="text-base lg:text-lg font-extrabold tracking-tight text-slate-900 whitespace-nowrap">
                think.er <span style="color: #3b0764;">HUB.</span>
            </span>
        </a>

        {{-- Center Clean Navigation --}}
        <nav class="hidden md:flex items-center gap-0.5 lg:gap-2 text-xs lg:text-[13px] font-semibold">
            @foreach ($navItems as $item)
                @php
                    $isActive = request()->routeIs($item['match']);
                @endphp
                <a
                    href="{{ route($item['route']) }}"
                    class="relative rounded-full px-2.5 lg:px-3.5 py-2 whitespace-nowrap transition-all {{ $isActive ? 'font-bold' : 'text-slate-600 hover:text-slate-900' }}"
                    style="{{ $isActive ? 'color: #3b0764; background-color: #f3e8ff;' : '' }}"
                >
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- Right Actions --}}
        <div class="hidden md:flex items-center gap-2 lg:gap-3 shrink-0">
            <button
                type="button"
                x-data="{ dark: document.documentElement.classList.contains('dark') }"
                @public-theme-changed.window="dark = ($event.detail?.theme === 'dark')"
                @click="dark = (window.__togglePublicTheme() === 'dark')"
                class="public-theme-toggle inline-flex h-9 w-9 items-center justify-center rounded-full border border-purple-200/80 bg-purple-50/70 text-[#3b0764] hover:bg-purple-100 transition cursor-pointer"
                :title="dark ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
                :aria-label="dark ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
            >
                <i x-show="!dark" class="fa-solid fa-moon text-xs"></i>
                <i x-show="dark" x-cloak class="fa-solid fa-sun text-xs text-amber-400"></i>
            </button>

            @auth
                <a
                    href="{{ route('dashboard') }}"
                    class="et-btn-purple inline-flex items-center gap-1.5 lg:gap-2 px-3.5 lg:px-5 py-2 text-xs font-bold whitespace-nowrap"
                >
                    <i class="fa-solid fa-gauge-high text-[11px]"></i>
                    <span>Dashboard ({{ \Illuminate\Support\Str::words(auth()->user()->name, 1, '') }})</span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 lg:px-4 py-2 text-xs font-semibold text-slate-600 hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 transition cursor-pointer whitespace-nowrap">
                        <i class="fa-solid fa-arrow-right-from-bracket text-[10px]"></i>
                        <span>Logout</span>
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="px-2.5 lg:px-3 py-2 text-xs lg:text-[13px] font-semibold text-slate-700 hover:text-purple-700 transition whitespace-nowrap">
                    Sign in
                </a>
                <a href="{{ route('enroll') }}" class="et-btn-purple inline-flex items-center justify-center px-3.5 lg:px-5 py-2 lg:py-2.5 text-xs font-bold whitespace-nowrap">
                    Enroll Now
                </a>
            @endauth
        </div>

        {{-- Mobile Theme Switcher + Hamburger --}}
        <div class="flex items-center gap-2 md:hidden shrink-0">
            <button
                type="button"
                x-data="{ dark: document.documentElement.classList.contains('dark') }"
                @public-theme-changed.window="dark = ($event.detail?.theme === 'dark')"
                @click="dark = (window.__togglePublicTheme() === 'dark')"
                class="public-theme-toggle inline-flex h-10 w-10 items-center justify-center rounded-xl border border-purple-200/80 bg-purple-50/70 text-[#3b0764] hover:bg-purple-100 transition cursor-pointer"
                :title="dark ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
                :aria-label="dark ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
            >
                <i x-show="!dark" class="fa-solid fa-moon text-sm"></i>
                <i x-show="dark" x-cloak class="fa-solid fa-sun text-sm text-amber-400"></i>
            </button>

            <button class="text-lg text-slate-700 p-2 rounded-xl border border-purple-100 bg-purple-50/50 hover:bg-purple-100/60 touch-target active:scale-95 transition" @click="mobileMenu = !mobileMenu" aria-label="Toggle menu">
                <i class="fa-solid" :class="mobileMenu ? 'fa-xmark' : 'fa-bars-staggered'"></i>
            </button>
        </div>
    </div>

    {{-- Mobile Navigation Drawer --}}
    <div class="border-t border-purple-100 bg-white md:bg-white/98 md:backdrop-blur-xl md:hidden max-h-[calc(100dvh-4.5rem)] overflow-y-auto safe-pb shadow-lg" x-show="mobileMenu" x-cloak x-transition>
        <nav class="flex flex-col gap-1.5 p-4 font-semibold text-slate-700">
            @foreach ($navItems as $item)
                @php
                    $isActive = request()->routeIs($item['match']);
                @endphp
                <a
                    href="{{ route($item['route']) }}"
                    class="rounded-xl px-4 min-h-[48px] flex items-center text-sm transition {{ $isActive ? 'font-bold' : 'text-slate-700 hover:bg-purple-50/60' }}"
                    style="{{ $isActive ? 'background-color: #f3e8ff; color: #3b0764;' : '' }}"
                    @click="mobileMenu = false"
                >{{ $item['label'] }}</a>
            @endforeach

            <div class="mt-3 pt-3 border-t border-slate-100 flex flex-col gap-2.5">
                @auth
                    <a
                        href="{{ route('dashboard') }}"
                        class="et-btn-purple inline-flex items-center justify-center gap-2 min-h-[48px] text-sm font-bold"
                        @click="mobileMenu = false"
                    >
                        <i class="fa-solid fa-gauge-high text-xs"></i>
                        <span>Open Dashboard</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-full border border-rose-200 bg-rose-50/70 min-h-[48px] text-sm font-bold text-rose-600">
                            <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
                            <span>Logout</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="w-full inline-flex items-center justify-center rounded-full border border-purple-200 bg-purple-50/50 min-h-[48px] text-center text-sm font-bold" style="color: #3b0764;" @click="mobileMenu = false">
                        Sign in
                    </a>
                    <a href="{{ route('enroll') }}" class="et-btn-purple inline-flex items-center justify-center w-full min-h-[48px] text-center text-sm font-bold" @click="mobileMenu = false">
                        Enroll Now
                    </a>
                @endauth
            </div>
        </nav>
    </div>
</header>
