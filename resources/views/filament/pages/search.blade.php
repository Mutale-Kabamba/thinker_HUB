<x-filament-panels::page>
    @php
        $totalMatches = collect($results ?? [])->sum(fn ($bucket) => count($bucket));
        $buckets = [
            'students' => ['label' => 'Students', 'count' => count($results['students'] ?? [])],
            'courses' => ['label' => 'Courses', 'count' => count($results['courses'] ?? [])],
            'assignments' => ['label' => 'Assignments', 'count' => count($results['assignments'] ?? [])],
            'assessments' => ['label' => 'Assessments', 'count' => count($results['assessments'] ?? [])],
            'materials' => ['label' => 'Materials', 'count' => count($results['materials'] ?? [])],
            'enrollments' => ['label' => 'Enrollments', 'count' => count($results['enrollments'] ?? [])],
            'assignment_submissions' => ['label' => 'Assign. Subs', 'count' => count($results['assignment_submissions'] ?? [])],
            'assessment_submissions' => ['label' => 'Assess. Subs', 'count' => count($results['assessment_submissions'] ?? [])],
        ];
    @endphp

    <div class="space-y-5 font-sans" x-data="{ tab: 'all' }">
        <section class="edtech-card bg-white dark:bg-[#171329] p-5 sm:p-6 rounded-2xl border border-[#ede9fe] dark:border-[#2a2447] shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-[#f5f3ff] text-[#7c3aed] dark:bg-purple-950/60 dark:text-purple-300 border border-[#ddd6fe] dark:border-purple-800">
                        Admin Search
                    </span>
                    <h1 class="et-serif text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight mt-1.5">
                        Search <span style="color: #7c3aed;">Everything</span>
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                        Instant lookup across students, courses, assignments, assessments, materials, enrollments, and submissions.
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
                    placeholder="Type keywords (name, email, course code, assignment title)..."
                    class="w-full pl-10 pr-10 py-2.5 text-sm font-medium rounded-full border border-[#ddd6fe] dark:border-[#2a2447] bg-[#f9f8fe] dark:bg-[#1f1938] text-slate-900 dark:text-white placeholder-slate-400 focus:bg-white dark:focus:bg-[#171329] focus:ring-2 focus:ring-[#7c3aed] focus:border-[#7c3aed] focus:outline-none transition"
                >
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
                    @foreach ($buckets as $key => $meta)
                        <button type="button" @click="tab = '{{ $key }}'" :class="tab === '{{ $key }}' ? 'is-active' : ''" class="hub-filter-chip">
                            {{ $meta['label'] }} ({{ $meta['count'] }})
                        </button>
                    @endforeach
                </div>
            @endif
        </section>

        @if (trim($query) !== '')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <section x-show="tab === 'all' || tab === 'students'" class="edtech-card bg-white dark:bg-[#171329] p-4 rounded-2xl border border-[#ede9fe] dark:border-[#2a2447] shadow-xs space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-[#2a2447]">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Students</h3>
                        <span class="text-xs font-bold text-[#7c3aed]">{{ count($results['students']) }}</span>
                    </div>
                    <div class="space-y-1.5">
                        @forelse ($results['students'] as $item)
                            <a href="{{ url('/manage/users/' . $item['id'] . '/edit') }}" class="block rounded-xl border border-slate-100 dark:border-[#2a2447] bg-slate-50/70 dark:bg-[#1f1938] px-3 py-2 text-xs font-semibold text-slate-800 dark:text-slate-100 hover:border-[#7c3aed] hover:bg-[#f5f3ff] transition">
                                {{ $item['name'] }} <span class="text-slate-400 font-normal">({{ $item['email'] }})</span>
                            </a>
                        @empty
                            <p class="text-xs text-slate-400 py-2">No matches.</p>
                        @endforelse
                    </div>
                </section>

                <section x-show="tab === 'all' || tab === 'courses'" class="edtech-card bg-white dark:bg-[#171329] p-4 rounded-2xl border border-[#ede9fe] dark:border-[#2a2447] shadow-xs space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-[#2a2447]">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Courses</h3>
                        <span class="text-xs font-bold text-[#7c3aed]">{{ count($results['courses']) }}</span>
                    </div>
                    <div class="space-y-1.5">
                        @forelse ($results['courses'] as $item)
                            <a href="{{ url('/manage/courses/' . $item['id'] . '/edit') }}" class="block rounded-xl border border-slate-100 dark:border-[#2a2447] bg-slate-50/70 dark:bg-[#1f1938] px-3 py-2 text-xs font-semibold text-slate-800 dark:text-slate-100 hover:border-[#7c3aed] hover:bg-[#f5f3ff] transition">
                                <span class="font-mono text-[#7c3aed]">{{ $item['code'] }}</span> &bull; {{ $item['title'] }}
                            </a>
                        @empty
                            <p class="text-xs text-slate-400 py-2">No matches.</p>
                        @endforelse
                    </div>
                </section>

                <section x-show="tab === 'all' || tab === 'assignments'" class="edtech-card bg-white dark:bg-[#171329] p-4 rounded-2xl border border-[#ede9fe] dark:border-[#2a2447] shadow-xs space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-[#2a2447]">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Assignments</h3>
                        <span class="text-xs font-bold text-[#7c3aed]">{{ count($results['assignments']) }}</span>
                    </div>
                    <div class="space-y-1.5">
                        @forelse ($results['assignments'] as $item)
                            <a href="{{ url('/manage/assignments/' . $item['id'] . '/edit') }}" class="block rounded-xl border border-slate-100 dark:border-[#2a2447] bg-slate-50/70 dark:bg-[#1f1938] px-3 py-2 text-xs font-semibold text-slate-800 dark:text-slate-100 hover:border-[#7c3aed] hover:bg-[#f5f3ff] transition">
                                {{ $item['name'] }} <span class="text-slate-400 font-normal">({{ $item['scope'] }})</span>
                            </a>
                        @empty
                            <p class="text-xs text-slate-400 py-2">No matches.</p>
                        @endforelse
                    </div>
                </section>

                <section x-show="tab === 'all' || tab === 'assessments'" class="edtech-card bg-white dark:bg-[#171329] p-4 rounded-2xl border border-[#ede9fe] dark:border-[#2a2447] shadow-xs space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-[#2a2447]">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Assessments</h3>
                        <span class="text-xs font-bold text-[#7c3aed]">{{ count($results['assessments']) }}</span>
                    </div>
                    <div class="space-y-1.5">
                        @forelse ($results['assessments'] as $item)
                            <a href="{{ url('/manage/assessments/' . $item['id'] . '/edit') }}" class="block rounded-xl border border-slate-100 dark:border-[#2a2447] bg-slate-50/70 dark:bg-[#1f1938] px-3 py-2 text-xs font-semibold text-slate-800 dark:text-slate-100 hover:border-[#7c3aed] hover:bg-[#f5f3ff] transition">
                                {{ $item['name'] ?? 'Assessment' }} <span class="text-slate-400 font-normal">| Score: {{ $item['score'] ?? '-' }}</span>
                            </a>
                        @empty
                            <p class="text-xs text-slate-400 py-2">No matches.</p>
                        @endforelse
                    </div>
                </section>

                <section x-show="tab === 'all' || tab === 'materials'" class="edtech-card bg-white dark:bg-[#171329] p-4 rounded-2xl border border-[#ede9fe] dark:border-[#2a2447] shadow-xs space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-[#2a2447]">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Materials</h3>
                        <span class="text-xs font-bold text-[#7c3aed]">{{ count($results['materials']) }}</span>
                    </div>
                    <div class="space-y-1.5">
                        @forelse ($results['materials'] as $item)
                            <a href="{{ url('/manage/learning-materials/' . $item['id'] . '/edit') }}" class="block rounded-xl border border-slate-100 dark:border-[#2a2447] bg-slate-50/70 dark:bg-[#1f1938] px-3 py-2 text-xs font-semibold text-slate-800 dark:text-slate-100 hover:border-[#7c3aed] hover:bg-[#f5f3ff] transition">
                                {{ $item['title'] }} <span class="text-slate-400 font-normal">({{ $item['material_type'] }})</span>
                            </a>
                        @empty
                            <p class="text-xs text-slate-400 py-2">No matches.</p>
                        @endforelse
                    </div>
                </section>

                <section x-show="tab === 'all' || tab === 'enrollments'" class="edtech-card bg-white dark:bg-[#171329] p-4 rounded-2xl border border-[#ede9fe] dark:border-[#2a2447] shadow-xs space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-[#2a2447]">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Enrollments</h3>
                        <span class="text-xs font-bold text-[#7c3aed]">{{ count($results['enrollments']) }}</span>
                    </div>
                    <div class="space-y-1.5">
                        @forelse ($results['enrollments'] as $item)
                            <a href="{{ url('/manage/courses/' . $item['course_id'] . '/edit') }}" class="block rounded-xl border border-slate-100 dark:border-[#2a2447] bg-slate-50/70 dark:bg-[#1f1938] px-3 py-2 text-xs font-semibold text-slate-800 dark:text-slate-100 hover:border-[#7c3aed] hover:bg-[#f5f3ff] transition">
                                {{ $item['student'] }} &rarr; {{ $item['course'] }}
                            </a>
                        @empty
                            <p class="text-xs text-slate-400 py-2">No matches.</p>
                        @endforelse
                    </div>
                </section>

                <section x-show="tab === 'all' || tab === 'assignment_submissions'" class="edtech-card bg-white dark:bg-[#171329] p-4 rounded-2xl border border-[#ede9fe] dark:border-[#2a2447] shadow-xs space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-[#2a2447]">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Assignment Submissions</h3>
                        <span class="text-xs font-bold text-[#7c3aed]">{{ count($results['assignment_submissions']) }}</span>
                    </div>
                    <div class="space-y-1.5">
                        @forelse ($results['assignment_submissions'] as $item)
                            <a href="{{ url('/manage/assignment-submissions/' . $item['id'] . '/edit') }}" class="block rounded-xl border border-slate-100 dark:border-[#2a2447] bg-slate-50/70 dark:bg-[#1f1938] px-3 py-2 hover:border-[#7c3aed] hover:bg-[#f5f3ff] transition">
                                <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $item['student'] }} &mdash; {{ $item['assignment'] }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Status: {{ $item['status'] }} | Grade: {{ $item['grade'] ?? '-' }}</p>
                            </a>
                        @empty
                            <p class="text-xs text-slate-400 py-2">No matches.</p>
                        @endforelse
                    </div>
                </section>

                <section x-show="tab === 'all' || tab === 'assessment_submissions'" class="edtech-card bg-white dark:bg-[#171329] p-4 rounded-2xl border border-[#ede9fe] dark:border-[#2a2447] shadow-xs space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-[#2a2447]">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Assessment Submissions</h3>
                        <span class="text-xs font-bold text-[#7c3aed]">{{ count($results['assessment_submissions']) }}</span>
                    </div>
                    <div class="space-y-1.5">
                        @forelse ($results['assessment_submissions'] as $item)
                            <a href="{{ url('/manage/assessment-submissions/' . $item['id'] . '/edit') }}" class="block rounded-xl border border-slate-100 dark:border-[#2a2447] bg-slate-50/70 dark:bg-[#1f1938] px-3 py-2 hover:border-[#7c3aed] hover:bg-[#f5f3ff] transition">
                                <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $item['student'] }} &mdash; {{ $item['assessment'] }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Status: {{ $item['status'] }} | Score: {{ $item['score'] ?? '-' }}</p>
                            </a>
                        @empty
                            <p class="text-xs text-slate-400 py-2">No matches.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @endif
    </div>
</x-filament-panels::page>
