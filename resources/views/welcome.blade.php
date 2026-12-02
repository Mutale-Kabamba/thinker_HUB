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
        {{-- 1. FRAMED EDITORIAL HERO SECTION                                  --}}
        {{-- ================================================================= --}}
        <section class="pt-6 sm:pt-10 pb-10 sm:pb-14 bg-white relative">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="relative rounded-[2rem] sm:rounded-[2.5rem] border-2 px-5 sm:px-12 lg:px-16 pt-10 sm:pt-14 pb-12 sm:pb-14 text-center" style="border-color: #ddd6fe; background: radial-gradient(700px 280px at 50% 0%, rgba(139, 92, 246, 0.05), transparent 70%), #ffffff;">

                    {{-- Decorative Lavender Quarter-Arc (Top-Right) --}}
                    <svg class="pointer-events-none hidden sm:block absolute -top-5 -right-5 h-28 w-28" viewBox="0 0 120 120" fill="none" aria-hidden="true">
                        <path d="M22 20C22 63.0782 56.9218 98 100 98" stroke="#DDD6FE" stroke-width="22" stroke-linecap="round"/>
                    </svg>

                    {{-- Editorial Serif Headline --}}
                    <div class="mx-auto max-w-3xl relative z-10">
                        <h1 class="et-serif text-3xl sm:text-5xl lg:text-[3.35rem] font-extrabold leading-[1.16] text-slate-900">
                            Teaching in the Internet age<br class="hidden sm:inline">
                            means we must teach <span style="color: #f97316;">tomorrow's</span><br class="hidden sm:inline">
                            <span class="relative inline-block" style="color: #7c3aed;">
                                skills today
                                {{-- Hand-drawn curved lavender arrow --}}
                                <svg class="hidden md:block absolute -right-24 top-1/2 -translate-y-1/2 w-20 h-10" viewBox="0 0 90 44" fill="none" aria-hidden="true">
                                    <path d="M84 6C66 24 38 32 8 33M8 33L18 25M8 33L17 40" stroke="#C4B5FD" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                        </h1>

                        <p class="mx-auto mt-5 max-w-xl text-xs sm:text-sm lg:text-[15px] text-slate-500 leading-relaxed">
                            Provides you with the latest online learning system, live instructor cohorts, and interactive SCORM material that help your career grow.
                        </p>
                    </div>

                    {{-- Flanking Circular Portraits + Dual Pill CTAs --}}
                    <div class="mt-9 sm:mt-10 relative flex flex-col sm:flex-row items-center justify-center gap-3.5 sm:gap-5 z-10">
                        {{-- Left Circular Instructor Portrait (Desktop) --}}
                        <div class="hidden lg:flex absolute -left-8 -bottom-16 h-32 w-32 rounded-full p-1.5 bg-white shadow-md items-center justify-center" style="border: 2px solid #e0e7ff;">
                            <div class="h-full w-full rounded-full overflow-hidden" style="background: linear-gradient(145deg, #e0f2fe 0%, #dbeafe 100%);">
                                <img src="{{ asset('images/hero/img/4.png') }}" alt="Instructor on think.er HUB" class="h-full w-full object-cover object-top">
                            </div>
                        </div>

                        {{-- Subtle Connector Line Behind Buttons --}}
                        <div class="pointer-events-none hidden md:flex items-center justify-between absolute inset-x-28 top-1/2 -translate-y-1/2 -z-10" aria-hidden="true">
                            <span class="h-2.5 w-2.5 rotate-45 border-t-2 border-r-2" style="border-color: #ddd6fe;"></span>
                            <div class="flex-1 border-t-2" style="border-color: #ede9fe;"></div>
                            <span class="h-2.5 w-2.5 -rotate-135 border-t-2 border-r-2" style="border-color: #ddd6fe;"></span>
                        </div>

                        <a href="{{ route('landing.instructors.apply') }}" class="et-btn-orange w-full sm:w-auto inline-flex items-center justify-center gap-2 px-7 py-3.5 text-xs sm:text-sm font-bold">
                            <span>Join as Instructor</span>
                        </a>

                        <a href="{{ route('register') }}" class="et-btn-purple w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3.5 text-xs sm:text-sm font-bold">
                            <span>Join as Student</span>
                        </a>

                        {{-- Right Circular Student Portrait (Desktop) --}}
                        <div class="hidden lg:flex absolute -right-8 -bottom-16 h-32 w-32 rounded-full p-1.5 bg-white shadow-md items-center justify-center" style="border: 2px solid #fef08a;">
                            <div class="h-full w-full rounded-full overflow-hidden" style="background: linear-gradient(145deg, #facc15 0%, #fbbf24 100%);">
                                <img src="{{ asset('images/hero/img/6.png') }}" alt="Student learning on think.er HUB" class="h-full w-full object-cover object-top">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Monochrome Ecosystem / Capability Strip --}}
                <div class="mt-10 sm:mt-14 relative flex flex-wrap items-center justify-center gap-7 sm:gap-12 lg:gap-16 px-4 text-slate-400 select-none">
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
            </div>
        </section>

        {{-- ================================================================= --}}
        {{-- 2. OUR MOST POPULAR COURSES (3x2 GRID)                            --}}
        {{-- ================================================================= --}}
        <section id="public-registration-section" class="py-6 sm:py-10">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="relative rounded-[2rem] sm:rounded-[2.5rem] px-5 sm:px-8 lg:px-10 py-12 sm:py-16" style="background-color: #f9f8fe;">
                    {{-- Soft Peach Decorative Triangle --}}
                    <svg class="pointer-events-none hidden md:block absolute top-8 left-1/2 -translate-x-8 h-12 w-12 opacity-75" viewBox="0 0 48 48" fill="none" aria-hidden="true">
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
            </div>
        </section>

        {{-- ================================================================= --}}
        {{-- 3. EXPLORE TOP CATEGORIES                                         --}}
        {{-- ================================================================= --}}
        <section id="categories-section" class="py-14 sm:py-20 bg-white relative">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 relative">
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
        {{-- 4. VALUE PROPOSITION / RELEVANCE SPOTLIGHT                        --}}
        {{-- ================================================================= --}}
        <section id="value-proposition-section" class="py-12 sm:py-20 bg-white">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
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
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 relative">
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
