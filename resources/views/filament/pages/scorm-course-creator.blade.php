<x-filament-panels::page>
    <div x-data="{ classroomSubTab: 'overview' }" class="space-y-6">

        {{-- Published Success Banner --}}
        @if($publishedClassroomUrl)
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-2xl border border-emerald-300 bg-emerald-50/90 p-4 sm:px-6 dark:border-emerald-800 dark:bg-emerald-950/50">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Course Published &amp; Live</p>
                    <p class="text-sm sm:text-base font-bold text-slate-900 dark:text-white mt-0.5">
                        {{ $publishedCourseTitle }} is ready with progressive SCORM/xAPI modules and Classroom tabs.
                    </p>
                </div>
                <a
                    href="{{ $publishedClassroomUrl }}"
                    target="_blank"
                    class="inline-flex items-center justify-center rounded-xl bg-[#0A2D27] hover:bg-teal-800 px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-sm transition shrink-0"
                >
                    Open Live Classroom &rarr;
                </a>
            </div>
        @endif

        {{-- Top Stepper + Quick Action Bar --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 sm:p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white">
                        Build Interactive SCORM 1.2, SCORM 2004 &amp; xAPI Courses
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Import documents or media, build lessons &amp; interactive quizzes, configure all 6 Classroom tabs, and publish in one click.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <button
                        type="button"
                        wire:click="loadSampleBlueprint"
                        class="rounded-xl border border-slate-300 bg-slate-50 hover:bg-slate-100 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 transition"
                    >
                        Load Sample Course
                    </button>
                    <button
                        type="button"
                        wire:click="downloadPackageZip"
                        wire:loading.attr="disabled"
                        class="rounded-xl border border-teal-600 bg-white hover:bg-teal-50 px-3.5 py-2 text-xs font-bold text-teal-700 dark:bg-slate-900 dark:text-teal-300 dark:hover:bg-slate-800 transition"
                    >
                        Download .ZIP
                    </button>
                    <button
                        type="button"
                        wire:click="publishCourse"
                        wire:loading.attr="disabled"
                        class="rounded-xl bg-teal-600 hover:bg-teal-500 px-4 py-2 text-xs font-bold text-white shadow-xs transition"
                    >
                        <span wire:loading.remove wire:target="publishCourse">Publish to Classroom</span>
                        <span wire:loading wire:target="publishCourse">Publishing...</span>
                    </button>
                </div>
            </div>

            {{-- 4-Step Visual Navigation --}}
            @php
                $totalStepsCount = collect($modules)->sum(fn ($m) => count($m['items'] ?? []));
                $totalQuizzesCount = collect($modules)->sum(fn ($m) => collect($m['items'] ?? [])->where('type', 'quiz')->count());
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                @foreach([
                    1 => ['title' => '1. Setup & Smart Import', 'sub' => 'Course target, standard & file import'],
                    2 => ['title' => '2. Curriculum & Media', 'sub' => count($modules) . ' modules · ' . $totalStepsCount . ' items'],
                    3 => ['title' => '3. Interactive Quiz Builder', 'sub' => $totalQuizzesCount . ' interactive quiz(zes)'],
                    4 => ['title' => '4. Classroom Tabs & Publish', 'sub' => 'Overview, Q&A, Notes, Announcements...'],
                ] as $stepNum => $meta)
                    <button
                        type="button"
                        wire:click="$set('activeStep', {{ $stepNum }})"
                        class="text-left rounded-xl border p-3 transition {{ $activeStep === $stepNum ? 'border-teal-600 bg-teal-50/70 dark:border-teal-500 dark:bg-teal-950/40' : 'border-slate-200 hover:border-slate-300 dark:border-slate-800 dark:hover:border-slate-700' }}"
                    >
                        <p class="text-xs font-bold {{ $activeStep === $stepNum ? 'text-teal-800 dark:text-teal-300' : 'text-slate-800 dark:text-slate-200' }}">{{ $meta['title'] }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">{{ $meta['sub'] }}</p>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- ========================================== --}}
        {{-- STEP 1: COURSE SETUP & SMART MEDIA IMPORT  --}}
        {{-- ========================================== --}}
        @if($activeStep === 1)
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Left: Course Target & Standard --}}
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 sm:p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900 space-y-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Course Destination &amp; Standard</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Create a brand-new interactive course or publish into an existing course.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            type="button"
                            wire:click="$set('publishTarget', 'new')"
                            class="rounded-xl border px-3.5 py-2.5 text-xs font-bold transition {{ $publishTarget === 'new' ? 'border-teal-600 bg-teal-50 text-teal-800 dark:bg-teal-950/50 dark:text-teal-300' : 'border-slate-200 text-slate-600 dark:border-slate-700 dark:text-slate-300' }}"
                        >
                            Create New Course
                        </button>
                        <button
                            type="button"
                            wire:click="$set('publishTarget', 'existing')"
                            class="rounded-xl border px-3.5 py-2.5 text-xs font-bold transition {{ $publishTarget === 'existing' ? 'border-teal-600 bg-teal-50 text-teal-800 dark:bg-teal-950/50 dark:text-teal-300' : 'border-slate-200 text-slate-600 dark:border-slate-700 dark:text-slate-300' }}"
                        >
                            Attach to Existing Course
                        </button>
                    </div>

                    @if($publishTarget === 'existing')
                        <div class="space-y-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Select Target Course</label>
                                <select wire:model="targetCourseId" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                    <option value="">-- Choose a course --</option>
                                    @foreach($availableCourses as $c)
                                        <option value="{{ $c->id }}">{{ $c->code ? $c->code . ' · ' : '' }}{{ $c->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300 cursor-pointer">
                                <input type="checkbox" wire:model="replaceExistingPackages" class="rounded accent-teal-600" />
                                <span>Replace previous SCORM/xAPI modules on this course when publishing</span>
                            </label>
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Course Title</label>
                                <input type="text" wire:model="courseTitle" placeholder="e.g. Microsoft Office Suite Mastery" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Course Code</label>
                                <input type="text" wire:model="courseCode" placeholder="e.g. MSO-101" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Learning Mode</label>
                            <select wire:model="deliveryMode" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                <option value="self_paced">Self-Paced Classroom (SCORM / Interactive Only)</option>
                                <option value="hybrid">Hybrid (Live Cohort Sessions + SCORM Classroom)</option>
                            </select>
                        </div>
                    @endif

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Package Standard</label>
                        <select wire:model="standard" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            <option value="scorm_12">SCORM 1.2 (Recommended — Universal LMS Support)</option>
                            <option value="scorm_2004">SCORM 2004 (3rd Edition — Progress Measure Support)</option>
                            <option value="xapi">xAPI / Tin Can (Statement Stream + Multi-SCO)</option>
                        </select>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="button" wire:click="$set('activeStep', 2)" class="rounded-xl bg-[#0A2D27] hover:bg-teal-800 px-4 py-2 text-xs font-bold text-white transition">
                            Continue to Curriculum &rarr;
                        </button>
                    </div>
                </div>

                {{-- Right: Smart Multi-Format Importer --}}
                <div class="rounded-2xl border border-teal-200/80 bg-teal-50/40 p-5 sm:p-6 shadow-xs dark:border-teal-900/60 dark:bg-slate-900 space-y-4">
                    <div>
                        <span class="inline-block rounded-full bg-teal-100 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-teal-800 dark:bg-teal-950 dark:text-teal-300">
                            Smart Importer
                        </span>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white mt-1.5">Auto-Build Modules from Existing Files or Notes</h3>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                            Upload a Word doc (<code>.docx</code>), Markdown (<code>.md</code>), JSON blueprint (<code>.json</code>), CSV quiz/lesson sheet (<code>.csv</code>), HTML, or existing <code>.zip</code> — or paste your outline below.
                        </p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Upload Source File (Optional)</label>
                        <input
                            type="file"
                            wire:model="importFile"
                            accept=".docx,.xlsx,.md,.txt,.json,.csv,.html,.htm,.zip"
                            class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-600 file:px-3.5 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-teal-500 dark:text-slate-300"
                        />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Or Paste Syllabus / Markdown / YouTube Links / JSON</label>
                        <textarea
                            wire:model="pastedImportText"
                            rows="6"
                            placeholder="# Course Title&#10;## Module 1: Getting Started&#10;### Lesson 1: Core Concepts&#10;https://www.youtube.com/watch?v=...&#10;Write your lesson notes here..."
                            class="w-full rounded-xl border border-slate-300 bg-white p-3 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-950 dark:text-white"
                        ></textarea>
                    </div>

                    <button
                        type="button"
                        wire:click="runSmartImport"
                        wire:loading.attr="disabled"
                        class="w-full rounded-xl bg-teal-600 hover:bg-teal-500 px-4 py-2.5 text-xs font-bold text-white shadow-xs transition"
                    >
                        <span wire:loading.remove wire:target="runSmartImport,importFile">Auto-Generate Modules &amp; Lessons</span>
                        <span wire:loading wire:target="runSmartImport,importFile">Analyzing &amp; Building Curriculum...</span>
                    </button>
                </div>
            </div>
        @endif

        {{-- ========================================== --}}
        {{-- STEP 2: VISUAL CURRICULUM & MEDIA BUILDER  --}}
        {{-- ========================================== --}}
        @if($activeStep === 2)
            <div class="space-y-5">
                @foreach($modules as $mIdx => $module)
                    <div wire:key="mod-{{ $mIdx }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                            <div class="flex items-center gap-2.5 flex-1">
                                <span class="rounded-lg bg-[#0A2D27] px-2.5 py-1 text-xs font-bold text-teal-300 shrink-0">Section {{ $mIdx + 1 }}</span>
                                <input
                                    type="text"
                                    wire:model="modules.{{ $mIdx }}.title"
                                    placeholder="Module title..."
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white"
                                />
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                <button type="button" wire:click="addItem({{ $mIdx }}, 'lesson')" class="rounded-lg bg-teal-50 hover:bg-teal-100 px-2.5 py-1.5 text-xs font-bold text-teal-800 dark:bg-teal-950 dark:text-teal-300">+ Lesson</button>
                                <button type="button" wire:click="addItem({{ $mIdx }}, 'quiz')" class="rounded-lg bg-amber-50 hover:bg-amber-100 px-2.5 py-1.5 text-xs font-bold text-amber-800 dark:bg-amber-950 dark:text-amber-300">+ Quiz</button>
                                <button type="button" wire:click="addItem({{ $mIdx }}, 'assignment')" class="rounded-lg bg-sky-50 hover:bg-sky-100 px-2.5 py-1.5 text-xs font-bold text-sky-800 dark:bg-sky-950 dark:text-sky-300">+ Lab / Checklist</button>
                                <button type="button" wire:click="addItem({{ $mIdx }}, 'flashcards')" class="rounded-lg bg-purple-50 hover:bg-purple-100 px-2.5 py-1.5 text-xs font-bold text-purple-800 dark:bg-purple-950 dark:text-purple-300">+ Flashcards</button>
                                @if(count($modules) > 1)
                                    <button type="button" wire:click="removeModule({{ $mIdx }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40">Delete Section</button>
                                @endif
                            </div>
                        </div>

                        <div class="space-y-4">
                            @foreach(($module['items'] ?? []) as $iIdx => $item)
                                <div wire:key="mod-{{ $mIdx }}-item-{{ $iIdx }}" class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-950/50 space-y-3">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 flex-1">
                                            <span class="rounded px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider {{ $item['type'] === 'quiz' ? 'bg-amber-200/80 text-amber-900' : ($item['type'] === 'assignment' ? 'bg-sky-200/80 text-sky-900' : ($item['type'] === 'flashcards' ? 'bg-purple-200/80 text-purple-900' : 'bg-teal-200/80 text-teal-900')) }}">
                                                {{ $item['type'] }}
                                            </span>
                                            <input
                                                type="text"
                                                wire:model="modules.{{ $mIdx }}.items.{{ $iIdx }}.title"
                                                placeholder="Step title..."
                                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-semibold text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                            />
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            @if($item['type'] === 'quiz')
                                                <button type="button" wire:click="$set('activeStep', 3)" class="rounded-lg bg-amber-500 hover:bg-amber-400 px-3 py-1 text-xs font-bold text-slate-950">
                                                    Edit Questions ({{ count($item['questions'] ?? []) }}) &rarr;
                                                </button>
                                            @endif
                                            <button type="button" wire:click="removeItem({{ $mIdx }}, {{ $iIdx }})" class="text-xs font-semibold text-rose-600 hover:underline">Remove</button>
                                        </div>
                                    </div>

                                    @if($item['type'] === 'lesson' || $item['type'] === 'assignment')
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                            <div>
                                                <label class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Video URL (YouTube, Vimeo, or Direct MP4 — Optional)</label>
                                                <input
                                                    type="text"
                                                    wire:model="modules.{{ $mIdx }}.items.{{ $iIdx }}.video_url"
                                                    placeholder="https://www.youtube.com/watch?v=..."
                                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                                />
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Bundle Media File (MP4, Audio MP3, PDF, Image — Optional)</label>
                                                <input
                                                    type="file"
                                                    wire:model="itemMediaUploads.{{ $mIdx }}.{{ $iIdx }}"
                                                    accept=".mp4,.webm,.mp3,.wav,.pdf,.png,.jpg,.jpeg,.webp,.docx,.xlsx,.pptx"
                                                    class="block w-full text-xs text-slate-600 file:mr-2 file:rounded file:border-0 file:bg-slate-200 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-slate-800 dark:text-slate-300"
                                                />
                                            </div>
                                        </div>

                                        <div>
                                            <label class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Content (Markdown or HTML supported)</label>
                                            <textarea
                                                wire:model="modules.{{ $mIdx }}.items.{{ $iIdx }}.body"
                                                rows="4"
                                                placeholder="Write clear explanations, examples, or lab instructions..."
                                                class="w-full rounded-lg border border-slate-300 bg-white p-2.5 text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                            ></textarea>
                                        </div>

                                        @if($item['type'] === 'lesson')
                                            <div>
                                                <label class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Key Takeaway Callout (Optional)</label>
                                                <input
                                                    type="text"
                                                    wire:model="modules.{{ $mIdx }}.items.{{ $iIdx }}.takeaway"
                                                    placeholder="One-sentence summary highlighted at the bottom of the lesson..."
                                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                                />
                                            </div>
                                        @endif

                                        @if($item['type'] === 'assignment')
                                            <div class="space-y-2 pt-1">
                                                <div class="flex items-center justify-between">
                                                    <label class="text-xs font-bold text-slate-700 dark:text-slate-300">Deliverable Verification Checkboxes</label>
                                                    <button type="button" wire:click="addChecklistItem({{ $mIdx }}, {{ $iIdx }})" class="text-xs font-bold text-teal-700 hover:underline">+ Add Checkbox</button>
                                                </div>
                                                @foreach(($item['checklist'] ?? []) as $cIdx => $chk)
                                                    <div class="flex items-center gap-2">
                                                        <input type="text" wire:model="modules.{{ $mIdx }}.items.{{ $iIdx }}.checklist.{{ $cIdx }}" class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-white" />
                                                        <button type="button" wire:click="removeChecklistItem({{ $mIdx }}, {{ $iIdx }}, {{ $cIdx }})" class="text-xs text-rose-600">Remove</button>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    @elseif($item['type'] === 'flashcards')
                                        <div class="space-y-2">
                                            <div class="flex items-center justify-between">
                                                <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Flip Cards (Front Prompt / Back Explanation)</span>
                                                <button type="button" wire:click="addFlashcard({{ $mIdx }}, {{ $iIdx }})" class="text-xs font-bold text-teal-700 hover:underline">+ Add Card</button>
                                            </div>
                                            @foreach(($item['cards'] ?? []) as $fIdx => $card)
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 items-center">
                                                    <input type="text" wire:model="modules.{{ $mIdx }}.items.{{ $iIdx }}.cards.{{ $fIdx }}.front" placeholder="Front term / question" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-white" />
                                                    <div class="flex items-center gap-2">
                                                        <input type="text" wire:model="modules.{{ $mIdx }}.items.{{ $iIdx }}.cards.{{ $fIdx }}.back" placeholder="Back definition / answer" class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-white" />
                                                        <button type="button" wire:click="removeFlashcard({{ $mIdx }}, {{ $iIdx }}, {{ $fIdx }})" class="text-xs text-rose-600">×</button>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <button
                        type="button"
                        wire:click="addModule"
                        class="rounded-xl border-2 border-dashed border-teal-500/60 bg-teal-50/40 hover:bg-teal-50 px-5 py-2.5 text-xs font-bold text-teal-800 dark:text-teal-300 dark:hover:bg-teal-950/40 transition"
                    >
                        + Add Another Module Section
                    </button>
                    <button
                        type="button"
                        wire:click="$set('activeStep', 3)"
                        class="rounded-xl bg-[#0A2D27] hover:bg-teal-800 px-5 py-2.5 text-xs font-bold text-white transition"
                    >
                        Next: Interactive Quiz Builder &rarr;
                    </button>
                </div>
            </div>
        @endif

        {{-- ========================================== --}}
        {{-- STEP 3: INTERACTIVE QUIZ BUILDER           --}}
        {{-- ========================================== --}}
        @if($activeStep === 3)
            <div class="space-y-5">
                {{-- Starter Templates & Direct Bulk Quiz Import Bar --}}
                <div class="rounded-2xl border border-teal-200/80 bg-teal-50/50 p-4 sm:p-5 dark:border-teal-900/60 dark:bg-slate-900 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold text-slate-900 dark:text-white">Bulk Quiz Import &amp; Starter Templates</p>
                            <p class="text-[11px] text-slate-600 dark:text-slate-400">Download a starter template, fill in your Multiple Choice, True/False, or Short Answer questions, and click Import Quiz below.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button" wire:click="downloadQuizTemplate('csv')" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 transition">
                                CSV Template
                            </button>
                            <button type="button" wire:click="downloadQuizTemplate('xlsx')" class="rounded-lg border border-emerald-600 bg-white hover:bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 dark:bg-slate-800 dark:text-emerald-300 transition">
                                Excel (.xlsx) Template
                            </button>
                            <button type="button" wire:click="downloadQuizTemplate('json')" class="rounded-lg border border-amber-500 bg-white hover:bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-700 dark:bg-slate-800 dark:text-amber-300 transition">
                                JSON Template
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end border-t border-teal-200/70 pt-4 dark:border-slate-800">
                        <div class="md:col-span-3">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400">Target Module</label>
                            <select
                                wire:model="topQuizTargetModule"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 dark:border-slate-700 dark:bg-slate-950 dark:text-white"
                            >
                                @foreach($modules as $mOptionIdx => $mOption)
                                    <option value="{{ $mOptionIdx }}">{{ $mOption['title'] ?? ('Module ' . ($mOptionIdx + 1)) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-3">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400">Quiz Title (Optional)</label>
                            <input
                                type="text"
                                wire:model="topQuizTitle"
                                placeholder="e.g. Module 1 Assessment"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-950 dark:text-white"
                            />
                        </div>

                        <div class="md:col-span-4">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400">Choose CSV, Excel (.xlsx), or JSON File</label>
                            <input
                                type="file"
                                wire:model="topQuizImportFile"
                                accept=".csv,.xlsx,.json"
                                class="block w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-600 file:mr-2.5 file:rounded-lg file:border-0 file:bg-teal-600 file:px-3 file:py-1 file:text-xs file:font-bold file:text-white hover:file:bg-teal-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300"
                            />
                        </div>

                        <div class="md:col-span-2">
                            <button
                                type="button"
                                wire:click="importNewQuizFromFile"
                                wire:loading.attr="disabled"
                                wire:target="topQuizImportFile,importNewQuizFromFile"
                                class="w-full rounded-xl bg-[#0A2D27] hover:bg-teal-800 disabled:opacity-60 px-4 py-2.5 text-xs font-bold text-white shadow-xs transition"
                            >
                                <span wire:loading.remove wire:target="topQuizImportFile,importNewQuizFromFile">Import Quiz</span>
                                <span wire:loading wire:target="topQuizImportFile">Uploading...</span>
                                <span wire:loading wire:target="importNewQuizFromFile">Importing...</span>
                            </button>
                        </div>
                    </div>
                </div>

                @php $foundQuiz = false; @endphp
                @foreach($modules as $mIdx => $module)
                    @foreach(($module['items'] ?? []) as $iIdx => $item)
                        @if(($item['type'] ?? '') === 'quiz')
                            @php $foundQuiz = true; @endphp
                            <div wire:key="quiz-{{ $mIdx }}-{{ $iIdx }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 sm:p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900 space-y-4">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                                    <div>
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">{{ $module['title'] }}</span>
                                        <h3 class="text-base font-bold text-slate-900 dark:text-white">{{ $item['title'] }}</h3>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3">
                                        <div class="flex items-center gap-1.5 text-xs">
                                            <span class="font-semibold text-slate-600 dark:text-slate-400">Pass %:</span>
                                            <input type="number" min="1" max="100" wire:model="modules.{{ $mIdx }}.items.{{ $iIdx }}.pass_percentage" class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs font-bold dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                        </div>
                                        <button type="button" wire:click="addQuestion({{ $mIdx }}, {{ $iIdx }}, 'mcq')" class="rounded-lg bg-teal-600 hover:bg-teal-500 px-3 py-1.5 text-xs font-bold text-white">+ Multiple Choice</button>
                                        <button type="button" wire:click="addQuestion({{ $mIdx }}, {{ $iIdx }}, 'tf')" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-bold text-slate-700 dark:border-slate-700 dark:text-slate-200">+ True / False</button>
                                        <button type="button" wire:click="addQuestion({{ $mIdx }}, {{ $iIdx }}, 'short')" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-bold text-slate-700 dark:border-slate-700 dark:text-slate-200">+ Short Answer</button>
                                    </div>
                                </div>

                                {{-- Per-Quiz File Importer (.csv, .xlsx, .json) --}}
                                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/80 p-3.5 dark:border-slate-800 dark:bg-slate-950/60">
                                    <div class="flex-1">
                                        <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Import Questions from CSV, Excel (.xlsx), or JSON</label>
                                        <input
                                            type="file"
                                            wire:model="quizImportFiles.{{ $mIdx }}.{{ $iIdx }}"
                                            accept=".csv,.xlsx,.json"
                                            class="block w-full text-xs text-slate-600 file:mr-2.5 file:rounded-lg file:border-0 file:bg-slate-200 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-slate-800 hover:file:bg-slate-300 dark:text-slate-300"
                                        />
                                    </div>
                                    <div class="flex items-center gap-3 shrink-0">
                                        <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300 cursor-pointer">
                                            <input type="checkbox" wire:model="quizImportAppend.{{ $mIdx }}.{{ $iIdx }}" class="rounded accent-teal-600" />
                                            <span>Append to existing</span>
                                        </label>
                                        <button
                                            type="button"
                                            wire:click="importQuizQuestions({{ $mIdx }}, {{ $iIdx }})"
                                            wire:loading.attr="disabled"
                                            wire:target="quizImportFiles.{{ $mIdx }}.{{ $iIdx }},importQuizQuestions({{ $mIdx }}, {{ $iIdx }})"
                                            class="rounded-lg bg-[#0A2D27] hover:bg-teal-800 disabled:opacity-60 px-4 py-2 text-xs font-bold text-white transition"
                                        >
                                            <span wire:loading.remove wire:target="quizImportFiles.{{ $mIdx }}.{{ $iIdx }},importQuizQuestions({{ $mIdx }}, {{ $iIdx }})">Import Questions</span>
                                            <span wire:loading wire:target="quizImportFiles.{{ $mIdx }}.{{ $iIdx }}">Uploading...</span>
                                            <span wire:loading wire:target="importQuizQuestions({{ $mIdx }}, {{ $iIdx }})">Importing...</span>
                                        </button>
                                    </div>
                                </div>

                                <div class="space-y-4">
                                    @foreach(($item['questions'] ?? []) as $qIdx => $q)
                                        <div wire:key="q-{{ $mIdx }}-{{ $iIdx }}-{{ $qIdx }}" class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/50 space-y-3">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="flex-1">
                                                    <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Question {{ $qIdx + 1 }} ({{ strtoupper($q['type'] ?? 'mcq') }})</label>
                                                    <input
                                                        type="text"
                                                        wire:model="modules.{{ $mIdx }}.items.{{ $iIdx }}.questions.{{ $qIdx }}.question"
                                                        placeholder="Enter question prompt..."
                                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                                    />
                                                </div>
                                                <button type="button" wire:click="removeQuestion({{ $mIdx }}, {{ $iIdx }}, {{ $qIdx }})" class="text-xs font-semibold text-rose-600 hover:underline mt-5">Delete</button>
                                            </div>

                                            @if(($q['type'] ?? 'mcq') === 'short')
                                                <div>
                                                    <label class="mb-1 block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Expected Keyword / Answer Phrase</label>
                                                    <input type="text" wire:model="modules.{{ $mIdx }}.items.{{ $iIdx }}.questions.{{ $qIdx }}.sample_answer" placeholder="Keyword checked automatically..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900 dark:text-white" />
                                                </div>
                                            @else
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                    @foreach(($q['options'] ?? []) as $oIdx => $opt)
                                                        <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900">
                                                            <input
                                                                type="radio"
                                                                name="correct_{{ $mIdx }}_{{ $iIdx }}_{{ $qIdx }}"
                                                                value="{{ $oIdx }}"
                                                                wire:model="modules.{{ $mIdx }}.items.{{ $iIdx }}.questions.{{ $qIdx }}.correct_index"
                                                                class="accent-teal-600"
                                                                title="Mark as correct option"
                                                            />
                                                            <input
                                                                type="text"
                                                                wire:model="modules.{{ $mIdx }}.items.{{ $iIdx }}.questions.{{ $qIdx }}.options.{{ $oIdx }}"
                                                                class="w-full border-0 bg-transparent p-0 text-xs focus:ring-0 dark:text-white"
                                                            />
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif

                                            <div>
                                                <input
                                                    type="text"
                                                    wire:model="modules.{{ $mIdx }}.items.{{ $iIdx }}.questions.{{ $qIdx }}.explanation"
                                                    placeholder="Explanation shown after submission (optional)..."
                                                    class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300"
                                                />
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                @endforeach

                @if(!$foundQuiz)
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center dark:border-slate-700 dark:bg-slate-900 space-y-3">
                        <p class="text-sm font-bold text-slate-800 dark:text-white">No Quiz SCOs added yet</p>
                        <p class="text-xs text-slate-500">Choose a CSV, Excel (.xlsx), or JSON file above and click Import Quiz, or start a blank quiz manually below.</p>
                        <button
                            type="button"
                            wire:click="addItem({{ max(0, count($modules) - 1) }}, 'quiz')"
                            class="rounded-xl bg-amber-500 hover:bg-amber-400 px-4 py-2 text-xs font-bold text-slate-950 transition"
                        >
                            + Add Blank Interactive Quiz to Module {{ count($modules) }}
                        </button>
                    </div>
                @endif

                <div class="flex justify-end">
                    <button type="button" wire:click="$set('activeStep', 4)" class="rounded-xl bg-[#0A2D27] hover:bg-teal-800 px-5 py-2.5 text-xs font-bold text-white transition">
                        Next: Configure Classroom Tabs &amp; Publish &rarr;
                    </button>
                </div>
            </div>
        @endif

        {{-- ================================================================ --}}
        {{-- STEP 4: CLASSROOM TABS (OVERVIEW, Q&A, NOTES, ANNOUNCEMENTS...)  --}}
        {{-- ================================================================ --}}
        @if($activeStep === 4)
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 sm:p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900 space-y-6">
                <div class="flex items-center gap-5 border-b border-slate-200 dark:border-slate-800 overflow-x-auto text-xs font-bold">
                    @foreach([
                        'overview' => 'Overview',
                        'qa' => 'Q&A (Starter FAQs)',
                        'notes' => 'Notes Prompts',
                        'announcements' => 'Announcements',
                        'reviews' => 'Reviews',
                        'learning_tools' => 'Learning tools',
                    ] as $tabKey => $tabLabel)
                        <button
                            type="button"
                            @click="classroomSubTab = '{{ $tabKey }}'"
                            class="pb-3 whitespace-nowrap border-b-2 transition"
                            :class="classroomSubTab === '{{ $tabKey }}' ? 'border-teal-600 text-teal-700 dark:text-teal-300' : 'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'"
                        >
                            {{ $tabLabel }}
                        </button>
                    @endforeach
                </div>

                {{-- Sub-tab: Overview --}}
                <div x-show="classroomSubTab === 'overview'" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Instructor / Course By</label>
                            <input type="text" wire:model="tabs.overview.course_by" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Estimated Pacing / Timeline</label>
                            <input type="text" wire:model="tabs.overview.timeline" placeholder="e.g. 4 Weeks · Self-paced" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">About This Course (Overview Tab)</label>
                        <textarea wire:model="tabs.overview.about" rows="3" placeholder="Clear description shown in the Classroom Overview tab..." class="w-full rounded-xl border border-slate-300 bg-white p-3 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white"></textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Key Learning Outcome</label>
                            <textarea wire:model="tabs.overview.key_outcome" rows="2" placeholder="What will learners be able to build or achieve?" class="w-full rounded-xl border border-slate-300 bg-white p-3 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Prerequisites / Requirements</label>
                            <textarea wire:model="tabs.overview.requirements" rows="2" placeholder="Any required software or prior skills..." class="w-full rounded-xl border border-slate-300 bg-white p-3 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white"></textarea>
                        </div>
                    </div>
                </div>

                {{-- Sub-tab: Q&A --}}
                <div x-show="classroomSubTab === 'qa'" style="display: none;" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <p class="text-xs text-slate-600 dark:text-slate-400">Pre-populate helpful FAQ threads in the Classroom Q&amp;A tab so learners get instant answers.</p>
                        <button type="button" wire:click="addQaPair" class="rounded-lg bg-teal-600 px-3 py-1.5 text-xs font-bold text-white">+ Add Q&amp;A Thread</button>
                    </div>
                    @forelse($tabs['qa'] as $idx => $qa)
                        <div class="rounded-xl border border-slate-200 p-3.5 space-y-2 dark:border-slate-800">
                            <div class="flex items-center justify-between gap-2">
                                <input type="text" wire:model="tabs.qa.{{ $idx }}.question" placeholder="Common learner question..." class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                <button type="button" wire:click="removeQaPair({{ $idx }})" class="text-xs text-rose-600">Remove</button>
                            </div>
                            <textarea wire:model="tabs.qa.{{ $idx }}.answer" rows="2" placeholder="Clear instructor answer..." class="w-full rounded-lg border border-slate-300 bg-white p-2.5 text-xs dark:border-slate-700 dark:bg-slate-950 dark:text-white"></textarea>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 italic">No starter Q&amp;A items added yet.</p>
                    @endforelse
                </div>

                {{-- Sub-tab: Notes --}}
                <div x-show="classroomSubTab === 'notes'" style="display: none;" class="space-y-3">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Guided Study Note Prompt (embedded inside lessons to encourage active note-taking)</label>
                    <textarea wire:model="tabs.notes.prompts" rows="3" placeholder="e.g. Jot down 3 shortcuts or key takeaways from each lesson in your Notes tab..." class="w-full rounded-xl border border-slate-300 bg-white p-3 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white"></textarea>
                </div>

                {{-- Sub-tab: Announcements --}}
                <div x-show="classroomSubTab === 'announcements'" style="display: none;" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <p class="text-xs text-slate-600 dark:text-slate-400">Publish welcome messages or milestone notices directly into the Classroom Announcements tab.</p>
                        <button type="button" wire:click="addAnnouncement" class="rounded-lg bg-teal-600 px-3 py-1.5 text-xs font-bold text-white">+ Add Announcement</button>
                    </div>
                    @forelse($tabs['announcements'] as $idx => $ann)
                        <div class="rounded-xl border border-slate-200 p-3.5 space-y-2 dark:border-slate-800">
                            <div class="flex items-center justify-between gap-2">
                                <input type="text" wire:model="tabs.announcements.{{ $idx }}.subject" placeholder="Announcement headline..." class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                <button type="button" wire:click="removeAnnouncement({{ $idx }})" class="text-xs text-rose-600">Remove</button>
                            </div>
                            <textarea wire:model="tabs.announcements.{{ $idx }}.body" rows="3" placeholder="Write your announcement body..." class="w-full rounded-lg border border-slate-300 bg-white p-2.5 text-xs dark:border-slate-700 dark:bg-slate-950 dark:text-white"></textarea>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 italic">No starter announcements added yet.</p>
                    @endforelse
                </div>

                {{-- Sub-tab: Reviews --}}
                <div x-show="classroomSubTab === 'reviews'" style="display: none;" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Custom Review Prompt</label>
                        <input type="text" wire:model="tabs.reviews.prompt" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Optional Featured Rating</label>
                            <select wire:model="tabs.reviews.seed_rating" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                <option value="0">None</option>
                                <option value="5">5 Stars</option>
                                <option value="4">4 Stars</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Optional Featured Testimonial</label>
                            <input type="text" wire:model="tabs.reviews.seed_review" placeholder="Optional starter review..." class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                        </div>
                    </div>
                </div>

                {{-- Sub-tab: Learning tools --}}
                <div x-show="classroomSubTab === 'learning_tools'" style="display: none;" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Default Study Reminder Label</label>
                            <input type="text" wire:model="tabs.learning_tools.reminder_title" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Recommended Study Time</label>
                            <input type="time" wire:model="tabs.learning_tools.reminder_time" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Frequency</label>
                            <select wire:model="tabs.learning_tools.reminder_frequency" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                <option value="Daily">Daily</option>
                                <option value="Weekdays">Weekdays</option>
                                <option value="Weekly">Weekly</option>
                            </select>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" wire:model="tabs.learning_tools.offline_enabled" class="rounded accent-teal-600" />
                        <span>Enable 1-click Offline Course Download in Learning tools</span>
                    </label>
                </div>

                {{-- Final Publish Bar --}}
                <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <button
                        type="button"
                        wire:click="downloadPackageZip"
                        class="rounded-xl border border-teal-600 px-5 py-2.5 text-xs font-bold text-teal-700 hover:bg-teal-50 dark:text-teal-300 dark:hover:bg-slate-800 transition"
                    >
                        Export SCORM / xAPI (.zip)
                    </button>
                    <button
                        type="button"
                        wire:click="publishCourse"
                        wire:loading.attr="disabled"
                        class="rounded-xl bg-[#0A2D27] hover:bg-teal-800 px-6 py-3 text-xs font-extrabold uppercase tracking-wider text-white shadow-md transition"
                    >
                        <span wire:loading.remove wire:target="publishCourse">Publish Course to Classroom &rarr;</span>
                        <span wire:loading wire:target="publishCourse">Building &amp; Publishing...</span>
                    </button>
                </div>
            </div>
        @endif

    </div>
</x-filament-panels::page>
