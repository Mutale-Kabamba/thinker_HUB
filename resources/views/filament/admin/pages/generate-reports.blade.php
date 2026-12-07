<x-filament-panels::page>
    <div class="space-y-6 font-sans">
        {{-- 1. TOP CONTROL & HERO BAR (Student Portal EdTech Style) --}}
        <div class="edtech-card bg-white dark:bg-[#102028] rounded-2xl p-5 sm:p-6 border border-slate-100 dark:border-[#233842] shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-purple-50 text-[#7C3AED] dark:bg-purple-950/60 dark:text-purple-300 flex items-center justify-center shadow-2xs border border-purple-100 dark:border-purple-900/60">
                    <x-heroicon-o-document-chart-bar class="w-6 h-6" />
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 text-[10px] font-black uppercase tracking-wider bg-purple-50 text-[#7C3AED] dark:bg-purple-950/40 dark:text-purple-300 border border-purple-100 dark:border-purple-900/50 rounded-lg">
                            Academic & Analytics Engine
                        </span>
                    </div>
                    <h1 class="text-lg sm:text-xl font-black text-slate-900 dark:text-slate-100 tracking-tight mt-0.5">
                        Performance & Academic Reports Center
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                        Generate official, print-ready PDF reports with embedded metrics, attendance logs, and complete Quiz Answer Sheets.
                    </p>
                </div>
            </div>

            {{-- Segmented Range Tabs (EdTech Tab Style) --}}
            <div class="p-1.5 rounded-2xl bg-slate-100 dark:bg-slate-800/80 border border-slate-200/80 dark:border-[#233842] flex flex-wrap items-center gap-1">
                <button
                    type="button"
                    wire:click="$set('activeTab', 'student')"
                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition-all flex items-center gap-2 {{ $activeTab === 'student' ? 'bg-[#7C3AED] text-white shadow-2xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200/60 dark:hover:bg-slate-700/60' }}"
                >
                    <x-heroicon-o-academic-cap class="w-4 h-4" />
                    Student Dossier
                </button>
                <button
                    type="button"
                    wire:click="$set('activeTab', 'course')"
                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition-all flex items-center gap-2 {{ $activeTab === 'course' ? 'bg-[#7C3AED] text-white shadow-2xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200/60 dark:hover:bg-slate-700/60' }}"
                >
                    <x-heroicon-o-chart-bar-square class="w-4 h-4" />
                    Course Analytics
                </button>
                <button
                    type="button"
                    wire:click="$set('activeTab', 'student_directory')"
                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition-all flex items-center gap-2 {{ $activeTab === 'student_directory' ? 'bg-[#7C3AED] text-white shadow-2xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200/60 dark:hover:bg-slate-700/60' }}"
                >
                    <x-heroicon-o-users class="w-4 h-4" />
                    Student Roster
                </button>
                <button
                    type="button"
                    wire:click="$set('activeTab', 'course_directory')"
                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition-all flex items-center gap-2 {{ $activeTab === 'course_directory' ? 'bg-[#7C3AED] text-white shadow-2xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200/60 dark:hover:bg-slate-700/60' }}"
                >
                    <x-heroicon-o-book-open class="w-4 h-4" />
                    Course Catalog
                </button>
            </div>
        </div>

        {{-- TAB 1: STUDENT REPORT GENERATOR --}}
        @if ($activeTab === 'student')
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- Generator Controls (4 cols) --}}
                <div class="lg:col-span-4 edtech-card bg-white dark:bg-[#102028] rounded-2xl p-5 sm:p-6 border border-slate-100 dark:border-[#233842] shadow-sm space-y-5">
                    <div class="flex items-center gap-2 pb-3 border-b border-slate-100 dark:border-[#233842]">
                        <div class="w-7 h-7 rounded-lg bg-purple-50 text-[#7C3AED] dark:bg-purple-950/40 dark:text-purple-300 flex items-center justify-center">
                            <x-heroicon-o-adjustments-horizontal class="w-4 h-4" />
                        </div>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                            Report Parameters
                        </h3>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Select Student <span class="text-rose-500">*</span>
                        </label>
                        <select wire:model.live="selectedStudentId" class="w-full text-xs font-semibold rounded-xl border border-slate-200 dark:border-[#233842] bg-white dark:bg-[#0b151a] text-slate-800 dark:text-slate-100 px-3.5 py-2.5 focus:ring-2 focus:ring-[#7C3AED]">
                            <option value="">-- Choose a Student --</option>
                            @foreach ($this->students as $st)
                                <option value="{{ $st->id }}">{{ $st->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Filter by Course (Optional)
                        </label>
                        <select wire:model.live="selectedCourseId" class="w-full text-xs font-semibold rounded-xl border border-slate-200 dark:border-[#233842] bg-white dark:bg-[#0b151a] text-slate-800 dark:text-slate-100 px-3.5 py-2.5 focus:ring-2 focus:ring-[#7C3AED]">
                            <option value="">-- All Enrolled Courses (Full Transcript) --</option>
                            @foreach ($this->courses as $c)
                                <option value="{{ $c->id }}">{{ $c->title }} ({{ $c->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-[#233842] space-y-2.5">
                        <label class="flex items-center gap-2.5 cursor-pointer text-xs font-semibold text-slate-700 dark:text-slate-300">
                            <input type="checkbox" wire:model.live="includeAnswerSheets" class="rounded-lg border-slate-300 dark:border-slate-700 text-[#7C3AED] focus:ring-[#7C3AED]">
                            <span>Include Full <strong>Quiz Answer Sheets</strong></span>
                        </label>
                        <label class="flex items-center gap-2.5 cursor-pointer text-xs font-semibold text-slate-700 dark:text-slate-300">
                            <input type="checkbox" wire:model.live="includeAttendanceLog" class="rounded-lg border-slate-300 dark:border-slate-700 text-[#7C3AED] focus:ring-[#7C3AED]">
                            <span>Include Complete <strong>Attendance Log</strong></span>
                        </label>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-[#233842] space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                                Instructor Narrative Input
                            </label>
                            @if ($selectedStudentId)
                                <button
                                    type="button"
                                    wire:click="saveNarrative"
                                    class="text-[11px] font-bold text-[#3b0764] dark:text-purple-300 hover:underline cursor-pointer"
                                >
                                    Save Remarks
                                </button>
                            @endif
                        </div>
                        <textarea
                            wire:model.live.debounce.400ms="instructorNarrative"
                            rows="3"
                            placeholder="Write qualitative observations, strengths, progress notes, or recommendations to include in the PDF report..."
                            class="w-full text-xs font-medium rounded-xl border border-slate-200 dark:border-[#233842] bg-white dark:bg-[#0b151a] text-slate-800 dark:text-slate-100 px-3.5 py-2.5 focus:ring-2 focus:ring-[#3b0764]"
                        ></textarea>
                    </div>

                    <div class="pt-4 border-t border-slate-100 dark:border-[#233842] flex flex-col gap-2.5">
                        <button
                            type="button"
                            wire:click="downloadStudentPdf"
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl font-extrabold text-xs shadow-2xs transition-all bg-[#3b0764] hover:bg-[#2e1065] text-white"
                        >
                            <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                            Download Official PDF Report
                        </button>
                        @if ($selectedStudentId)
                            <a
                                href="{{ route('reports.student', ['student' => $selectedStudentId, 'course_id' => $selectedCourseId, 'include_answer_sheets' => $includeAnswerSheets ? 1 : 0, 'include_attendance_log' => $includeAttendanceLog ? 1 : 0, 'instructor_narrative' => $instructorNarrative, 'stream' => 1]) }}"
                                target="_blank"
                                class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl font-extrabold text-xs transition-all border border-slate-200 dark:border-[#233842] bg-slate-50 dark:bg-[#0b151a] text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-[#162933]"
                            >
                                <x-heroicon-o-arrow-top-right-on-square class="w-4 h-4" />
                                Preview PDF in Browser
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Live Dossier Preview (8 cols) --}}
                <div class="lg:col-span-8 edtech-card bg-white dark:bg-[#102028] rounded-2xl p-5 sm:p-6 border border-slate-100 dark:border-[#233842] shadow-sm">
                    @php
                        $targetStudent = $selectedStudentId
                            ? \App\Models\User::with(['enrollments.course.intakes', 'enrollments.intake'])->find($selectedStudentId)
                            : null;
                        $scopedReportCourse = $selectedCourseId ? \App\Models\Course::find($selectedCourseId) : null;
                        $hideGamificationPreview = $scopedReportCourse
                            ? $scopedReportCourse->isPlayItForward()
                            : ($targetStudent && $targetStudent->enrollments->count() === 1 && ($targetStudent->enrollments->first()?->course?->isPlayItForward() ?? false));
                    @endphp

                    @if ($targetStudent)
                        <div class="space-y-6">
                            {{-- Header Student Profile --}}
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 dark:border-[#233842] gap-4">
                                <div class="flex items-center gap-3.5">
                                    <div class="w-12 h-12 rounded-xl bg-purple-50 dark:bg-purple-950/40 border border-purple-100 dark:border-purple-900/50 text-[#7C3AED] dark:text-purple-300 font-black text-base flex items-center justify-center">
                                        {{ strtoupper(substr($targetStudent->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <h3 class="text-base font-extrabold text-slate-900 dark:text-slate-100">
                                            {{ $targetStudent->name }}
                                        </h3>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                                            {{ $targetStudent->email }} • Joined {{ $targetStudent->created_at ? $targetStudent->created_at->format('M Y') : 'N/A' }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="px-3 py-1 text-xs font-black rounded-lg bg-purple-50 text-[#7C3AED] dark:bg-purple-950/40 dark:text-purple-300 border border-purple-100 dark:border-purple-900/50">
                                        {{ strtoupper($targetStudent->track ?? 'LEARNER') }} TRACK
                                    </span>
                                </div>
                            </div>

                            {{-- Aggregate Stat Tiles --}}
                            @if (! $hideGamificationPreview)
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#0b151a] border border-slate-100 dark:border-[#233842] text-center">
                                        <div class="text-xs font-black uppercase text-slate-400 dark:text-slate-500">XP Points</div>
                                        <div class="text-base font-black text-slate-800 dark:text-slate-100 mt-0.5">
                                            {{ number_format($targetStudent->lifetime_xp ?? 0) }}
                                        </div>
                                    </div>
                                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#0b151a] border border-slate-100 dark:border-[#233842] text-center">
                                        <div class="text-xs font-black uppercase text-slate-400 dark:text-slate-500">Spendable Coins</div>
                                        <div class="text-base font-black text-[#7C3AED] dark:text-purple-300 mt-0.5">
                                            🪙 {{ number_format($targetStudent->spendable_coins ?? 0) }}
                                        </div>
                                    </div>
                                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#0b151a] border border-slate-100 dark:border-[#233842] text-center">
                                        <div class="text-xs font-black uppercase text-slate-400 dark:text-slate-500">Streak</div>
                                        <div class="text-base font-black text-orange-600 dark:text-orange-400 mt-0.5">
                                            🔥 {{ $targetStudent->current_streak ?? 0 }} Days
                                        </div>
                                    </div>
                                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#0b151a] border border-slate-100 dark:border-[#233842] text-center">
                                        <div class="text-xs font-black uppercase text-slate-400 dark:text-slate-500">Enrolled Courses</div>
                                        <div class="text-base font-black text-emerald-600 dark:text-emerald-400 mt-0.5">
                                            {{ $targetStudent->enrollments->count() }}
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- Enrolled Courses List --}}
                            <div>
                                <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-3">
                                    Enrolled Curriculum &amp; Standing
                                </h4>
                                <div class="space-y-2.5">
                                    @forelse ($targetStudent->enrollments as $enr)
                                        @php
                                            $enrCohortStart = $enr->intake?->start_date
                                                ?? $enr->course?->intakes?->firstWhere('is_active', true)?->start_date
                                                ?? $enr->created_at;
                                        @endphp
                                        <div class="p-3.5 rounded-xl border {{ $enr->isDropped() ? 'border-rose-200 dark:border-rose-900/50 bg-rose-50/40 dark:bg-rose-950/20' : 'border-slate-100 dark:border-[#233842] bg-slate-50/50 dark:bg-[#0b151a]' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                            <div>
                                                <div class="text-xs font-extrabold text-slate-800 dark:text-slate-200">
                                                    {{ $enr->course->title ?? 'Course' }}
                                                </div>
                                                <div class="text-[11px] text-slate-400 dark:text-slate-500 font-medium">
                                                    Code: {{ $enr->course->code ?? 'N/A' }}
                                                    • Enrollment Date (Cohort Start): {{ $enrCohortStart ? \Carbon\Carbon::parse($enrCohortStart)->format('M d, Y') : '-' }}
                                                    @if ($enr->intake?->name)
                                                        • {{ $enr->intake->name }}
                                                    @endif
                                                </div>
                                                @if ($enr->isDropped() && $enr->drop_reason)
                                                    <div class="mt-1.5 text-[11px] font-semibold text-rose-700 dark:text-rose-300">
                                                        Drop Comments: {{ $enr->drop_reason }}
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                                @if ($enr->isDropped())
                                                    <span class="px-2.5 py-1 text-[11px] font-extrabold rounded-lg bg-rose-100 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300 border border-rose-200 dark:border-rose-900/50">
                                                        Dropped{{ $enr->dropped_at ? ' (' . $enr->dropped_at->format('M d, Y') . ')' : '' }}
                                                    </span>
                                                    <button
                                                        type="button"
                                                        wire:click="reinstateStudentEnrollment({{ $enr->id }})"
                                                        class="px-2.5 py-1 text-[11px] font-bold rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 cursor-pointer"
                                                    >
                                                        Re-instate
                                                    </button>
                                                @elseif ($enr->isCompleted())
                                                    <span class="px-2.5 py-1 text-[11px] font-extrabold rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-100 dark:border-emerald-900/50">
                                                        ✓ Completed ({{ $enr->completed_at->format('M Y') }})
                                                    </span>
                                                    <button
                                                        type="button"
                                                        wire:click="openDropModal({{ $enr->id }})"
                                                        class="px-2.5 py-1 text-[11px] font-bold rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 cursor-pointer"
                                                    >
                                                        Drop Student
                                                    </button>
                                                @else
                                                    <span class="px-2.5 py-1 text-[11px] font-extrabold rounded-lg bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-100 dark:border-amber-900/50">
                                                        In Progress
                                                    </span>
                                                    <button
                                                        type="button"
                                                        wire:click="openDropModal({{ $enr->id }})"
                                                        class="px-2.5 py-1 text-[11px] font-bold rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 cursor-pointer"
                                                    >
                                                        Drop Student
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-xs text-slate-400 italic">No courses currently enrolled.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="text-center py-12">
                            <x-heroicon-o-academic-cap class="w-12 h-12 text-slate-300 dark:text-slate-600 mx-auto mb-3" />
                            <h3 class="text-sm font-extrabold text-slate-800 dark:text-slate-200">No Student Selected</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-sm mx-auto">
                                Choose a student from the parameters menu on the left to preview their academic dossier and generate reports.
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- TAB 2: COURSE ANALYTICS GENERATOR --}}
        @if ($activeTab === 'course')
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-4 edtech-card bg-white dark:bg-[#102028] rounded-2xl p-5 sm:p-6 border border-slate-100 dark:border-[#233842] shadow-sm space-y-5">
                    <div class="flex items-center gap-2 pb-3 border-b border-slate-100 dark:border-[#233842]">
                        <div class="w-7 h-7 rounded-lg bg-purple-50 text-[#7C3AED] dark:bg-purple-950/40 dark:text-purple-300 flex items-center justify-center">
                            <x-heroicon-o-chart-bar-square class="w-4 h-4" />
                        </div>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                            Course Report Parameters
                        </h3>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Select Course <span class="text-rose-500">*</span>
                        </label>
                        <select wire:model.live="selectedCourseId" class="w-full text-xs font-semibold rounded-xl border border-slate-200 dark:border-[#233842] bg-white dark:bg-[#0b151a] text-slate-800 dark:text-slate-100 px-3.5 py-2.5 focus:ring-2 focus:ring-[#7C3AED]">
                            <option value="">-- Choose a Course --</option>
                            @foreach ($this->courses as $c)
                                <option value="{{ $c->id }}">{{ $c->title }} ({{ $c->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Filter by Cohort / Intake (Optional)
                        </label>
                        <select wire:model.live="selectedIntakeId" class="w-full text-xs font-semibold rounded-xl border border-slate-200 dark:border-[#233842] bg-white dark:bg-[#0b151a] text-slate-800 dark:text-slate-100 px-3.5 py-2.5 focus:ring-2 focus:ring-[#7C3AED]">
                            <option value="">-- All Enrolled Cohorts --</option>
                            @foreach ($this->intakes as $intk)
                                <option value="{{ $intk->id }}">{{ $intk->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="pt-4 border-t border-slate-100 dark:border-[#233842] flex flex-col gap-2.5">
                        <button
                            type="button"
                            wire:click="downloadCoursePdf"
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl font-extrabold text-xs shadow-2xs transition-all bg-[#7C3AED] hover:bg-[#6D28D9] text-white"
                        >
                            <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                            Download Executive Analytics PDF
                        </button>
                        @if ($selectedCourseId)
                            <a
                                href="{{ route('reports.course', ['course' => $selectedCourseId, 'intake_id' => $selectedIntakeId, 'stream' => 1]) }}"
                                target="_blank"
                                class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl font-extrabold text-xs transition-all border border-slate-200 dark:border-[#233842] bg-slate-50 dark:bg-[#0b151a] text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-[#162933]"
                            >
                                <x-heroicon-o-arrow-top-right-on-square class="w-4 h-4" />
                                Preview PDF in Browser
                            </a>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-8 edtech-card bg-white dark:bg-[#102028] rounded-2xl p-5 sm:p-6 border border-slate-100 dark:border-[#233842] shadow-sm">
                    @php
                        $targetCourse = $selectedCourseId ? \App\Models\Course::with(['enrollments', 'intakes'])->find($selectedCourseId) : null;
                        $courseAnalytics = $targetCourse
                            ? app(\App\Services\ReportGenerationService::class)->getCourseAnalyticsData($targetCourse, $selectedIntakeId)
                            : null;
                    @endphp

                    @if ($targetCourse && $courseAnalytics)
                        <div class="space-y-6">
                            <div class="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-[#233842]">
                                <div>
                                    <h3 class="text-base font-extrabold text-slate-900 dark:text-slate-100">
                                        {{ $targetCourse->title }}
                                    </h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                                        Code: {{ $targetCourse->code }} • {{ $courseAnalytics['total_students'] }} Enrolled • {{ $courseAnalytics['attendance']['total_all_scheduled_sessions'] }} Total Scheduled ({{ $courseAnalytics['attendance']['total_sessions'] }} held to {{ $courseAnalytics['as_of_date'] }})
                                    </p>
                                </div>
                                <span class="px-2.5 py-1 text-xs font-black rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-100 dark:border-emerald-900/50">
                                    {{ $targetCourse->is_active ? 'ACTIVE' : 'ARCHIVED' }}
                                </span>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#0b151a] border border-slate-100 dark:border-[#233842] text-center">
                                    <div class="text-xs font-black uppercase text-slate-400 dark:text-slate-500">Enrolled Students</div>
                                    <div class="text-base font-black text-slate-800 dark:text-slate-100 mt-0.5">
                                        {{ $courseAnalytics['total_students'] }}
                                    </div>
                                </div>
                                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#0b151a] border border-slate-100 dark:border-[#233842] text-center">
                                    <div class="text-xs font-black uppercase text-slate-400 dark:text-slate-500">Completed</div>
                                    <div class="text-base font-black text-emerald-600 dark:text-emerald-400 mt-0.5">
                                        {{ $courseAnalytics['completed_students_count'] }}
                                    </div>
                                </div>
                                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#0b151a] border border-slate-100 dark:border-[#233842] text-center">
                                    <div class="text-xs font-black uppercase text-slate-400 dark:text-slate-500">Attendance (To Date)</div>
                                    <div class="text-base font-black text-[#3b0764] dark:text-purple-300 mt-0.5">
                                        {{ $courseAnalytics['attendance']['rate'] }}%
                                    </div>
                                </div>
                                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-[#0b151a] border border-slate-100 dark:border-[#233842] text-center">
                                    <div class="text-xs font-black uppercase text-slate-400 dark:text-slate-500">Dropped</div>
                                    <div class="text-base font-black text-rose-600 dark:text-rose-400 mt-0.5">
                                        {{ $courseAnalytics['dropped_students_count'] ?? 0 }}
                                    </div>
                                </div>
                            </div>

                            {{-- Live Charts Preview --}}
                            @if (! empty($courseAnalytics['charts']))
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div class="p-4 rounded-xl border border-slate-100 dark:border-[#233842] bg-slate-50/40 dark:bg-[#0b151a]">
                                        <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                                            Attendance Composition
                                        </div>
                                        <img src="{{ $courseAnalytics['charts']['attendance_donut'] }}" class="w-full max-w-[260px] h-auto mx-auto rounded-lg" alt="Attendance Composition Chart">
                                    </div>
                                    <div class="p-4 rounded-xl border border-slate-100 dark:border-[#233842] bg-slate-50/40 dark:bg-[#0b151a]">
                                        <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                                            Gender Distribution
                                        </div>
                                        <img src="{{ $courseAnalytics['charts']['gender_donut'] }}" class="w-full max-w-[260px] h-auto mx-auto rounded-lg" alt="Gender Distribution Chart">
                                    </div>
                                </div>
                            @endif

                            {{-- Gender-Based Breakdown Preview --}}
                            @if (! empty($courseAnalytics['gender_breakdown']))
                                <div>
                                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2.5">
                                        Gender-Based Enrollment &amp; Performance
                                    </h4>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                        @foreach ($courseAnalytics['gender_breakdown'] as $gRow)
                                            <div class="p-3 rounded-xl border border-slate-100 dark:border-[#233842] bg-slate-50/60 dark:bg-[#0b151a]">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-xs font-extrabold text-slate-900 dark:text-slate-100">{{ $gRow['label'] }}</span>
                                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-purple-50 text-[#3b0764] dark:bg-purple-950/40 dark:text-purple-300">
                                                        {{ $gRow['count'] }} ({{ $gRow['share_pct'] }}%)
                                                    </span>
                                                </div>
                                                <div class="mt-2 space-y-1 text-[11px] text-slate-600 dark:text-slate-400 font-medium">
                                                    <div>Attendance: <strong class="text-slate-900 dark:text-slate-100">{{ $gRow['attendance_rate'] }}%</strong></div>
                                                    <div>Completed: <strong class="text-emerald-600">{{ $gRow['completed_count'] }}</strong> • Dropped: <strong class="text-rose-600">{{ $gRow['dropped_count'] }}</strong></div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="text-center py-12">
                            <x-heroicon-o-chart-bar-square class="w-12 h-12 text-slate-300 dark:text-slate-600 mx-auto mb-3" />
                            <h3 class="text-sm font-extrabold text-slate-800 dark:text-slate-200">No Course Selected</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-sm mx-auto">
                                Select a course from the parameters menu to generate executive cohort metrics and analytics.
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- TAB 3: STUDENT ROSTER DIRECTORY --}}
        @if ($activeTab === 'student_directory')
            <div class="edtech-card bg-white dark:bg-[#102028] rounded-2xl p-5 sm:p-6 border border-slate-100 dark:border-[#233842] shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-[#233842]">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-slate-100">
                            Student Roster & 1-Click PDF Generation
                        </h3>
                        <p class="text-xs text-slate-400 dark:text-slate-500 font-medium">
                            Generate and download official academic dossiers for any learner.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Search by name or email..."
                            class="text-xs font-semibold rounded-xl border border-slate-200 dark:border-[#233842] bg-white dark:bg-[#0b151a] text-slate-800 dark:text-slate-100 px-3.5 py-2 focus:ring-2 focus:ring-[#7C3AED] w-64"
                        >
                    </div>
                </div>

                @php
                    $rosterHideGamification = $this->courses->isNotEmpty() && $this->courses->every(fn ($c) => $c->isPlayItForward());
                @endphp
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 dark:border-[#233842] text-slate-400 font-extrabold uppercase text-[10px]">
                                <th class="py-2.5 px-3">Student</th>
                                <th class="py-2.5 px-3">Track</th>
                                <th class="py-2.5 px-3">Enrolled Courses</th>
                                @if (! $rosterHideGamification)
                                    <th class="py-2.5 px-3">XP / Coins</th>
                                @endif
                                <th class="py-2.5 px-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-[#233842]">
                            @forelse ($this->students as $st)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-[#162933]/50 transition-colors">
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-slate-800 dark:text-slate-200">{{ $st->name }}</div>
                                        <div class="text-[11px] text-slate-400 font-medium">{{ $st->email }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 text-[10px] font-black rounded-md bg-purple-50 text-[#7C3AED] dark:bg-purple-950/40 dark:text-purple-300">
                                            {{ strtoupper($st->track ?? 'LEARNER') }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 font-semibold text-slate-700 dark:text-slate-300">
                                        {{ $st->enrollments->count() }} Courses
                                    </td>
                                    @if (! $rosterHideGamification)
                                        <td class="py-3 px-3 text-slate-700 dark:text-slate-300 font-medium">
                                            {{ number_format($st->lifetime_xp ?? 0) }} XP • 🪙 {{ number_format($st->spendable_coins ?? 0) }}
                                        </td>
                                    @endif
                                    <td class="py-3 px-3 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                wire:click="downloadStudentPdf({{ $st->id }})"
                                                class="px-2.5 py-1.5 rounded-lg bg-[#7C3AED] hover:bg-[#6D28D9] text-white font-extrabold text-[11px] inline-flex items-center gap-1 shadow-2xs"
                                                title="Download PDF"
                                            >
                                                <x-heroicon-o-arrow-down-tray class="w-3.5 h-3.5" />
                                                PDF
                                            </button>
                                            <a
                                                href="{{ route('reports.student', ['student' => $st->id, 'stream' => 1]) }}"
                                                target="_blank"
                                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-[#233842] bg-slate-50 dark:bg-[#0b151a] text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-[#162933] font-bold text-[11px] inline-flex items-center gap-1"
                                                title="Preview"
                                            >
                                                <x-heroicon-o-eye class="w-3.5 h-3.5" />
                                                View
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-6 text-slate-400 font-medium italic">
                                        No students matching your search criteria.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- TAB 4: COURSE DIRECTORY --}}
        @if ($activeTab === 'course_directory')
            <div class="edtech-card bg-white dark:bg-[#102028] rounded-2xl p-5 sm:p-6 border border-slate-100 dark:border-[#233842] shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-[#233842]">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-slate-100">
                            Course Catalog & Analytics Reports
                        </h3>
                        <p class="text-xs text-slate-400 dark:text-slate-500 font-medium">
                            Generate comprehensive analytics and grade distributions for each course.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach ($this->courses as $c)
                        <div class="p-4 rounded-xl border border-slate-100 dark:border-[#233842] bg-slate-50/50 dark:bg-[#0b151a] flex flex-col justify-between space-y-3">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-black uppercase text-slate-400">
                                        {{ $c->code ?? 'COURSE' }}
                                    </span>
                                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-md bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                        {{ $c->enrollments->count() }} Enrolled
                                    </span>
                                </div>
                                <h4 class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-1">
                                    {{ $c->title }}
                                </h4>
                            </div>

                            <div class="flex items-center gap-2 pt-2 border-t border-slate-100 dark:border-[#233842]">
                                <button
                                    type="button"
                                    wire:click="downloadCoursePdf({{ $c->id }})"
                                    class="flex-1 px-3 py-1.5 rounded-lg bg-[#7C3AED] hover:bg-[#6D28D9] text-white font-extrabold text-[11px] inline-flex items-center justify-center gap-1.5 shadow-2xs"
                                >
                                    <x-heroicon-o-arrow-down-tray class="w-3.5 h-3.5" />
                                    Analytics PDF
                                </button>
                                <a
                                    href="{{ route('reports.course', ['course' => $c->id, 'stream' => 1]) }}"
                                    target="_blank"
                                    class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-[#233842] bg-slate-50 dark:bg-[#0b151a] text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-[#162933] font-bold text-[11px] inline-flex items-center justify-center gap-1"
                                >
                                    <x-heroicon-o-eye class="w-3.5 h-3.5" />
                                    Preview
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Drop Student Modal --}}
        @if ($showDropModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white dark:bg-[#102028] border border-slate-200 dark:border-[#233842] p-5 space-y-4">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-slate-100">Drop Student from Course</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Select the drop date and enter instructor comments explaining why the student was dropped. Both appear on the student's report.
                        </p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Date Dropped <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="date"
                            wire:model="dropDate"
                            class="w-full text-xs rounded-xl border border-slate-200 dark:border-[#233842] bg-white dark:bg-[#0b151a] text-slate-800 dark:text-slate-100 px-3.5 py-2.5"
                        />
                        @error('dropDate')
                            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Instructor Comments (Reason Dropped) <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            wire:model="dropReason"
                            rows="3"
                            placeholder="Explain why this student is being dropped..."
                            class="w-full text-xs rounded-xl border border-slate-200 dark:border-[#233842] bg-white dark:bg-[#0b151a] text-slate-800 dark:text-slate-100 px-3.5 py-2.5"
                        ></textarea>
                        @error('dropReason')
                            <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            wire:click="closeDropModal"
                            class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-[#233842] text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            wire:click="confirmDropStudent"
                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-xs font-extrabold text-white cursor-pointer"
                        >
                            Confirm Drop Student
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
