<x-filament-panels::page>
    @php
        $quizMeta = collect($quizzes)->map(static fn (array $q): array => [
            'id' => (int) $q['id'],
            'q' => strtolower(trim(($q['title'] ?? '') . ' ' . ($q['course'] ?? '') . ' ' . ($q['status_label'] ?? ''))),
            'course' => (string) ($q['course'] ?? ''),
            'status' => (string) ($q['status'] ?? 'available'),
        ])->values()->all();
        $quizCourses = collect($quizzes)->pluck('course')->filter()->unique()->sort()->values()->all();
    @endphp
    <div
        class="space-y-4 font-sans"
        x-data="{
            search: '',
            statusFilter: 'all',
            courseFilter: '',
            meta: @js($quizMeta),
            matches(item) {
                const q = this.search.trim().toLowerCase();
                if (q && !item.q.includes(q)) return false;
                if (this.statusFilter === 'pending') {
                    return !['completed'].includes(item.status);
                }
                if (this.statusFilter !== 'all' && item.status !== this.statusFilter) return false;
                if (this.courseFilter && item.course !== this.courseFilter) return false;
                return true;
            },
            matchesId(id) {
                const item = this.meta.find(m => m.id === id);
                return item ? this.matches(item) : true;
            },
            get filteredCount() {
                return this.meta.filter(m => this.matches(m)).length;
            },
            resetFilters() {
                this.search = '';
                this.statusFilter = 'all';
                this.courseFilter = '';
            }
        }"
    >
        {{-- Header Editorial Banner --}}
        <div class="edtech-card bg-white dark:bg-[#171329] rounded-2xl p-5 sm:p-6 border border-[#ede9fe] dark:border-[#2a2447] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-purple-50 text-[#7C3AED] dark:bg-purple-900/30 dark:text-purple-300 border border-purple-100 dark:border-purple-800">
                    Knowledge Verification
                </span>
                <h2 class="et-serif text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                    Quiz <span style="color: #7c3aed;">Centre</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Test your knowledge, reinforce core course topics, and unlock achievement XP.
                </p>
            </div>
        </div>

        {{-- Minimal Segmented Search & Status Filter Bar --}}
        <div class="hub-toolbar !flex-col lg:!flex-row !items-stretch lg:!items-center">
            <div class="flex items-center gap-1.5 w-full lg:flex-1 min-w-0">
                <div class="hub-search-wrap !min-w-0 flex-1">
                    <x-heroicon-o-magnifying-glass class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" />
                    <input type="text" x-model="search" placeholder="Search quizzes..." class="hub-search-input">
                    <button type="button" x-show="search.length > 0" x-cloak @click="search = ''" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 inline-flex items-center justify-center w-5 h-5 rounded-full text-slate-400 hover:text-slate-700 hover:bg-purple-100 transition cursor-pointer">
                        <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
                    </button>
                </div>

                @if (count($quizCourses) > 1)
                    <select x-model="courseFilter" aria-label="Filter by course" class="hub-toolbar-select shrink-0 rounded-full border border-[#ddd6fe] dark:border-[#2a2447] bg-[#f9f8fe] dark:bg-[#1f1938] px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-200 focus:border-[#7c3aed] focus:outline-none">
                        <option value="">All Courses</option>
                        @foreach ($quizCourses as $cName)
                            <option value="{{ $cName }}">{{ $cName }}</option>
                        @endforeach
                    </select>
                @endif

                <span class="hidden sm:inline shrink-0 text-[11px] font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap tabular-nums px-1">
                    <span x-text="filteredCount"></span>/<span x-text="meta.length"></span>
                </span>

                <button type="button" x-show="search !== '' || statusFilter !== 'all' || courseFilter !== ''" x-cloak @click="resetFilters()" class="shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-full border border-[#ddd6fe] bg-white text-slate-500 hover:text-slate-800 cursor-pointer" title="Reset filters">
                    <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
                </button>
            </div>

            <div class="grid grid-cols-4 lg:flex items-center gap-0.5 lg:gap-1.5 bg-[#f2effb] dark:bg-[#1f1938] lg:bg-transparent p-1 lg:p-0 rounded-xl lg:rounded-none">
                <button type="button" @click="statusFilter = 'all'" :class="statusFilter === 'all' ? 'is-active' : ''" class="hub-filter-chip">
                    <span>All</span>
                    <span class="opacity-65 font-semibold tabular-nums" x-text="meta.length"></span>
                </button>
                <button type="button" @click="statusFilter = 'pending'" :class="statusFilter === 'pending' ? 'is-active' : ''" class="hub-filter-chip">
                    <span>Active</span>
                    <span class="opacity-65 font-semibold tabular-nums" x-text="meta.filter(m => m.status !== 'completed').length"></span>
                </button>
                <button type="button" @click="statusFilter = 'in_progress'" :class="statusFilter === 'in_progress' ? 'is-active' : ''" class="hub-filter-chip">
                    <span>Live</span>
                    <span class="opacity-65 font-semibold tabular-nums" x-text="meta.filter(m => m.status === 'in_progress').length"></span>
                </button>
                <button type="button" @click="statusFilter = 'completed'" :class="statusFilter === 'completed' ? 'is-active' : ''" class="hub-filter-chip">
                    <span>Done</span>
                    <span class="opacity-65 font-semibold tabular-nums" x-text="meta.filter(m => m.status === 'completed').length"></span>
                </button>
            </div>
        </div>

        {{-- Desktop Table Card --}}
        <div class="hub-quiz-listing hub-desktop-only edtech-card bg-white dark:bg-[#171329] rounded-2xl border border-[#ede9fe] dark:border-[#2a2447] shadow-sm overflow-hidden">
            <table class="hub-table w-full text-left text-xs">
                <thead>
                    <tr>
                        <th>Quiz</th>
                        <th class="text-center">Questions</th>
                        <th class="text-center">Time Limit</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Score</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-purple-50 dark:divide-[#2a2447] font-medium">
                    @forelse ($quizzes as $quiz)
                        @php
                            $statusPill = match ($quiz['status']) {
                                'completed' => ($quiz['passed'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300 border-emerald-200' : 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300 border-rose-200'),
                                'retake_allowed' => 'bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300 border-sky-200',
                                'in_progress' => 'bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300 border-purple-200',
                                'scheduled' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 border-slate-200',
                                default => 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300 border-amber-200',
                            };
                        @endphp
                        <tr x-show="matchesId({{ (int) $quiz['id'] }})">
                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-800 dark:text-slate-100">{{ $quiz['title'] }}</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">{{ $quiz['course'] }}</p>
                            </td>
                            <td class="py-3.5 px-3 text-center text-slate-500 dark:text-slate-400">
                                {{ $quiz['question_count'] }}
                            </td>
                            <td class="py-3.5 px-3 text-center text-slate-500 dark:text-slate-400">
                                {{ $quiz['time_limit'] ? $quiz['time_limit'] . 'm' : 'No limit' }}
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $statusPill }}">
                                    {{ $quiz['status_label'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center font-extrabold {{ $quiz['score'] !== null ? ($quiz['passed'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400') : 'text-slate-400' }}">
                                {{ $quiz['score'] !== null ? $quiz['score'] . '%' : '-' }}
                                @if(!empty($quiz['is_retake']))
                                    <span class="text-[10px] text-purple-600 dark:text-purple-400 block font-normal">2nd Try</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                @if ($quiz['status'] === 'retake_allowed')
                                    <a href="{{ route('filament.student.pages.take-quiz', ['quiz' => $quiz['id']]) }}"
                                       class="inline-flex items-center gap-1 px-4 py-1.5 rounded-full text-xs font-bold text-white bg-sky-600 hover:bg-sky-700 shadow-xs transition-colors">
                                        Retake (2nd Try)
                                    </a>
                                @elseif ($quiz['status'] === 'completed')
                                    <a href="{{ route('filament.student.pages.take-quiz', ['quiz' => $quiz['id']]) }}"
                                       class="inline-flex items-center gap-1 px-4 py-1.5 rounded-full text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 transition-colors">
                                        View Results
                                    </a>
                                @elseif ($quiz['status'] === 'in_progress')
                                    <a href="{{ route('filament.student.pages.take-quiz', ['quiz' => $quiz['id']]) }}"
                                       class="inline-flex items-center gap-1 px-4 py-1.5 rounded-full text-xs font-bold text-white bg-[#7C3AED] hover:bg-[#6D28D9] shadow-xs transition-colors">
                                        Continue
                                    </a>
                                @elseif ($quiz['status'] === 'scheduled')
                                    <span class="px-3 py-1 text-xs font-bold rounded-full bg-slate-100 text-slate-400 dark:bg-slate-800">Upcoming</span>
                                @else
                                    <a href="{{ route('filament.student.pages.take-quiz', ['quiz' => $quiz['id']]) }}"
                                       class="inline-flex items-center gap-1 px-4 py-1.5 rounded-full text-xs font-bold text-white bg-[#7C3AED] hover:bg-[#6D28D9] shadow-xs transition-colors">
                                        Take Quiz &rarr;
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                No quizzes available. Enroll in a course to see quizzes.
                            </td>
                        </tr>
                    @endforelse
                    @if (! empty($quizzes))
                        <tr x-show="filteredCount === 0" x-cloak>
                            <td colspan="6" class="py-8 text-center space-y-2">
                                <p class="text-xs text-slate-500">No quizzes match your filter.</p>
                                <button type="button" @click="resetFilters()" class="hub-filter-chip is-active">Reset filters</button>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards --}}
        <div class="hub-mobile-only space-y-3">
            @forelse ($quizzes as $quiz)
                @php
                    $statusPill = match ($quiz['status']) {
                        'completed' => ($quiz['passed'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300 border-emerald-200' : 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300 border-rose-200'),
                        'retake_allowed' => 'bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300 border-sky-200',
                        'in_progress' => 'bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300 border-purple-200',
                        'scheduled' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 border-slate-200',
                        default => 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300 border-amber-200',
                    };
                @endphp
                <div x-show="matchesId({{ (int) $quiz['id'] }})" class="hub-mobile-card edtech-card bg-white dark:bg-[#171329] rounded-2xl p-4 border border-[#ede9fe] dark:border-[#2a2447] shadow-sm space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800 dark:text-white">{{ $quiz['title'] }}</h3>
                            <p class="text-xs text-slate-400 mt-0.5">{{ $quiz['course'] }}</p>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $statusPill }} flex-shrink-0">
                            {{ $quiz['status_label'] }}
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 bg-slate-50 dark:bg-slate-800/60 rounded-xl p-2.5 text-center text-xs">
                        <div>
                            <span class="text-[10px] text-slate-400 block font-semibold">Questions</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ $quiz['question_count'] }}</span>
                        </div>
                        <div class="border-x border-slate-200 dark:border-slate-700">
                            <span class="text-[10px] text-slate-400 block font-semibold">Time</span>
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ $quiz['time_limit'] ? $quiz['time_limit'] . 'm' : 'None' }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block font-semibold">Score</span>
                            <span class="font-bold {{ $quiz['score'] !== null ? ($quiz['passed'] ? 'text-emerald-600' : 'text-rose-600') : 'text-slate-400' }}">
                                {{ $quiz['score'] !== null ? $quiz['score'] . '%' : '-' }}
                            </span>
                        </div>
                    </div>

                    <div>
                        @if ($quiz['status'] === 'retake_allowed')
                            <a href="{{ route('filament.student.pages.take-quiz', ['quiz' => $quiz['id']]) }}"
                               class="w-full flex items-center justify-center py-2 rounded-full text-xs font-bold text-white bg-sky-600 shadow-xs">
                                Retake Quiz (2nd Try)
                            </a>
                        @elseif ($quiz['status'] === 'completed')
                            <a href="{{ route('filament.student.pages.take-quiz', ['quiz' => $quiz['id']]) }}"
                               class="w-full flex items-center justify-center py-2 rounded-full text-xs font-bold text-slate-700 bg-slate-100 dark:bg-slate-800 dark:text-slate-300">
                                View Results
                            </a>
                        @elseif ($quiz['status'] === 'in_progress')
                            <a href="{{ route('filament.student.pages.take-quiz', ['quiz' => $quiz['id']]) }}"
                               class="w-full flex items-center justify-center py-2 rounded-full text-xs font-bold text-white bg-[#7C3AED] shadow-xs">
                                Continue Quiz
                            </a>
                        @elseif ($quiz['status'] === 'scheduled')
                            <div class="w-full flex items-center justify-center py-2 rounded-full text-xs font-bold text-slate-400 bg-slate-100 dark:bg-slate-800">
                                Upcoming Quiz
                            </div>
                        @else
                            <a href="{{ route('filament.student.pages.take-quiz', ['quiz' => $quiz['id']]) }}"
                               class="w-full flex items-center justify-center py-2 rounded-full text-xs font-bold text-white bg-[#7C3AED] shadow-xs">
                                Take Quiz &rarr;
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 text-center border border-slate-100 dark:border-slate-800">
                    <p class="text-xs text-slate-400">No quizzes available.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-filament-panels::page>
