<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @php
        $kType = '@' . 'type';
        $courseListItems = collect($courses ?? [])->values()->map(function ($c, $idx) use ($kType) {
            $slug = \Illuminate\Support\Str::slug($c->title ?: ($c->code ?: (string) $c->id));
            return [
                $kType => 'ListItem',
                'position' => $idx + 1,
                'name' => $c->title,
                'url' => route('landing.courses.show', ['course' => $c->id, 'slug' => $slug]),
            ];
        })->all();
    @endphp
    @include('partials.seo-meta', [
        'title' => 'Courses | think.er HUB',
        'description' => 'Explore curated courses created by tutors on think.er HUB and enroll in the practical digital learning path that helps you upskill.',
        'keywords' => 'curated courses, tutor-led learning, upskill Zambia, course enrollment, thinker hub courses',
        'type' => 'website',
        'url' => route('landing.courses'),
        'schema' => [
            $kType => 'ItemList',
            'name' => 'think.er HUB Courses Catalog',
            'itemListElement' => $courseListItems,
        ],
    ])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.pwa-register')
</head>
<body class="public-layout hub-public bg-white text-slate-900 font-sans antialiased" x-data="{ mobileMenu: false }">

    @include('partials.public-header')

    <main class="overflow-x-clip">
        {{-- Full-Bleed Page Hero --}}
        <section class="w-full py-10 sm:py-14 border-b border-purple-100 text-center" style="background: radial-gradient(650px 260px at 50% 0%, rgba(139, 92, 246, 0.08), transparent 70%), #ffffff;">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="text-xs font-extrabold uppercase tracking-[0.2em]" style="color: #f97316;">Curated Catalog</p>
                <h1 class="et-serif mt-3 text-3xl font-extrabold text-slate-900 sm:text-5xl">
                    Explore Our <span style="color: #7c3aed;">Popular Courses</span>
                </h1>
                <p class="mx-auto mt-3.5 max-w-2xl text-xs sm:text-sm text-slate-500 leading-relaxed">
                    Find tutor-created courses and interactive SCORM tracks, choose what fits your goals, and enroll with confidence.
                </p>
            </div>
        </section>

        {{-- Full-Bleed Courses Grid --}}
        <section id="courses-catalog" class="w-full py-10 sm:py-14" style="background-color: #f9f8fe;">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    @if (! empty($activePromoFilter))
                        <div class="mb-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 rounded-2xl p-4 sm:px-6 border" style="background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 100%); color: #ffffff; border-color: rgba(255,255,255,0.2);">
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-black uppercase tracking-wider" style="background-color: #f97316; color: #ffffff;">
                                    <i class="fa-solid fa-tag text-[10px]"></i>
                                    <span>PROMO ACTIVE: {{ $activePromoFilter->formattedDiscount() }}</span>
                                </span>
                                <span class="text-xs sm:text-sm font-semibold text-white">
                                    Showing {{ $courses->count() }} {{ \Illuminate\Support\Str::plural('course', $courses->count()) }} eligible for code
                                    <strong class="font-mono px-2 py-0.5 rounded ml-1" style="background-color: rgba(255,255,255,0.16); color: #fde047;">{{ $activePromoFilter->code }}</strong>
                                </span>
                            </div>
                            <a href="{{ route('landing.courses') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-1.5 text-xs font-bold transition hover:opacity-90 shrink-0" style="color: #6d28d9;">
                                <span>Show All Courses</span>
                                <i class="fa-solid fa-xmark text-[10px]"></i>
                            </a>
                        </div>
                    @endif

                    @php
                        $maxOpenStudents = (int) collect($courses)
                            ->filter(fn ($c) => $c->is_open_enrollment !== false)
                            ->max(fn ($c) => (int) ($c->enrollments_count ?: ($c->selected_participants_count ?? 0)));
                        $newestCourseId = (int) (collect($courses)
                            ->filter(fn ($c) => $c->is_open_enrollment !== false)
                            ->sortByDesc(fn ($c) => [$c->created_at?->timestamp ?? 0, (int) $c->id])
                            ->first()?->id ?? 0);
                        $publicCourseMeta = collect($courses)->map(static function ($c): array {
                            $fee = $c->isFreeCourse() ? 0.0 : (float) $c->getNumericFee();

                            return [
                                'id' => (int) $c->id,
                                'q' => strtolower(trim(($c->title ?? '') . ' ' . ($c->code ?? '') . ' ' . ($c->overview ?? '') . ' ' . strip_tags((string) ($c->description ?? '')))),
                                'free' => $c->isFreeCourse() || $fee <= 0,
                                'open' => $c->is_open_enrollment !== false,
                                'fee' => $fee,
                                'rating' => (float) ($c->average_rating ?? ($c->ratings_avg_rating ?? 0)),
                            ];
                        })->values()->all();
                    @endphp

                    <div
                        x-data="{
                            search: '',
                            filter: 'all',
                            sort: 'featured',
                            meta: @js($publicCourseMeta),
                            matches(item) {
                                const q = this.search.trim().toLowerCase();
                                if (q && !item.q.includes(q)) return false;
                                if (this.filter === 'free') return item.free;
                                if (this.filter === 'paid') return !item.free;
                                if (this.filter === 'open') return item.open;
                                return true;
                            },
                            matchesCourse(id) {
                                const item = this.meta.find(m => m.id === id);
                                return item ? this.matches(item) : true;
                            },
                            orderOfCourse(id) {
                                if (this.sort === 'featured') return 0;
                                const list = [...this.meta];
                                if (this.sort === 'fee_asc') list.sort((a, b) => a.fee - b.fee);
                                else if (this.sort === 'fee_desc') list.sort((a, b) => b.fee - a.fee);
                                else if (this.sort === 'rating') list.sort((a, b) => b.rating - a.rating);
                                const idx = list.findIndex(m => m.id === id);
                                return idx === -1 ? 0 : idx;
                            },
                            get filteredCount() {
                                return this.meta.filter(m => this.matches(m)).length;
                            },
                            resetCatalog() {
                                this.search = '';
                                this.filter = 'all';
                                this.sort = 'featured';
                            }
                        }"
                    >
                        {{-- Minimal Frameless Catalog Search, Segmented Filter & Sort Bar --}}
                        @if ($courses->isNotEmpty())
                            <div class="mb-6 sm:rounded-2xl sm:bg-white sm:p-3.5 sm:border sm:border-purple-100 sm:shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-2 sm:gap-3">
                                <div class="flex items-center gap-1.5 w-full lg:flex-1 min-w-0">
                                    <div class="relative flex-1 min-w-0">
                                        <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs pointer-events-none absolute left-3 top-1/2 -translate-y-1/2"></i>
                                        <input
                                            type="text"
                                            x-model="search"
                                            placeholder="Search courses by title, code, or skill..."
                                            class="w-full h-9 sm:h-10 rounded-full border border-purple-200/80 bg-white sm:bg-[#f9f8fe] pl-8 pr-7 py-1.5 text-xs sm:text-sm font-medium text-slate-800 placeholder-slate-400 shadow-2xs sm:shadow-none focus:bg-white focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 focus:outline-none transition"
                                        >
                                        <button type="button" x-show="search.length > 0" x-cloak @click="search = ''" aria-label="Clear search" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 cursor-pointer">
                                            <i class="fa-solid fa-circle-xmark text-xs"></i>
                                        </button>
                                    </div>

                                    <select x-model="sort" aria-label="Sort courses" class="shrink-0 h-9 sm:h-10 max-w-[6.75rem] sm:max-w-none rounded-full border border-purple-200/80 bg-white sm:bg-[#f9f8fe] px-2.5 sm:px-3 py-1 text-[11px] sm:text-xs font-bold text-slate-700 shadow-2xs sm:shadow-none focus:border-purple-500 focus:outline-none">
                                        <option value="featured">Featured</option>
                                        <option value="fee_asc">Fee: Low to High</option>
                                        <option value="fee_desc">Fee: High to Low</option>
                                        <option value="rating">Top Rated</option>
                                    </select>

                                    <span class="hidden sm:inline shrink-0 text-[11px] font-bold text-slate-500 whitespace-nowrap tabular-nums px-0.5">
                                        <span x-text="filteredCount"></span>/<span x-text="meta.length"></span>
                                    </span>

                                    <button type="button" x-show="search !== '' || filter !== 'all' || sort !== 'featured'" x-cloak @click="resetCatalog()" class="shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-full border border-slate-200 bg-white text-[11px] font-bold text-slate-600 hover:bg-slate-100 cursor-pointer" title="Reset filters">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>

                                <div class="grid grid-cols-4 sm:flex items-center gap-0.5 sm:gap-1.5 bg-[#efecfb] sm:bg-transparent p-1 sm:p-0 rounded-xl sm:rounded-none">
                                    <button type="button" @click="filter = 'all'" :class="filter === 'all' ? 'bg-white sm:bg-[#7c3aed] text-[#7c3aed] sm:text-white shadow-2xs sm:border-[#7c3aed]' : 'text-slate-600 sm:bg-slate-50 sm:text-slate-700 sm:border-slate-200 sm:hover:border-purple-300'" class="px-1.5 sm:px-3 py-1.5 sm:py-1.5 rounded-lg sm:rounded-full sm:border text-[11px] sm:text-xs font-bold transition cursor-pointer inline-flex items-center justify-center gap-1">
                                        <span>All</span> <span class="opacity-65 font-semibold tabular-nums" x-text="meta.length"></span>
                                    </button>
                                    <button type="button" @click="filter = 'free'" :class="filter === 'free' ? 'bg-white sm:bg-[#7c3aed] text-[#7c3aed] sm:text-white shadow-2xs sm:border-[#7c3aed]' : 'text-slate-600 sm:bg-slate-50 sm:text-slate-700 sm:border-slate-200 sm:hover:border-purple-300'" class="px-1.5 sm:px-3 py-1.5 sm:py-1.5 rounded-lg sm:rounded-full sm:border text-[11px] sm:text-xs font-bold transition cursor-pointer inline-flex items-center justify-center gap-1">
                                        <span>Free</span> <span class="opacity-65 font-semibold tabular-nums" x-text="meta.filter(m => m.free).length"></span>
                                    </button>
                                    <button type="button" @click="filter = 'paid'" :class="filter === 'paid' ? 'bg-white sm:bg-[#7c3aed] text-[#7c3aed] sm:text-white shadow-2xs sm:border-[#7c3aed]' : 'text-slate-600 sm:bg-slate-50 sm:text-slate-700 sm:border-slate-200 sm:hover:border-purple-300'" class="px-1.5 sm:px-3 py-1.5 sm:py-1.5 rounded-lg sm:rounded-full sm:border text-[11px] sm:text-xs font-bold transition cursor-pointer inline-flex items-center justify-center gap-1">
                                        <span>Paid</span> <span class="opacity-65 font-semibold tabular-nums" x-text="meta.filter(m => !m.free).length"></span>
                                    </button>
                                    <button type="button" @click="filter = 'open'" :class="filter === 'open' ? 'bg-white sm:bg-[#f97316] text-[#f97316] sm:text-white shadow-2xs sm:border-[#f97316]' : 'text-slate-600 sm:bg-slate-50 sm:text-slate-700 sm:border-slate-200 sm:hover:border-orange-300'" class="px-1.5 sm:px-3 py-1.5 sm:py-1.5 rounded-lg sm:rounded-full sm:border text-[11px] sm:text-xs font-bold transition cursor-pointer inline-flex items-center justify-center gap-1">
                                        <span>Open</span> <span class="opacity-65 font-semibold tabular-nums" x-text="meta.filter(m => m.open).length"></span>
                                    </button>
                                </div>
                            </div>
                        @endif

                        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            @forelse ($courses as $course)
                                <div x-show="matchesCourse({{ (int) $course->id }})" :style="'order:' + orderOfCourse({{ (int) $course->id }})" class="flex flex-col">
                                    @include('partials.edtech-course-card', [
                                        'course' => $course,
                                        'cardIndex' => $loop->index,
                                        'maxOpenStudents' => $maxOpenStudents,
                                        'newestCourseId' => $newestCourseId,
                                        'activePromoFilter' => $activePromoFilter ?? null,
                                    ])
                                </div>
                            @empty
                                <div class="col-span-full py-20 text-center border-2 border-dashed border-purple-200 rounded-3xl bg-white">
                                    <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-3" style="background-color: #f5f3ff; color: #7c3aed;">
                                        <i class="fa-solid fa-book-open text-xl"></i>
                                    </div>
                                    <p class="text-slate-500 font-semibold text-sm">No active courses available yet.</p>
                                </div>
                            @endforelse

                            @if ($courses->isNotEmpty())
                                <div x-show="filteredCount === 0" x-cloak class="col-span-full py-12 text-center border-2 border-dashed border-purple-200 rounded-3xl bg-white space-y-3">
                                    <p class="text-slate-700 font-bold text-sm">No courses match your search or selected filter.</p>
                                    <button type="button" @click="resetCatalog()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#7c3aed] text-white text-xs font-bold cursor-pointer">
                                        Reset Filters
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
            </div>
        </section>

        {{-- Student Reviews & User Ratings Section --}}
        <section class="py-12 lg:py-16 bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-8 text-center">
                    <span class="font-bold uppercase tracking-[0.2em] text-xs" style="color: #f97316;">Learner Experiences</span>
                    <h2 class="et-serif text-3xl font-extrabold text-slate-900 mt-2 sm:text-4xl">Testimonials</h2>
                    <p class="mt-2 text-slate-500 text-xs sm:text-sm">Explore verified reviews and rating distributions from students across the platform.</p>
                </div>

                <livewire:reviews.review-list target-type="platform" target-title="thinker_HUB Community" />
            </div>
        </section>

        <livewire:reviews.submit-review-modal />

        {{-- Full-Bleed Bottom Dual CTA Band --}}
        <section class="w-full py-12 lg:py-16 border-t border-purple-100" style="background-color: #f9f8fe;">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 flex flex-col lg:flex-row items-center justify-between gap-6 text-center lg:text-left">
                <div class="max-w-xl">
                    <h2 class="et-serif text-2xl lg:text-3xl font-extrabold leading-tight text-slate-900">
                        Learn new skills or launch the <span style="color: #7c3aed;">course you want to teach.</span>
                    </h2>
                    <p class="mt-2.5 text-xs sm:text-sm text-slate-500">Choose a curated course to upskill, or apply as an instructor to publish and manage your own course.</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3.5 w-full lg:w-auto shrink-0">
                    <a href="{{ route('landing.instructors.apply') }}" class="et-btn-orange px-7 py-3.5 text-xs sm:text-sm font-bold text-center">Join as Instructor</a>
                    <a href="{{ route('register') }}" class="et-btn-purple px-7 py-3.5 text-xs sm:text-sm font-bold text-center">Join as Student</a>
                </div>
            </div>
        </section>
    </main>

    @include('partials.public-footer')

    @include('partials.course-selection-modal')
    @include('partials.legal-modals')
</body>
</html>
