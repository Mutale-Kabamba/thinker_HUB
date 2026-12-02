<x-filament-panels::page>
    @php
        $totalMatches = count($results['courses'] ?? []) + count($results['students'] ?? []) + count($results['sessions'] ?? []);
    @endphp
    <div class="space-y-5 font-sans" x-data="{ tab: 'all' }">
        {{-- Search Input Hero Header Card --}}
        <div class="edtech-card bg-white dark:bg-[#171329] p-5 sm:p-6 rounded-2xl border border-[#ede9fe] dark:border-[#2a2447] shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="space-y-1">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-[#f5f3ff] text-purple-700 dark:bg-purple-950/50 dark:text-purple-300 border border-purple-200/60 dark:border-purple-800">
                        Workspace Search
                    </span>
                    <h1 class="et-serif text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight mt-1">
                        Find Anything <span style="color: #7c3aed;">Fast</span>
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-medium">
                        Instant lookup across your courses, enrolled students, and scheduled sessions.
                    </p>
                </div>
                @if (trim($query) !== '')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-[#f5f3ff] text-[#6d28d9] dark:bg-purple-950/60 dark:text-purple-200 border border-[#ddd6fe] dark:border-purple-800 shrink-0 self-start">
                        {{ $totalMatches }} {{ \Illuminate\Support\Str::plural('match', $totalMatches) }}
                    </span>
                @endif
            </div>

            <div class="relative max-w-2xl">
                <x-heroicon-o-magnifying-glass class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" />
                <input
                    type="text"
                    wire:model.live.debounce.300ms="query"
                    placeholder="Type keywords (course title, student name, session date)..."
                    class="w-full pl-10 pr-10 py-2.5 text-sm font-medium rounded-full border border-[#ddd6fe] dark:border-[#2a2447] bg-[#f9f8fe] dark:bg-[#1f1938] text-slate-900 dark:text-white placeholder-slate-400 focus:bg-white dark:focus:bg-[#171329] focus:ring-2 focus:ring-[#7c3aed] focus:border-[#7c3aed] focus:outline-none transition"
                />
                @if (trim($query) !== '')
                    <button
                        type="button"
                        wire:click="$set('query', '')"
                        @click="tab = 'all'"
                        aria-label="Clear search"
                        class="absolute right-3 top-1/2 -translate-y-1/2 inline-flex items-center justify-center w-6 h-6 rounded-full text-slate-400 hover:text-slate-700 hover:bg-purple-100 transition cursor-pointer"
                    >
                        <x-heroicon-o-x-mark class="w-4 h-4" />
                    </button>
                @endif
            </div>

            @if (trim($query) !== '')
                <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 dark:border-[#2a2447]">
                    <button type="button" @click="tab = 'all'" :class="tab === 'all' ? 'is-active' : ''" class="hub-filter-chip">
                        All ({{ $totalMatches }})
                    </button>
                    <button type="button" @click="tab = 'courses'" :class="tab === 'courses' ? 'is-active' : ''" class="hub-filter-chip">
                        Courses ({{ count($results['courses']) }})
                    </button>
                    <button type="button" @click="tab = 'students'" :class="tab === 'students' ? 'is-active' : ''" class="hub-filter-chip">
                        Students ({{ count($results['students']) }})
                    </button>
                    <button type="button" @click="tab = 'sessions'" :class="tab === 'sessions' ? 'is-active' : ''" class="hub-filter-chip">
                        Sessions ({{ count($results['sessions']) }})
                    </button>
                </div>
            @endif
        </div>

        @if (trim($query) !== '')
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                {{-- Courses Results Card --}}
                <div x-show="tab === 'all' || tab === 'courses'" class="edtech-card bg-white dark:bg-[#171329] p-4 rounded-2xl border border-[#ede9fe] dark:border-[#2a2447] shadow-xs space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-[#2a2447]">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                            <x-heroicon-o-book-open class="w-4 h-4 text-purple-600 dark:text-purple-400" />
                            <span>My Courses</span>
                        </h2>
                        <span class="text-xs font-bold text-[#7c3aed]">{{ count($results['courses']) }}</span>
                    </div>

                    <div class="space-y-2">
                        @forelse ($results['courses'] as $item)
                            <div class="p-2.5 rounded-xl border border-slate-100 dark:border-[#2a2447] bg-slate-50/70 dark:bg-[#1f1938] hover:border-[#7c3aed] transition">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-xs text-slate-900 dark:text-white">
                                        {{ $item['code'] }} &bull; {{ $item['title'] }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-black {{ $item['is_active'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $item['is_active'] ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <p class="py-3 text-center text-xs text-slate-400 font-medium">No courses matching "{{ $query }}"</p>
                        @endforelse
                    </div>
                </div>

                {{-- Students Results Card --}}
                <div x-show="tab === 'all' || tab === 'students'" class="edtech-card bg-white dark:bg-[#171329] p-4 rounded-2xl border border-[#ede9fe] dark:border-[#2a2447] shadow-xs space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-[#2a2447]">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                            <x-heroicon-o-user-group class="w-4 h-4 text-sky-600 dark:text-sky-400" />
                            <span>Enrolled Students</span>
                        </h2>
                        <span class="text-xs font-bold text-[#7c3aed]">{{ count($results['students']) }}</span>
                    </div>

                    <div class="space-y-2">
                        @forelse ($results['students'] as $item)
                            <div class="p-2.5 rounded-xl border border-slate-100 dark:border-[#2a2447] bg-slate-50/70 dark:bg-[#1f1938] hover:border-[#7c3aed] transition">
                                <p class="font-bold text-xs text-slate-900 dark:text-white">{{ $item['name'] }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $item['email'] }}</p>
                            </div>
                        @empty
                            <p class="py-3 text-center text-xs text-slate-400 font-medium">No students matching "{{ $query }}"</p>
                        @endforelse
                    </div>
                </div>

                {{-- Scheduled Sessions Results Card --}}
                <div x-show="tab === 'all' || tab === 'sessions'" class="edtech-card bg-white dark:bg-[#171329] p-4 rounded-2xl border border-[#ede9fe] dark:border-[#2a2447] shadow-xs space-y-3 md:col-span-2 lg:col-span-1">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-[#2a2447]">
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                            <x-heroicon-o-calendar-days class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                            <span>Live Sessions</span>
                        </h2>
                        <span class="text-xs font-bold text-[#7c3aed]">{{ count($results['sessions']) }}</span>
                    </div>

                    <div class="space-y-2">
                        @forelse ($results['sessions'] as $item)
                            <div class="p-2.5 rounded-xl border border-slate-100 dark:border-[#2a2447] bg-slate-50/70 dark:bg-[#1f1938] hover:border-[#7c3aed] transition space-y-1">
                                <p class="font-bold text-xs text-slate-900 dark:text-white">{{ $item['title'] }}</p>
                                <p class="text-[11px] text-slate-400">{{ $item['course'] }} &bull; {{ $item['date'] }}</p>
                            </div>
                        @empty
                            <p class="py-3 text-center text-xs text-slate-400 font-medium">No sessions matching "{{ $query }}"</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
