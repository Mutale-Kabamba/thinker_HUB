<x-filament-panels::page>
    @php
        $courseFilterMeta = collect($courses)->map(function ($course): array {
            $isPayable = (bool) ($course['is_payable'] ?? false);
            $feeOpts = $isPayable && is_array($course['fee_options'] ?? null) ? $course['fee_options'] : [];
            $posAmts = array_values(array_filter(array_map(static fn (array $o): float => (float) ($o['amount'] ?? 0), $feeOpts), static fn (float $a): bool => $a > 0));
            $fee = ! $isPayable ? 0.0 : (! empty($posAmts) ? (float) min($posAmts) : (float) ($course['fee_amount'] ?? 0));

            return [
                'id' => (int) $course['id'],
                'q' => strtolower(trim(($course['code'] ?? '') . ' ' . ($course['title'] ?? '') . ' ' . ($course['summary'] ?? '') . ' ' . ($course['intake_name'] ?? ''))),
                'enrolled' => (bool) ($course['enrolled'] ?? false),
                'open' => (bool) ($course['is_active'] ?? true) && (bool) ($course['is_open_enrollment'] ?? true) && ! ($course['enrolled'] ?? false),
                'free' => ! $isPayable || $fee <= 0,
                'fee' => $fee,
                'rating' => (float) ($course['avg_rating'] ?? 0),
            ];
        })->values()->all();
    @endphp
    <div
        class="space-y-5 font-sans"
        x-data="{
            search: '',
            filter: 'all',
            sort: 'default',
            meta: @js($courseFilterMeta),
            matches(item) {
                const q = this.search.trim().toLowerCase();
                if (q && !item.q.includes(q)) return false;
                if (this.filter === 'enrolled') return item.enrolled;
                if (this.filter === 'open') return item.open;
                if (this.filter === 'free') return item.free;
                return true;
            },
            matchesId(id) {
                const item = this.meta.find(m => m.id === id);
                return item ? this.matches(item) : true;
            },
            orderOf(id) {
                if (this.sort === 'default') return 0;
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
            resetAll() {
                this.search = '';
                this.filter = 'all';
                this.sort = 'default';
            }
        }"
    >
        {{-- Header Editorial Hero Card --}}
        <div class="edtech-card bg-white dark:bg-[#171329] rounded-3xl p-5 sm:p-7 border border-[#ede9fe] dark:border-[#2a2447] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-[#f5f3ff] text-[#7C3AED] dark:bg-purple-900/40 dark:text-purple-300 border border-[#ddd6fe] dark:border-purple-800">
                    <span>Course Catalog &amp; Enrollment</span>
                </div>
                <h2 class="et-serif text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                    Available <span style="color: #7c3aed;">Courses</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Pick up to two active courses to enroll in and manage your curriculum on think.er HUB.
                </p>
            </div>
            <div class="flex items-center">
                <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs font-extrabold bg-[#fff7ed] text-[#ea580c] dark:bg-orange-950/40 dark:text-orange-300 border border-[#fed7aa] dark:border-orange-800">
                    Enrolled: {{ $enrolledCount }}/2
                </span>
            </div>
        </div>

        {{-- Minimal Segmented Search, Filter & Sort Bar --}}
        <div class="hub-toolbar !flex-col lg:!flex-row !items-stretch lg:!items-center">
            <div class="flex items-center gap-1.5 w-full lg:flex-1 min-w-0">
                <div class="hub-search-wrap !min-w-0 flex-1">
                    <x-heroicon-o-magnifying-glass class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" />
                    <input type="text" x-model="search" placeholder="Search courses..." class="hub-search-input">
                    <button type="button" x-show="search.length > 0" x-cloak @click="search = ''" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 inline-flex items-center justify-center w-5 h-5 rounded-full text-slate-400 hover:text-slate-700 hover:bg-purple-100 transition cursor-pointer">
                        <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
                    </button>
                </div>

                <select x-model="sort" aria-label="Sort courses" class="hub-toolbar-select shrink-0 rounded-full border border-[#ddd6fe] dark:border-[#2a2447] bg-[#f9f8fe] dark:bg-[#1f1938] px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-200 focus:border-[#7c3aed] focus:outline-none">
                    <option value="default">Featured</option>
                    <option value="fee_asc">Fee: Low</option>
                    <option value="fee_desc">Fee: High</option>
                    <option value="rating">Top Rated</option>
                </select>

                <span class="hidden sm:inline shrink-0 text-[11px] font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap tabular-nums px-1">
                    <span x-text="filteredCount"></span>/<span x-text="meta.length"></span>
                </span>

                <button type="button" x-show="search !== '' || filter !== 'all' || sort !== 'default'" x-cloak @click="resetAll()" class="shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-full border border-[#ddd6fe] bg-white text-slate-500 hover:text-slate-800 cursor-pointer" title="Reset filters">
                    <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
                </button>
            </div>

            <div class="grid grid-cols-4 lg:flex items-center gap-0.5 lg:gap-1.5 bg-[#f2effb] dark:bg-[#1f1938] lg:bg-transparent p-1 lg:p-0 rounded-xl lg:rounded-none lg:order-2">
                <button type="button" @click="filter = 'all'" :class="filter === 'all' ? 'is-active' : ''" class="hub-filter-chip">
                    <span>All</span>
                    <span class="opacity-65 font-semibold tabular-nums" x-text="meta.length"></span>
                </button>
                <button type="button" @click="filter = 'open'" :class="filter === 'open' ? 'is-active' : ''" class="hub-filter-chip">
                    <span>Open</span>
                    <span class="opacity-65 font-semibold tabular-nums" x-text="meta.filter(m => m.open).length"></span>
                </button>
                <button type="button" @click="filter = 'free'" :class="filter === 'free' ? 'is-active' : ''" class="hub-filter-chip">
                    <span>Free</span>
                    <span class="opacity-65 font-semibold tabular-nums" x-text="meta.filter(m => m.free).length"></span>
                </button>
                <button type="button" @click="filter = 'enrolled'" :class="filter === 'enrolled' ? 'is-active' : ''" class="hub-filter-chip">
                    <span>Enrolled</span>
                    <span class="opacity-65 font-semibold tabular-nums" x-text="meta.filter(m => m.enrolled).length"></span>
                </button>
            </div>
        </div>

        {{-- Multi-Column Course Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @forelse ($courses as $course)
                @php
                    $isCoursePayable = (bool) ($course['is_payable'] ?? false);
                    $feeOptions = $isCoursePayable && is_array($course['fee_options'] ?? null) ? $course['fee_options'] : [];
                    $positiveAmounts = array_values(array_filter(
                        array_map(static fn (array $opt): float => (float) ($opt['amount'] ?? 0), $feeOptions),
                        static fn (float $amt): bool => $amt > 0
                    ));
                    $displayFee = ! $isCoursePayable
                        ? 0.0
                        : (! empty($positiveAmounts)
                            ? (float) min($positiveAmounts)
                            : (float) ($course['fee_amount'] ?? 0));
                @endphp
                <article
                    x-show="matchesId({{ (int) $course['id'] }})"
                    :style="'order:' + orderOf({{ (int) $course['id'] }})"
                    class="edtech-card bg-white dark:bg-[#171329] rounded-3xl p-5 border border-[#ede9fe] dark:border-[#2a2447] shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 flex flex-col justify-between gap-4 group"
                >
                    <div class="space-y-3">
                        {{-- Top Code, Amount & Status Row --}}
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-mono font-bold bg-[#f9f8fe] dark:bg-[#211c3a] text-[#6d28d9] dark:text-purple-300 border border-[#ede9fe] dark:border-[#2a2447]">
                                    {{ $course['code'] }}
                                </span>
                                @if ($displayFee > 0)
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold tabular-nums bg-[#f5f3ff] text-[#7c3aed] dark:bg-purple-950/60 dark:text-purple-200 border border-[#ddd6fe] dark:border-purple-800">
                                        {{ ($course['has_multiple_options'] ?? false) ? 'From ' : '' }}K{{ number_format($displayFee, 0) }}
                                    </span>
                                @elseif (! $course['is_payable'])
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                        Free
                                    </span>
                                @endif
                            </div>

                            @if (! $course['is_active'])
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">Inactive</span>
                            @elseif ($course['enrolled'])
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">Enrolled</span>
                            @elseif (! $course['is_open_enrollment'])
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">Locked</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-orange-50 text-orange-700 dark:bg-orange-950/50 dark:text-orange-300 border border-orange-200 dark:border-orange-800">Open</span>
                            @endif
                        </div>

                        {{-- Course Title & Summary --}}
                        <div>
                            <h3 class="et-serif text-base font-extrabold text-slate-900 dark:text-white leading-snug break-words group-hover:text-[#7C3AED] transition-colors">
                                {{ $course['title'] }}
                            </h3>

                            @if ($course['is_ongoing'] && ! empty($course['intake_name']))
                                <div class="mt-1.5">
                                    <span class="inline-flex items-center text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-purple-50 text-[#7C3AED] dark:bg-purple-900/30 dark:text-purple-300 border border-purple-100 dark:border-purple-800">
                                        Intake: {{ $course['intake_name'] }}
                                    </span>
                                </div>
                            @endif

                            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400 leading-relaxed line-clamp-2">
                                {{ $course['summary'] }}
                            </p>
                        </div>

                        @if (!empty($course['description']))
                            <details class="text-xs pt-1">
                                <summary class="cursor-pointer font-bold text-[#7C3AED] dark:text-purple-300 hover:underline">View details</summary>
                                <p class="mt-2 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                                    {{ $course['description'] }}
                                </p>
                            </details>
                        @endif
                    </div>

                    <div class="space-y-3 pt-3 border-t border-purple-50 dark:border-[#2a2447]">
                        {{-- Course Stats / Rating Summary Strip --}}
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-amber-600 dark:text-amber-400 flex items-center gap-1">
                                <i class="fa-solid fa-star text-[10px]"></i>
                                {{ $course['avg_rating'] > 0 ? number_format($course['avg_rating'], 1) : 'New' }}
                                <span class="text-slate-400 font-medium">
                                    ({{ $course['ratings_count'] }} {{ \Illuminate\Support\Str::plural('review', $course['ratings_count']) }})
                                </span>
                            </span>

                            @if ($course['enrolled'])
                                <span class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400">
                                    Active Student
                                </span>
                            @elseif ($isCoursePayable && $displayFee > 0)
                                <span class="text-sm font-extrabold tabular-nums text-[#7C3AED] dark:text-purple-300">
                                    K{{ number_format($displayFee, 0) }}
                                </span>
                            @else
                                <span class="text-xs font-extrabold text-emerald-600 dark:text-emerald-400">
                                    Free Enrollment
                                </span>
                            @endif
                        </div>

                        {{-- Actions Footer --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            @if (! $course['is_active'])
                                <button type="button" disabled class="w-full sm:w-auto min-h-[44px] px-4 py-2 text-xs font-bold rounded-full bg-slate-100 text-slate-400 dark:bg-slate-800 cursor-not-allowed">
                                    Unavailable
                                </button>
                            @elseif ($course['enrolled'])
                                <div class="flex items-center gap-2 w-full justify-between">
                                    @if ($course['certificate_claimed'])
                                        <a href="{{ url('/learn/certificates') }}" class="inline-flex min-h-[44px] items-center px-4 py-2 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                            View Certificate
                                        </a>
                                    @elseif ($course['certificate_eligible'])
                                        <button type="button" wire:click="claimCertificate({{ $course['id'] }})" class="inline-flex min-h-[44px] items-center px-4 py-2 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 cursor-pointer">
                                            Claim Certificate
                                        </button>
                                    @endif
                                    <button type="button" wire:click="unenroll({{ $course['id'] }})"
                                            class="inline-flex min-h-[44px] items-center px-4 py-2 text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 dark:bg-rose-900/30 dark:text-rose-300 rounded-full border border-rose-200 dark:border-rose-800 cursor-pointer transition-colors ml-auto">
                                        Unenroll
                                    </button>
                                </div>
                            @elseif (! $course['can_enroll'])
                                <button type="button" disabled class="w-full sm:w-auto min-h-[44px] px-4 py-2 text-xs font-bold rounded-full bg-slate-100 text-slate-400 dark:bg-slate-800 cursor-not-allowed">
                                    Locked
                                </button>
                            @elseif ($course['is_payable'])
                                @if ($course['has_multiple_options'] ?? false)
                                    @php
                                        $studentModalData = [
                                            'id' => $course['id'],
                                            'title' => $course['title'],
                                            'code' => $course['code'],
                                            'checkoutUrl' => $course['checkout_url'],
                                            'options' => $course['fee_options'] ?? [],
                                        ];
                                    @endphp
                                    <button type="button"
                                            onclick="window.openCourseOptionModal(@js($studentModalData))"
                                            @click.prevent="window.openCourseOptionModal(@js($studentModalData))"
                                            class="et-btn-purple w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center px-5 py-2 rounded-full text-xs font-bold text-white shadow-xs transition-colors cursor-pointer">
                                        Enroll &amp; Pay &rarr;
                                    </button>
                                @else
                                    <a href="{{ $course['checkout_url'] }}"
                                       class="et-btn-purple w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center px-5 py-2 rounded-full text-xs font-bold text-white shadow-xs transition-colors">
                                        Enroll &amp; Pay &rarr;
                                    </a>
                                @endif
                            @else
                                <button type="button" wire:click="enroll({{ $course['id'] }})"
                                        class="et-btn-purple w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center px-5 py-2 rounded-full text-xs font-bold text-white shadow-xs transition-colors cursor-pointer">
                                    Enroll Free &rarr;
                                </button>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full bg-white dark:bg-[#171329] rounded-3xl p-8 text-center border border-[#ede9fe] dark:border-[#2a2447]">
                    <p class="text-xs text-slate-400">No courses currently available in the catalog.</p>
                </div>
            @endforelse
            @if (! empty($courses))
                <div x-show="filteredCount === 0" x-cloak class="col-span-full bg-white dark:bg-[#171329] rounded-3xl p-8 text-center border border-dashed border-[#ddd6fe] dark:border-[#2a2447] space-y-2">
                    <p class="text-sm font-bold text-slate-700 dark:text-slate-200">No courses match your current search or filter.</p>
                    <button type="button" @click="resetAll()" class="hub-filter-chip is-active">Reset filters</button>
                </div>
            @endif
        </div>
    </div>

    @include('partials.course-selection-modal')
</x-filament-panels::page>
