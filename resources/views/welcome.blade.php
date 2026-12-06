<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('partials.seo-meta', [
        'title' => 'think.er HUB | Teach Tomorrow\'s Skills Today',
        'description' => 'Tutors can publish and manage curated courses, while learners enroll to upskill through practical training.',
        'keywords' => 'course platform, tutor courses, learner upskilling, course registration, thinker hub',
        'type' => 'website',
    ])
    <link rel="preload" as="image" href="{{ asset('images/hero/img/6.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.pwa-register')
</head>
<body class="public-layout hub-public bg-white text-slate-900 font-sans antialiased" x-data="{ mobileMenu: false, activeCategoryDot: 0 }">

    @include('partials.app-preloader')
    @include('partials.public-header')

    <main class="overflow-x-clip">
        {{-- ================================================================= --}}
        {{-- 1. FULL-BLEED ATMOSPHERIC PURPLE HERO (SPLIT TEXT + PORTRAIT)     --}}
        {{-- ================================================================= --}}
        <section
            class="relative overflow-hidden w-full"
            style="background: radial-gradient(58% 58% at 74% 48%, rgba(139, 92, 246, 0.52) 0%, rgba(109, 40, 217, 0.28) 44%, rgba(30, 27, 75, 0) 76%), radial-gradient(45% 45% at 16% 20%, rgba(167, 139, 250, 0.25) 0%, transparent 72%), radial-gradient(35% 35% at 88% 22%, rgba(249, 115, 22, 0.16) 0%, transparent 70%), linear-gradient(165deg, #4c1d95 0%, #311068 52%, #1e1338 100%);"
        >
            {{-- Soft Atmospheric Misty Glow Orbs --}}
            <div class="pointer-events-none absolute -top-24 left-1/4 h-72 w-72 rounded-full opacity-30" style="background: radial-gradient(circle, rgba(196, 181, 253, 0.5) 0%, transparent 70%); filter: blur(42px);" aria-hidden="true"></div>
            <div class="pointer-events-none hidden sm:block absolute bottom-6 right-16 h-72 w-72 rounded-full opacity-35" style="background: radial-gradient(circle, rgba(251, 146, 60, 0.28) 0%, transparent 70%); filter: blur(50px);" aria-hidden="true"></div>

            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="grid items-end gap-8 lg:grid-cols-12 lg:gap-10">
                    {{-- Left Column: Headline, Subtitle & CTAs --}}
                    <div class="lg:col-span-7 pt-10 pb-4 sm:pt-14 sm:pb-8 lg:py-20 text-center lg:text-left self-center">
                        <h1 class="et-serif text-3xl sm:text-5xl lg:text-[3.35rem] font-extrabold leading-[1.15] tracking-tight text-white">
                            Teaching &amp; Learning <span style="color: #fb923c;">tomorrow's</span><br class="hidden sm:inline">
                            <span style="color: #ddd6fe;">skills today</span>
                        </h1>

                        <p class="mt-4 sm:mt-5 max-w-xl mx-auto lg:mx-0 text-xs sm:text-sm lg:text-[15px] text-purple-100/85 leading-relaxed">
                            Provides you with the latest online learning system, live instructor cohorts, and interactive SCORM material that help your career grow.
                        </p>

                        {{-- Dual Pill CTAs --}}
                        <div class="mt-7 sm:mt-8 flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3 sm:gap-4">
                            <a href="{{ route('landing.instructors.apply') }}" class="et-btn-orange w-full sm:w-auto inline-flex items-center justify-center gap-2 px-7 py-3.5 text-xs sm:text-sm font-bold shadow-lg">
                                <span>Join as Instructor</span>
                            </a>

                            <a href="{{ route('register') }}" class="et-btn-purple w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3.5 text-xs sm:text-sm font-bold border border-white/30 shadow-lg">
                                <span>Join as Student</span>
                            </a>
                        </div>
                    </div>

                    {{-- Right Column: Large Borderless Featured Human Portrait --}}
                    <div class="lg:col-span-5 flex items-end justify-center lg:justify-end pt-2 lg:pt-6 select-none">
                        <img
                            src="{{ asset('images/hero/img/6.png') }}"
                            fetchpriority="high"
                            decoding="async"
                            alt="Student learning on think.er HUB"
                            class="relative z-10 h-80 sm:h-[420px] lg:h-[520px] w-auto max-w-none object-contain object-bottom drop-shadow-[0_24px_38px_rgba(15,23,42,0.45)]"
                        >
                    </div>
                </div>
            </div>
        </section>

        {{-- Monochrome Ecosystem / Capability Strip --}}
        <section class="w-full bg-white border-b border-purple-100/80 py-6 sm:py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 flex flex-wrap items-center justify-center gap-7 sm:gap-12 lg:gap-16 text-slate-400 select-none">
                <span class="pointer-events-none hidden sm:inline-block h-6 w-6 rotate-12 rounded border-4" style="border-color: #fef3c7;" aria-hidden="true"></span>
                <div class="inline-flex items-center gap-2 text-sm sm:text-base font-extrabold tracking-tight text-slate-400/90 hover:text-slate-600 transition">
                    <i class="fa-solid fa-cube text-sm"></i>
                    <span>SCORM 2004</span>
                </div>
                <div class="inline-flex items-center gap-2 text-sm sm:text-base font-extrabold tracking-tight text-slate-400/90 hover:text-slate-600 transition">
                    <i class="fa-brands fa-gitlab text-sm"></i>
                    <span>xAPI Studio</span>
                </div>
                <div class="inline-flex items-center gap-2 text-sm sm:text-base font-extrabold tracking-tight text-slate-400/90 hover:text-slate-600 transition">
                    <i class="fa-solid fa-sun text-sm"></i>
                    <span>Live Cohorts</span>
                </div>
                <div class="inline-flex items-center gap-2 text-sm sm:text-base font-extrabold tracking-tight text-slate-400/90 hover:text-slate-600 transition">
                    <i class="fa-regular fa-comment-dots text-sm"></i>
                    <span>Candice AI</span>
                </div>
                <div class="inline-flex items-center gap-2 text-sm sm:text-base font-extrabold tracking-tight text-slate-400/90 hover:text-slate-600 transition">
                    <i class="fa-solid fa-award text-sm"></i>
                    <span>Verified Certs</span>
                </div>
            </div>
        </section>

        {{-- ================================================================= --}}
        {{-- 2. OUR MOST POPULAR COURSES (FULL-BLEED BAND)                     --}}
        {{-- ================================================================= --}}
        <section id="public-registration-section" class="w-full py-12 sm:py-16 relative" style="background-color: #f9f8fe;">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 relative">
                {{-- Soft Peach Decorative Triangle --}}
                <svg class="pointer-events-none hidden md:block absolute top-0 left-1/2 -translate-x-8 h-12 w-12 opacity-75" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                    <path d="M6 12L42 6L26 42L6 12Z" fill="#FED7AA"/>
                </svg>

                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
                    <div>
                        <h2 class="et-serif text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900">
                            Our Most <span style="color: #7c3aed;">Popular Courses</span>
                        </h2>
                        <p class="mt-2 text-xs sm:text-sm text-slate-500">
                            Let's join our best classes with our experienced instructors and institutes
                        </p>
                    </div>
                    <a href="{{ route('landing.courses') }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-slate-800 underline underline-offset-4 hover:text-purple-700 transition shrink-0">
                        <span>Explore Courses</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                    </a>
                </div>

                @php
                    $maxOpenStudents = (int) collect($courses)
                        ->filter(fn ($c) => $c->is_open_enrollment !== false)
                        ->max(fn ($c) => (int) ($c->enrollments_count ?: ($c->selected_participants_count ?? 0)));
                    $newestCourseId = (int) (collect($courses)
                        ->filter(fn ($c) => $c->is_open_enrollment !== false)
                        ->sortByDesc(fn ($c) => [$c->created_at?->timestamp ?? 0, (int) $c->id])
                        ->first()?->id ?? 0);
                @endphp

                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse ($courses as $course)
                        @include('partials.edtech-course-card', [
                            'course' => $course,
                            'cardIndex' => $loop->index,
                            'maxOpenStudents' => $maxOpenStudents,
                            'newestCourseId' => $newestCourseId,
                        ])
                    @empty
                        <div class="col-span-full py-16 text-center border-2 border-dashed border-purple-200 rounded-3xl bg-white">
                            <div class="w-14 h-14 rounded-full flex items-center justify-center mx-auto mb-3" style="background-color: #f5f3ff; color: #7c3aed;">
                                <i class="fa-solid fa-book-open text-lg"></i>
                            </div>
                            <p class="text-slate-600 font-semibold text-sm">New courses arriving shortly.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- ================================================================= --}}
        {{-- 3. EXPLORE TOP CATEGORIES                                         --}}
        {{-- ================================================================= --}}
        <section id="categories-section" class="py-14 sm:py-20 bg-white relative">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 relative">
                {{-- Soft Pastel Blue Decorative Circle --}}
                <span class="pointer-events-none hidden md:block absolute top-0 right-16 h-16 w-16 rounded-full" style="background-color: #e0f2fe;" aria-hidden="true"></span>

                <div class="text-center max-w-xl mx-auto">
                    <h2 class="et-serif text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900">
                        Explore <span style="color: #7c3aed;">Top Categories</span>
                    </h2>
                    <p class="mt-2 text-xs sm:text-sm text-slate-500">
                        Click on the categories and explore all practical tracks
                    </p>
                </div>

                @php
                    $topCategories = [
                        ['label' => 'Art & Design', 'icon' => 'fa-solid fa-pen-nib', 'bg' => '#2563eb'],
                        ['label' => 'Development', 'icon' => 'fa-solid fa-layer-group', 'bg' => '#f97316'],
                        ['label' => 'Communication', 'icon' => 'fa-solid fa-comments', 'bg' => '#ef4444'],
                        ['label' => 'Data & Finance', 'icon' => 'fa-solid fa-coins', 'bg' => '#10b981'],
                        ['label' => 'AI & Media', 'icon' => 'fa-solid fa-camera', 'bg' => '#3b82f6'],
                        ['label' => 'Office & Ops', 'icon' => 'fa-solid fa-chart-line', 'bg' => '#7c3aed'],
                    ];
                @endphp

                <div class="mt-10 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 sm:gap-5">
                    @foreach ($topCategories as $catIdx => $cat)
                        <a
                            href="{{ route('landing.courses') }}#courses-catalog"
                            @mouseenter="activeCategoryDot = {{ $catIdx % 3 }}"
                            class="group rounded-2xl border border-slate-100 bg-white p-5 text-center transition-all duration-200 hover:-translate-y-1 hover:border-purple-200"
                            style="box-shadow: 0 10px 28px -14px rgba(30, 27, 75, 0.08);"
                        >
                            <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full text-white shadow-sm group-hover:scale-105 transition-transform" style="background-color: {{ $cat['bg'] }};">
                                <i class="{{ $cat['icon'] }} text-base"></i>
                            </span>
                            <p class="mt-3.5 text-xs font-bold text-slate-800 group-hover:text-purple-700 transition-colors">{{ $cat['label'] }}</p>
                        </a>
                    @endforeach
                </div>

                {{-- Indicator Dots --}}
                <div class="mt-7 flex items-center justify-center gap-1.5">
                    <button type="button" @click="activeCategoryDot = 0" class="carousel-indicator-dot rounded-full transition-all" :style="activeCategoryDot === 0 ? 'width: 24px; background-color: #7c3aed;' : 'width: 8px; background-color: #ddd6fe;'" aria-label="Slide 1"></button>
                    <button type="button" @click="activeCategoryDot = 1" class="carousel-indicator-dot rounded-full transition-all" :style="activeCategoryDot === 1 ? 'width: 24px; background-color: #7c3aed;' : 'width: 8px; background-color: #ddd6fe;'" aria-label="Slide 2"></button>
                    <button type="button" @click="activeCategoryDot = 2" class="carousel-indicator-dot rounded-full transition-all" :style="activeCategoryDot === 2 ? 'width: 24px; background-color: #7c3aed;' : 'width: 8px; background-color: #ddd6fe;'" aria-label="Slide 3"></button>
                </div>
            </div>
        </section>

        {{-- ================================================================= --}}
        {{-- 3B. FEATURED OPPORTUNITIES, ARTICLES & BLOGS (ONE OF EACH)        --}}
        {{-- ================================================================= --}}
        <section id="featured-hub-section" class="w-full py-14 sm:py-20" style="background-color: #f9f8fe;">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
                    <div>
                        <h2 class="et-serif text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900">
                            Featured <span style="color: #7c3aed;">Opportunities, Articles &amp; Blogs</span>
                        </h2>
                        <p class="mt-2 text-xs sm:text-sm text-slate-500">
                            One handpicked opportunity, technical article, and community blog from Jobs &amp; Insights
                        </p>
                    </div>
                    <a href="{{ route('hub.index') }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-slate-800 underline underline-offset-4 hover:text-purple-700 transition shrink-0">
                        <span>Explore Jobs &amp; Insights</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                    </a>
                </div>

                @if (! empty($hubSpotlights))
                    <div class="grid gap-6 md:grid-cols-3">
                        @foreach ($hubSpotlights as $spot)
                            @if (! empty($spot['post']))
                                @include('partials.hub-post-card', [
                                    'post' => $spot['post'],
                                    'spotlightSlot' => $spot['slot'],
                                    'openVideoDirect' => false,
                                ])
                            @else
                                {{-- Legacy standalone Opportunity model fallback matching Jobs & Insights card layout --}}
                                <article class="group bg-white rounded-3xl p-4 border border-emerald-200/80 hover:border-emerald-400 transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">
                                    <div>
                                        <a
                                            href="{{ $spot['url'] }}"
                                            @if (! empty($spot['external'])) target="_blank" rel="noopener noreferrer" @endif
                                            class="relative block h-44 sm:h-48 overflow-hidden rounded-2xl bg-emerald-950"
                                        >
                                            <img
                                                src="{{ asset('images/hero/office.png') }}"
                                                alt="{{ $spot['title'] }}"
                                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                            >
                                            <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/85 via-slate-900/20 to-transparent"></div>

                                            <span class="absolute top-2.5 left-2.5 bg-emerald-700 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">
                                                <i class="fa-solid fa-briefcase mr-1"></i> {{ $spot['badge'] }}
                                            </span>
                                            <span class="absolute top-2.5 right-2.5 bg-amber-400 text-slate-950 text-[10px] font-extrabold px-2.5 py-1 rounded-full">
                                                {{ $spot['meta'] }}
                                            </span>
                                            <div class="absolute bottom-2.5 left-2.5 right-2.5 flex items-center justify-between gap-2">
                                                <span class="bg-white/95 text-slate-900 text-[11px] font-extrabold px-2.5 py-1 rounded-lg truncate max-w-[75%] flex items-center gap-1.5">
                                                    <i class="fa-solid fa-building text-emerald-600 text-[10px] shrink-0"></i>
                                                    <span class="truncate">{{ $spot['author'] }}</span>
                                                </span>
                                            </div>
                                        </a>

                                        <div class="pt-3.5 px-1">
                                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 mb-1">
                                                {{ $spot['slot'] }}
                                            </p>
                                            <h3 class="text-base sm:text-[17px] font-extrabold text-slate-900 group-hover:text-emerald-700 transition-colors leading-snug line-clamp-2">
                                                <a href="{{ $spot['url'] }}" @if (! empty($spot['external'])) target="_blank" rel="noopener noreferrer" @endif>
                                                    {{ $spot['title'] }}
                                                </a>
                                            </h3>
                                            @if (! empty($spot['excerpt']))
                                                <p class="mt-2.5 text-xs text-slate-600 leading-relaxed line-clamp-2">
                                                    {{ $spot['excerpt'] }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="mt-4 pt-3 px-1 border-t border-emerald-50 flex items-center justify-between gap-2">
                                        <span class="text-xs text-slate-400 font-medium">{{ $spot['category'] }}</span>
                                        <a
                                            href="{{ $spot['url'] }}"
                                            @if (! empty($spot['external'])) target="_blank" rel="noopener noreferrer" @endif
                                            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-700 px-4 py-1.5 text-xs font-bold text-white hover:bg-emerald-800 transition-colors shrink-0"
                                        >
                                            <span>{{ $spot['cta'] }}</span>
                                            <i class="fa-solid {{ ! empty($spot['external']) ? 'fa-arrow-up-right-from-square' : 'fa-arrow-right' }} text-[10px]"></i>
                                        </a>
                                    </div>
                                </article>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="rounded-3xl border-2 border-dashed border-purple-200 bg-white py-12 px-6 text-center">
                        <p class="text-sm font-semibold text-slate-600">Fresh opportunities, articles, and blogs are published regularly in Jobs &amp; Insights.</p>
                        <a href="{{ route('hub.index') }}" class="mt-4 inline-flex items-center gap-2 rounded-full bg-[#7c3aed] px-6 py-2.5 text-xs font-bold text-white hover:opacity-90 transition">
                            Browse Jobs &amp; Insights <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                @endif
            </div>
        </section>

        {{-- ================================================================= --}}
        {{-- 4. VALUE PROPOSITION / RELEVANCE SPOTLIGHT                        --}}
        {{-- ================================================================= --}}
        <section id="value-proposition-section" class="py-12 sm:py-20 bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid items-center gap-10 lg:grid-cols-12">
                    {{-- Left Circular Collage --}}
                    <div class="lg:col-span-5 relative flex items-center justify-center py-4">
                        {{-- Floating Decorative Circles --}}
                        <span class="pointer-events-none absolute top-2 right-10 h-11 w-11 rounded-full" style="background-color: #e0f2fe;" aria-hidden="true"></span>
                        <span class="pointer-events-none absolute bottom-4 left-8 h-8 w-8 rounded-full" style="background-color: #fce7f3;" aria-hidden="true"></span>

                        {{-- Top-Left Secondary Mentor Avatar --}}
                        <div class="absolute top-0 left-4 sm:left-10 z-20 h-20 w-20 sm:h-24 sm:w-24 rounded-full p-1.5 bg-white shadow-lg border border-purple-100">
                            <div class="h-full w-full rounded-full overflow-hidden bg-purple-100">
                                <img src="{{ asset('images/hero/img/5.png') }}" alt="Mentor guiding students" class="h-full w-full object-cover object-top">
                            </div>
                        </div>

                        {{-- Primary Yellow Circle Portrait --}}
                        <div class="relative z-10 h-56 w-56 sm:h-68 sm:w-68 rounded-full p-2 bg-white shadow-xl border border-amber-100">
                            <div class="h-full w-full rounded-full overflow-hidden" style="background: linear-gradient(145deg, #facc15 0%, #f59e0b 100%);">
                                <img src="{{ asset('images/hero/img/7.png') }}" alt="Learner building practical digital skills" class="h-full w-full object-cover object-top">
                            </div>
                        </div>
                    </div>

                    {{-- Right Editorial Copy --}}
                    <div class="lg:col-span-7 text-center lg:text-left">
                        <h2 class="et-serif text-2xl sm:text-3xl lg:text-4xl font-extrabold leading-snug text-slate-900 max-w-xl mx-auto lg:mx-0">
                            The number one factor in<br class="hidden sm:inline">
                            <span style="color: #7c3aed;">relevance drives out resistance.</span>
                        </h2>

                        <div class="mt-5 flex flex-wrap items-center justify-center lg:justify-start gap-4 sm:gap-6 text-xs font-semibold text-slate-600">
                            <span class="inline-flex items-center gap-2">
                                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg" style="background-color: #fff7ed; color: #f97316;">
                                    <i class="fa-solid fa-chalkboard-user text-xs"></i>
                                </span>
                                <span>Live Mentorship</span>
                            </span>
                            <span class="inline-flex items-center gap-2">
                                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg" style="background-color: #f5f3ff; color: #7c3aed;">
                                    <i class="fa-solid fa-briefcase text-xs"></i>
                                </span>
                                <span>Career-Oriented</span>
                            </span>
                            <span class="inline-flex items-center gap-2">
                                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg" style="background-color: #ecfdf5; color: #10b981;">
                                    <i class="fa-solid fa-lightbulb text-xs"></i>
                                </span>
                                <span>Practical Labs</span>
                            </span>
                        </div>

                        <p class="mt-5 text-xs sm:text-sm leading-relaxed text-slate-500 max-w-xl mx-auto lg:mx-0">
                            From tutor-led cohorts to interactive self-paced SCORM &amp; xAPI modules, think.er HUB brings structured schedules, hands-on assignments, real-time progress tracking, and verified certificates together in one focused learning workspace.
                        </p>

                        <div class="mt-7 flex flex-wrap items-center justify-center lg:justify-start gap-3">
                            <a href="{{ route('landing.courses') }}" class="et-btn-purple inline-flex items-center justify-center px-7 py-3 text-xs sm:text-sm font-bold">
                                Learn More
                            </a>
                            <a href="{{ route('hub.index') }}" class="inline-flex items-center justify-center rounded-full border border-purple-200 bg-purple-50/50 px-6 py-3 text-xs sm:text-sm font-bold hover:bg-purple-100/60 transition" style="color: #6d28d9;">
                                Explore Knowledge Hub
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ================================================================= --}}
        {{-- 5. TESTIMONIALS & COMMUNITY REVIEWS                               --}}
        {{-- ================================================================= --}}
        <section class="py-14 sm:py-20" style="background-color: #f9f8fe;">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 relative">
                {{-- Decorative Soft Mint Triangle --}}
                <svg class="pointer-events-none hidden md:block absolute top-2 right-20 h-10 w-10 opacity-75" viewBox="0 0 40 40" fill="none" aria-hidden="true">
                    <path d="M20 4L36 34H4L20 4Z" fill="#BBF7D0"/>
                </svg>

                <div class="text-center max-w-xl mx-auto mb-10">
                    <h2 class="et-serif text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900">
                        Testimonials
                    </h2>
                    <p class="mt-2 text-xs sm:text-sm text-slate-500">
                        What our students and community say about us
                    </p>
                </div>

                <livewire:reviews.review-list target-type="platform" target-title="thinker_HUB Community" />
            </div>
        </section>

        <livewire:reviews.submit-review-modal />
    </main>

    @include('partials.public-footer')

    @include('partials.course-selection-modal')
    @include('partials.legal-modals')
</body>
</html>
