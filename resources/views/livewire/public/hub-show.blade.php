<div class="public-layout hub-public bg-[#f8fcf9] text-slate-900 font-sans antialiased min-h-screen">
    @include('partials.public-header')

    {{-- Top Fixed Reading Progress Line --}}
    <div class="fixed top-0 left-0 right-0 z-50 h-1 bg-transparent pointer-events-none" aria-hidden="true">
        <div
            data-hub-top-progress="1"
            class="h-full w-0 bg-gradient-to-r from-[#6d28d9] via-teal-500 to-amber-400 transition-[width] duration-150 ease-out"
        ></div>
    </div>

    <main>
        {{-- Post Header Hero --}}
        <section class="hub-dark-hero relative overflow-hidden py-12 lg:py-16 text-white">
            <div class="mx-auto max-w-4xl px-6 lg:px-8 relative z-10">
                <a
                    href="{{ route('hub.index') }}"
                    class="inline-flex items-center gap-2 text-xs font-bold text-teal-300 hover:text-yellow-400 transition-colors mb-6 uppercase tracking-wider"
                >
                    <i class="fa-solid fa-arrow-left"></i> Back to Knowledge &amp; Opportunities Hub
                </a>

                <div class="flex flex-wrap items-center gap-3 mb-4">
                    @if ($post->type === 'video')
                        <span class="bg-rose-600 text-white text-[11px] font-bold uppercase tracking-wider px-3.5 py-1 rounded-full">
                            <i class="fa-solid fa-video mr-1"></i> Video Tutorial
                        </span>
                    @elseif ($post->type === 'opportunity')
                        <span class="bg-emerald-600 text-white text-[11px] font-bold uppercase tracking-wider px-3.5 py-1 rounded-full">
                            <i class="fa-solid fa-briefcase mr-1"></i> {{ $post->extra['opportunity_type'] ?? 'Opportunity' }}
                        </span>
                    @elseif ($post->type === 'tip_trick')
                        <span class="bg-teal-600 text-white text-[11px] font-bold uppercase tracking-wider px-3.5 py-1 rounded-full">
                            <i class="fa-solid fa-wand-magic-sparkles mr-1"></i> Tip &amp; Trick
                        </span>
                    @else
                        <span class="bg-indigo-600 text-white text-[11px] font-bold uppercase tracking-wider px-3.5 py-1 rounded-full">
                            <i class="fa-solid fa-newspaper mr-1"></i> Short Blog
                        </span>
                    @endif

                    <span class="text-xs font-semibold text-slate-300 bg-white/10 px-3.5 py-1 rounded-full border border-white/10">
                        {{ $post->category }}
                    </span>

                    @if ($post->type === 'opportunity' && $post->opportunity_deadline)
                        @php
                            $isPast = $post->opportunity_deadline->isPast() && ! $post->opportunity_deadline->isToday();
                        @endphp
                        @if ($isPast)
                            <span class="bg-slate-700 text-slate-300 text-xs font-bold px-3 py-1 rounded-full">
                                Closed
                            </span>
                        @else
                            <span class="bg-amber-400 text-[#6d28d9] text-xs font-bold px-3 py-1 rounded-full flex items-center gap-1">
                                <i class="fa-regular fa-clock"></i> Deadline: {{ $post->opportunity_deadline->format('M j, Y') }}
                            </span>
                        @endif
                    @elseif ($post->type !== 'opportunity')
                        <span class="text-xs font-medium text-slate-300 flex items-center gap-1">
                            <i class="fa-regular fa-clock"></i> {{ $post->reading_time }} min read
                        </span>
                    @endif
                </div>

                <h1 class="text-[1.65rem] sm:text-4xl lg:text-5xl font-black text-white leading-snug sm:leading-tight tracking-tight">
                    {{ $post->title }}
                </h1>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-4 text-xs text-slate-300 border-t border-white/10 pt-6">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-full bg-teal-100 text-teal-800 font-bold text-sm flex items-center justify-center border border-white/20">
                            {{ strtoupper(substr($post->author->name ?? 'T', 0, 1)) }}
                        </div>
                        <div>
                            <p class="font-bold text-white text-sm">{{ $post->author->name ?? 'Thinker HUB Team' }}</p>
                            <p class="text-[11px] text-slate-400">Published {{ $post->created_at->format('F j, Y') }} ({{ $post->created_at->diffForHumans() }})</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            href="#sec-engage"
                            data-hub-jump="sec-engage"
                            class="inline-flex items-center gap-1.5 rounded-full bg-white/10 hover:bg-white/20 border border-white/15 px-3 py-1.5 text-[11px] font-bold text-white transition"
                        >
                            <i class="fa-solid fa-star text-amber-300"></i>
                            <span>{{ $ratingsCount > 0 ? number_format($averageRating, 1) : 'Rate' }}</span>
                            @if ($ratingsCount > 0)
                                <span class="text-white/70">({{ $ratingsCount }})</span>
                            @endif
                        </a>
                        <a
                            href="#sec-engage"
                            data-hub-jump="sec-engage"
                            class="inline-flex items-center gap-1.5 rounded-full bg-white/10 hover:bg-white/20 border border-white/15 px-3 py-1.5 text-[11px] font-bold text-white transition"
                        >
                            <span>👍</span>
                            <span>{{ $totalReactions }}</span>
                        </a>
                        <a
                            href="#sec-engage"
                            data-hub-jump="sec-engage"
                            class="inline-flex items-center gap-1.5 rounded-full bg-white/10 hover:bg-white/20 border border-white/15 px-3 py-1.5 text-[11px] font-bold text-white transition"
                        >
                            <i class="fa-solid fa-share-nodes text-teal-300"></i>
                            <span data-share-count="hero">{{ $sharesCount > 0 ? $sharesCount : 'Share' }}</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="absolute top-0 right-0 w-96 h-96 bg-teal-500/10 rounded-full blur-3xl -mr-32 -mt-32 pointer-events-none"></div>
        </section>

        {{-- Main Article Content + Section Tracker Layout --}}
        <section class="py-10 lg:py-14">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

                {{-- Mobile / Tablet Sticky Section Tracker (Unboxed with Subtle Separators) --}}
                @if (! empty($sections))
                    <div
                        class="lg:hidden sticky top-16 z-30 mb-6 bg-[#f8fcf9]/95 backdrop-blur-md border-t border-b border-slate-200/80"
                        data-hub-mobile-tracker="1"
                        x-data="{ openSections: false }"
                    >
                        <button
                            type="button"
                            @click="openSections = !openSections"
                            class="w-full py-3 px-1 flex items-center justify-between gap-3 text-left"
                        >
                            <div class="min-w-0 flex items-center gap-2.5">
                                <span class="text-[#6d28d9] text-sm">
                                    <i class="fa-solid fa-bars-staggered"></i>
                                </span>
                                <p class="text-sm font-bold text-slate-800 truncate" data-hub-current-section="1">
                                    {{ $sections[0]['label'] ?? 'Overview' }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2.5 shrink-0">
                                <span class="text-xs font-extrabold text-[#6d28d9] tabular-nums" data-hub-progress-text="1">
                                    0%
                                </span>
                                <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform duration-200" :class="openSections ? 'rotate-180' : ''"></i>
                            </div>
                        </button>
                        <div class="h-0.5 bg-slate-200/60 w-full">
                            <div class="h-full w-0 bg-gradient-to-r from-[#6d28d9] to-teal-500 transition-[width] duration-150" data-hub-progress-bar="1"></div>
                        </div>
                        <div
                            x-show="openSections"
                            x-cloak
                            class="max-h-72 overflow-y-auto border-t border-slate-200/70 py-2 space-y-1"
                        >
                            @foreach ($sections as $sec)
                                <a
                                    href="#{{ $sec['id'] }}"
                                    data-hub-tracker-link="{{ $sec['id'] }}"
                                    @click="openSections = false"
                                    class="hub-tracker-link block border-l-2 border-slate-200 py-1.5 text-sm font-medium text-slate-600 hover:text-[#6d28d9] transition {{ $sec['level'] >= 3 ? 'pl-6 text-[13px]' : 'pl-3.5' }}"
                                >
                                    {{ $sec['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="flex flex-col lg:flex-row items-start justify-center gap-8 xl:gap-12">
                    {{-- Primary Reading Column --}}
                    <div class="w-full min-w-0 flex-1 max-w-4xl" data-hub-reading-root="1">

                {{-- Video Player Container (For Video Posts with a Top Video URL) --}}
                @if ($post->type === 'video' && ($post->video_id || filled($post->video_url)))
                    <div class="mb-10 rounded-[2.5rem] overflow-hidden bg-black border border-slate-800 relative aspect-video">
                        @if ($post->video_id)
                            <iframe
                                src="https://www.youtube-nocookie.com/embed/{{ $post->video_id }}?autoplay=1&enablejsapi=1&rel=0&playsinline=1"
                                title="{{ $post->title }}"
                                class="w-full h-full"
                                frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
                                allowfullscreen
                            ></iframe>
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 p-8 text-center">
                                <i class="fa-solid fa-triangle-exclamation text-4xl text-amber-400 mb-3"></i>
                                <p class="font-semibold text-white">Video preview unavailable</p>
                                <p class="text-xs mt-1">Watch directly on YouTube: <a href="{{ $post->youtube_url }}" target="_blank" class="text-teal-400 underline">{{ $post->youtube_url }}</a></p>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Opportunity Structured Summary Strip --}}
                @if ($post->type === 'opportunity')
                    @php
                        $oppProvider = $opportunityExtra['provider'] ?? ($post->author?->company ?: ($post->author->name ?? 'Thinker HUB'));
                        $oppWorkMode = $opportunityExtra['work_mode'] ?? null;
                        $oppLocation = $opportunityExtra['location'] ?? 'Remote';
                        $oppLocationDisplay = $oppWorkMode ? ($oppWorkMode . ' · ' . $oppLocation) : $oppLocation;
                    @endphp
                    <div class="mb-8 rounded-2xl bg-white border border-slate-200/90 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 flex-1">
                            <div>
                                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Organization</p>
                                <p class="text-sm font-bold text-slate-900 mt-0.5">{{ $oppProvider }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Mode &amp; Location</p>
                                <p class="text-sm font-bold text-slate-800 mt-0.5">
                                    <i class="fa-solid fa-location-dot text-emerald-600 mr-1"></i>
                                    {{ $oppLocationDisplay }}
                                </p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Compensation / Award</p>
                                <p class="text-sm font-bold text-slate-800 mt-0.5">
                                    <i class="fa-solid fa-coins text-amber-500 mr-1"></i>
                                    {{ $opportunityExtra['compensation'] ?? 'Competitive' }}
                                </p>
                            </div>
                        </div>

                        <a
                            href="#sec-apply"
                            data-hub-jump="sec-apply"
                            class="inline-flex items-center justify-center gap-2 rounded-full px-5 py-2.5 text-xs font-bold text-white transition shrink-0"
                            style="background-color: {{ $isOpportunityExpired ? '#64748b' : '#059669' }};"
                        >
                            <span>{{ $isOpportunityExpired ? 'Applications Closed' : 'Apply Now' }}</span>
                            <i class="fa-solid fa-arrow-down text-[10px]"></i>
                        </a>
                    </div>
                @endif

                {{-- Excerpt / Core Summary Box --}}
                @if ($post->excerpt)
                    <div id="sec-overview" data-hub-section="1" class="mb-8 p-4 sm:p-6 bg-teal-50/80 border-l-4 border-teal-600 rounded-r-2xl sm:rounded-r-3xl text-slate-800 text-[0.95rem] sm:text-lg font-medium leading-relaxed">
                        {{ $post->excerpt }}
                    </div>
                @endif

                {{-- Code Snippet Box (Dark Syntax-Highlighted Code Editor Card) --}}
                @if ($post->code_snippet)
                    @php
                        $langKey = strtolower((string) ($codeLanguage ?? 'auto'));
                        $langLabel = \App\Filament\Resources\HubPosts\Schemas\HubPostForm::CODE_LANGUAGES[$langKey] ?? ($langKey !== 'auto' ? ucfirst($langKey) : 'Code');
                        $hljsClass = $langKey !== 'auto' ? ('language-' . $langKey) : '';
                    @endphp
                    <div
                        id="sec-code"
                        data-hub-section="1"
                        wire:ignore
                        class="hub-code-editor mb-8 rounded-2xl overflow-hidden bg-[#18181b] border border-[#2b2b30] shadow-lg"
                        data-hub-code-card="1"
                        data-code-lang="{{ $langKey }}"
                        data-code-slug="{{ $post->slug }}"
                    >
                        <div class="flex items-center justify-between px-5 py-3.5 bg-[#18181b] border-b border-[#27272a]">
                            <span class="hub-code-lang-label text-xs sm:text-sm font-semibold tracking-wide text-slate-200">
                                {{ $langLabel }}
                            </span>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    data-code-download="1"
                                    title="Download code snippet"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-full text-slate-300 hover:bg-white/10 hover:text-white transition cursor-pointer"
                                >
                                    <i class="fa-solid fa-circle-arrow-down text-base"></i>
                                </button>
                                <button
                                    type="button"
                                    data-code-copy="1"
                                    title="Copy code"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-full text-slate-300 hover:bg-white/10 hover:text-white transition cursor-pointer"
                                >
                                    <i class="fa-regular fa-copy text-sm"></i>
                                </button>
                            </div>
                        </div>
                        <pre class="m-0 p-5 overflow-x-auto text-[13.5px] leading-[1.68] font-mono bg-[#18181b]"><code class="{{ $hljsClass }}">{{ $post->code_snippet }}</code></pre>
                    </div>
                @endif

                {{-- Pro Tip Callout Box (For Tips & Tricks) --}}
                @if ($post->pro_tip)
                    <div class="mb-8 rounded-2xl bg-amber-50 p-5 border border-amber-200 text-amber-900 text-sm flex items-start gap-3">
                        <i class="fa-solid fa-lightbulb text-amber-500 text-xl mt-0.5 shrink-0"></i>
                        <div>
                            <h4 class="font-bold text-amber-950 uppercase tracking-wider text-xs mb-1">Pro Tip &amp; Best Practice</h4>
                            <p class="leading-relaxed font-medium">{{ $post->pro_tip }}</p>
                        </div>
                    </div>
                @endif

                {{-- Formatted Body Content --}}
                @if (! empty($renderedContent))
                    <div wire:ignore class="hub-article-prose prose prose-base sm:prose-lg max-w-none text-slate-800 leading-relaxed" data-hub-article-body="1" data-post-slug="{{ $post->slug }}">
                        {!! $renderedContent !!}
                    </div>
                @endif

                {{-- Featured Quote Section (Unboxed with Subtle Hairline Separators) --}}
                @if (! empty($quoteText))
                    <aside id="sec-quote" data-hub-section="1" class="hub-featured-quote my-8 sm:my-10">
                        <figure class="relative pl-4 sm:pl-5 border-l-2 border-[#6d28d9]/70">
                            <blockquote class="text-base sm:text-lg italic text-slate-700 leading-relaxed">
                                {{ $quoteText }}
                            </blockquote>
                            @if (! empty($quoteAuthor))
                                <figcaption class="mt-2 text-xs sm:text-sm font-semibold text-slate-500">
                                    &mdash; {{ $quoteAuthor }}
                                </figcaption>
                            @endif
                        </figure>
                    </aside>
                @endif

                {{-- Publisher (minimal byline) --}}
                <div class="mt-6 mb-2 flex items-center gap-2.5 text-[13px] text-slate-500">
                    <span class="h-7 w-7 shrink-0 rounded-full bg-[#6d28d9] text-white text-xs font-bold flex items-center justify-center" aria-hidden="true">
                        {{ strtoupper(mb_substr($post->author->name ?? 'T', 0, 1)) }}
                    </span>
                    <span>Written by <span class="font-semibold text-slate-800">{{ $post->author->name ?? 'Thinker HUB Mentor' }}</span></span>
                </div>

                {{-- Media Attachments Section --}}
                @if ($post->media && $post->media->isNotEmpty())
                    <div id="sec-resources" data-hub-section="1" class="mt-12 p-6 sm:p-8 rounded-[2rem] bg-white border border-slate-200">
                        <div class="flex items-center gap-2 mb-4 border-b border-slate-100 pb-4">
                            <i class="fa-solid fa-folder-closed text-teal-700 text-xl"></i>
                            <div>
                                <h3 class="text-lg font-bold text-slate-900">Downloadable Media &amp; Resources</h3>
                                <p class="text-xs text-slate-500">Attached files, slide decks, rulebooks, or cheat sheets</p>
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ($post->media as $item)
                                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100/80 transition-colors flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 truncate">
                                        <i class="{{ $item->file_icon }} text-2xl shrink-0"></i>
                                        <div class="truncate">
                                            <p class="text-xs font-bold text-slate-900 truncate" title="{{ $item->original_name }}">
                                                {{ $item->original_name }}
                                            </p>
                                            <p class="text-[11px] text-slate-500 mt-0.5">
                                                {{ $item->formatted_size }}
                                            </p>
                                        </div>
                                    </div>

                                    <a
                                        href="{{ route('media.download', $item->id) }}"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-[#6d28d9] px-4 py-1.5 text-xs font-bold text-white hover:bg-[#11443c] shrink-0 transition"
                                    >
                                        <i class="fa-solid fa-download text-[10px]"></i> Download
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Opportunity Application Section (Email, External Link, or Custom In-System Form) --}}
                @if ($post->type === 'opportunity')
                    <section id="sec-apply" data-hub-section="1" class="mt-12 rounded-3xl bg-white border border-slate-200/90 p-6 sm:p-8 shadow-xs">
                        <div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-slate-100">
                            <div>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-3 py-1 text-[11px] font-bold uppercase tracking-wider">
                                    <i class="fa-solid fa-briefcase text-[10px]"></i>
                                    {{ $opportunityExtra['opportunity_type'] ?? 'Opportunity' }} Application
                                </span>
                                <h3 class="mt-2.5 text-xl sm:text-2xl font-extrabold text-slate-900">
                                    How to Apply
                                </h3>
                                @if ($post->opportunity_deadline)
                                    <p class="mt-1 text-xs text-slate-500">
                                        <i class="fa-regular fa-calendar text-amber-500 mr-1"></i>
                                        Deadline: <strong class="text-slate-800">{{ $post->opportunity_deadline->format('F j, Y') }}</strong>
                                    </p>
                                @endif
                            </div>

                            @if (! $isOpportunityExpired && $applicationMode === 'platform_form')
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-purple-50 text-[#6d28d9] border border-purple-200/80 px-3 py-1 text-[11px] font-bold">
                                    <i class="fa-solid fa-user-check text-[10px]"></i> No account required
                                </span>
                            @endif
                        </div>

                        @if ($isOpportunityExpired)
                            <div class="mt-6 rounded-2xl bg-slate-50 border border-slate-200 p-6 text-center">
                                <p class="text-sm font-bold text-slate-800">Applications for this opportunity have closed.</p>
                                <p class="text-xs text-slate-500 mt-1">
                                    Closing date was {{ $post->opportunity_deadline?->format('F j, Y') }}.
                                    Explore open roles in the <a href="{{ route('hub.index', ['type' => 'opportunity']) }}" class="text-[#6d28d9] font-semibold underline">Knowledge Hub</a>.
                                </p>
                            </div>
                        @elseif ($applicationMode === 'email')
                            @php
                                $appEmail = trim((string) ($opportunityExtra['application_email'] ?? ($post->author?->email ?? '')));
                                $emailSubject = trim((string) ($opportunityExtra['application_email_subject'] ?? ('Application: ' . $post->title)));
                                $appInstructions = trim((string) ($opportunityExtra['application_instructions'] ?? ''));
                                $docChecklist = is_array($opportunityExtra['required_documents_checklist'] ?? null)
                                    ? array_values(array_filter(array_map('trim', $opportunityExtra['required_documents_checklist'])))
                                    : [];
                                $mailtoHref = $appEmail !== ''
                                    ? ('mailto:' . $appEmail . '?subject=' . rawurlencode($emailSubject))
                                    : null;
                            @endphp
                            <div class="mt-6 space-y-5">
                                @if ($appInstructions !== '')
                                    <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-4 text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                                        {{ $appInstructions }}
                                    </div>
                                @endif

                                @if (! empty($docChecklist))
                                    <div>
                                        <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-2.5">
                                            Required Documents to Attach
                                        </p>
                                        <ul class="grid gap-2 sm:grid-cols-2">
                                            @foreach ($docChecklist as $docName)
                                                <li class="flex items-center gap-2 rounded-xl bg-emerald-50/70 border border-emerald-200/70 px-3.5 py-2.5 text-xs font-semibold text-emerald-900">
                                                    <i class="fa-solid fa-circle-check text-emerald-600 shrink-0"></i>
                                                    <span>{{ $docName }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                @if ($appEmail !== '')
                                    <div
                                        x-data="{ copiedEmail: false }"
                                        class="rounded-2xl bg-slate-900 text-white p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                                    >
                                        <div class="min-w-0">
                                            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-300">Send Application Documents To</p>
                                            <p class="text-sm sm:text-base font-bold text-white truncate mt-0.5">{{ $appEmail }}</p>
                                            <p class="text-xs text-slate-400 truncate mt-0.5">Subject: {{ $emailSubject }}</p>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                                            <button
                                                type="button"
                                                @click="navigator.clipboard?.writeText(@js($appEmail)); copiedEmail = true; setTimeout(() => copiedEmail = false, 2000)"
                                                class="inline-flex items-center gap-1.5 rounded-full bg-white/10 hover:bg-white/20 px-4 py-2 text-xs font-bold text-white transition cursor-pointer"
                                            >
                                                <i class="fa-regular fa-copy"></i>
                                                <span x-text="copiedEmail ? 'Copied!' : 'Copy Email'">Copy Email</span>
                                            </button>

                                            <a
                                                href="{{ $mailtoHref }}"
                                                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500 hover:bg-emerald-400 px-5 py-2 text-xs font-bold text-slate-950 transition"
                                            >
                                                <i class="fa-solid fa-envelope"></i>
                                                <span>Apply via Email</span>
                                            </a>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @elseif ($applicationMode === 'external_link')
                            @php
                                $extInstructions = trim((string) ($opportunityExtra['application_instructions'] ?? ''));
                            @endphp
                            <div class="mt-6 space-y-5">
                                @if ($extInstructions !== '')
                                    <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-4 text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                                        {{ $extInstructions }}
                                    </div>
                                @endif

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-2xl bg-gradient-to-r from-emerald-900 to-[#6d28d9] p-6 text-white">
                                    <div>
                                        <p class="text-sm font-bold">Submit directly on the employer's application portal</p>
                                        <p class="text-xs text-white/75 mt-0.5">Opens securely in a new browser tab.</p>
                                    </div>
                                    @if ($post->opportunity_link)
                                        <a
                                            href="{{ $post->opportunity_link }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center justify-center gap-2 rounded-full bg-yellow-400 px-7 py-3 text-xs sm:text-sm font-bold text-[#6d28d9] hover:bg-white transition shrink-0"
                                        >
                                            <span>Apply / Access Opportunity</span>
                                            <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @else
                            {{-- Mode C: Customizable In-Platform Form (Guest or Authenticated) --}}
                            @if ($submittedReferenceCode)
                                <div class="mt-6 rounded-2xl bg-emerald-50 border border-emerald-200 p-6 sm:p-7">
                                    <div class="flex items-start gap-4">
                                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-white">
                                            <i class="fa-solid fa-check text-lg"></i>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <h4 class="text-base sm:text-lg font-extrabold text-emerald-950">Application Submitted Successfully</h4>
                                            <p class="text-xs sm:text-sm text-emerald-900 mt-1">
                                                Reference Code: <strong class="font-mono bg-white px-2 py-0.5 rounded border border-emerald-200">{{ $submittedReferenceCode }}</strong>
                                            </p>
                                            <p class="text-xs text-emerald-800 mt-2">
                                                @if ($applicantEmailSent)
                                                    We sent a confirmation email to <strong>{{ $applicantEmail }}</strong> and notified the employer directly.
                                                @else
                                                    Your submission has been recorded for the employer under <strong>{{ $applicantEmail }}</strong>. Keep your reference code above for follow-ups.
                                                @endif
                                            </p>
                                            <button
                                                type="button"
                                                wire:click="$set('submittedReferenceCode', null)"
                                                class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-white border border-emerald-300 px-4 py-1.5 text-xs font-bold text-emerald-800 hover:bg-emerald-100 transition cursor-pointer"
                                            >
                                                Submit another application
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <form wire:submit="submitApplication" class="mt-6 space-y-5">
                                    @if ($applicationError)
                                        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-700">
                                            {{ $applicationError }}
                                        </div>
                                    @endif

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                                Full Name <span class="text-rose-500">*</span>
                                            </label>
                                            <input
                                                type="text"
                                                wire:model="applicantName"
                                                required
                                                placeholder="Enter your full name"
                                                class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#6d28d9] focus:bg-white focus:outline-none"
                                            >
                                            @error('applicantName') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                        </div>

                                        <div>
                                            <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                                Email Address <span class="text-rose-500">*</span>
                                            </label>
                                            <input
                                                type="email"
                                                wire:model="applicantEmail"
                                                required
                                                placeholder="you@example.com"
                                                class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#6d28d9] focus:bg-white focus:outline-none"
                                            >
                                            @error('applicantEmail') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                        </div>

                                        <div class="sm:col-span-2">
                                            <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                                Phone / WhatsApp Number (Optional)
                                            </label>
                                            <input
                                                type="text"
                                                wire:model="applicantPhone"
                                                placeholder="+260 ..."
                                                class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#6d28d9] focus:bg-white focus:outline-none"
                                            >
                                            @error('applicantPhone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                        </div>
                                    </div>

                                    {{-- Dynamic Employer Questions --}}
                                    @if (! empty($formFields))
                                        <div class="pt-4 border-t border-slate-100 space-y-4">
                                            <p class="text-xs font-extrabold uppercase tracking-wider text-slate-400">
                                                Application Questions
                                            </p>

                                            @foreach ($formFields as $field)
                                                @php
                                                    $fKey = $field['key'];
                                                    $modelPath = 'applicationAnswers.' . $fKey;
                                                @endphp
                                                <div>
                                                    @if ($field['type'] === 'checkbox')
                                                        <label class="inline-flex items-start gap-2.5 text-sm font-medium text-slate-700 cursor-pointer">
                                                            <input
                                                                type="checkbox"
                                                                wire:model="{{ $modelPath }}"
                                                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#6d28d9] focus:ring-[#6d28d9]"
                                                            >
                                                            <span>
                                                                {{ $field['label'] }}
                                                                @if ($field['required']) <span class="text-rose-500">*</span> @endif
                                                            </span>
                                                        </label>
                                                    @else
                                                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                                            {{ $field['label'] }}
                                                            @if ($field['required']) <span class="text-rose-500">*</span> @endif
                                                        </label>

                                                        @if ($field['type'] === 'textarea')
                                                            <textarea
                                                                rows="3"
                                                                wire:model="{{ $modelPath }}"
                                                                @if ($field['required']) required @endif
                                                                placeholder="{{ $field['placeholder'] }}"
                                                                class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#6d28d9] focus:bg-white focus:outline-none"
                                                            ></textarea>
                                                        @elseif ($field['type'] === 'select')
                                                            <select
                                                                wire:model="{{ $modelPath }}"
                                                                @if ($field['required']) required @endif
                                                                class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#6d28d9] focus:bg-white focus:outline-none"
                                                            >
                                                                <option value="">-- Select an option --</option>
                                                                @foreach ($field['options'] as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                            </select>
                                                        @else
                                                            @php
                                                                $htmlType = match ($field['type']) {
                                                                    'email' => 'email',
                                                                    'url' => 'url',
                                                                    'number' => 'number',
                                                                    'phone' => 'tel',
                                                                    default => 'text',
                                                                };
                                                            @endphp
                                                            <input
                                                                type="{{ $htmlType }}"
                                                                wire:model="{{ $modelPath }}"
                                                                @if ($field['required']) required @endif
                                                                placeholder="{{ $field['placeholder'] }}"
                                                                class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#6d28d9] focus:bg-white focus:outline-none"
                                                            >
                                                        @endif
                                                    @endif

                                                    @error($modelPath)
                                                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                                    @enderror
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    {{-- Dynamic Requested Document Uploads --}}
                                    @if (! empty($documentRequests))
                                        <div class="pt-4 border-t border-slate-100 space-y-3.5">
                                            <p class="text-xs font-extrabold uppercase tracking-wider text-slate-400">
                                                Required &amp; Supporting Documents
                                            </p>

                                            <div class="grid gap-3.5 sm:grid-cols-2">
                                                @foreach ($documentRequests as $doc)
                                                    @php
                                                        $dKey = $doc['key'];
                                                        $filePath = 'applicationFiles.' . $dKey;
                                                        $selectedFile = $applicationFiles[$dKey] ?? null;
                                                    @endphp
                                                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 p-4">
                                                        <div class="flex items-start justify-between gap-2 mb-2">
                                                            <label class="text-xs font-bold text-slate-800">
                                                                {{ $doc['label'] }}
                                                                @if ($doc['required']) <span class="text-rose-500">*</span> @endif
                                                            </label>
                                                            <span class="rounded-full bg-white border border-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-500 shrink-0">
                                                                Max {{ $doc['max_size_mb'] }} MB
                                                            </span>
                                                        </div>

                                                        <input
                                                            type="file"
                                                            wire:model="{{ $filePath }}"
                                                            accept="{{ $doc['accept'] }}"
                                                            class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-[#3b0764] file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-white hover:file:bg-[#2e1065] cursor-pointer"
                                                        >

                                                        <p class="mt-1.5 text-[11px] text-slate-400">
                                                            {{ $doc['types_label'] }}
                                                        </p>

                                                        <div wire:loading wire:target="{{ $filePath }}" class="mt-1.5 text-[11px] font-semibold text-[#6d28d9]">
                                                            Uploading file...
                                                        </div>

                                                        @if ($selectedFile)
                                                            <p class="mt-1.5 text-[11px] font-semibold text-emerald-700 truncate">
                                                                <i class="fa-solid fa-file-circle-check mr-1"></i>
                                                                {{ method_exists($selectedFile, 'getClientOriginalName') ? $selectedFile->getClientOriginalName() : 'File attached' }}
                                                            </p>
                                                        @endif

                                                        @error($filePath)
                                                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                                        @enderror
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <div class="pt-3 flex flex-wrap items-center justify-between gap-4">
                                        <p class="text-[11px] text-slate-400">
                                            Confirmation email &amp; reference code sent automatically upon submit.
                                        </p>

                                        <button
                                            type="submit"
                                            wire:loading.attr="disabled"
                                            class="inline-flex items-center justify-center gap-2 rounded-full px-7 py-3 text-xs sm:text-sm font-bold text-white transition hover:opacity-90 cursor-pointer disabled:opacity-60"
                                            style="background-color: #3b0764;"
                                        >
                                            <span wire:loading.remove wire:target="submitApplication">Submit Application</span>
                                            <span wire:loading wire:target="submitApplication">Submitting...</span>
                                            <i class="fa-solid fa-paper-plane text-xs"></i>
                                        </button>
                                    </div>
                                </form>
                            @endif
                        @endif
                    </section>
                @endif

                {{-- Minimalist Icon-Triggered Reaction, Rate & Share Popover Bar --}}
                @php
                    $activeReactionEmoji = $myReaction && isset($reactionOptions[$myReaction])
                        ? $reactionOptions[$myReaction]['emoji']
                        : '👍';
                @endphp
                <div
                    id="sec-engage"
                    data-hub-section="1"
                    x-data="{ openPopover: null, hoveredStar: 0 }"
                    @click.outside="openPopover = null"
                    @keydown.escape.window="openPopover = null"
                    class="my-10 py-4 border-t border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-4"
                >
                    <div class="flex items-center gap-1 sm:gap-3">
                        {{-- 1. Reaction Icon + Floating Picker --}}
                        <div class="relative">
                            <button
                                type="button"
                                @click="openPopover = (openPopover === 'react' ? null : 'react')"
                                data-engage-trigger="react"
                                title="React to this article"
                                class="inline-flex items-center gap-2 rounded-full px-2.5 sm:px-3.5 py-2 text-sm font-semibold transition cursor-pointer {{ $myReaction ? 'bg-purple-50 text-[#6d28d9]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                            >
                                <span class="text-lg leading-none">{{ $activeReactionEmoji }}</span>
                                <span class="text-xs font-bold tabular-nums">{{ number_format($totalReactions) }}</span>
                            </button>

                            <div
                                x-show="openPopover === 'react'"
                                x-cloak
                                x-transition.origin.bottom.left
                                class="absolute bottom-full left-0 mb-2.5 z-40 flex items-center gap-1 rounded-full bg-white border border-slate-200/90 px-2.5 py-1.5 shadow-xl whitespace-nowrap"
                            >
                                @foreach ($reactionOptions as $key => $meta)
                                    @php
                                        $count = (int) ($reactionCounts[$key] ?? 0);
                                        $isActive = $myReaction === $key;
                                    @endphp
                                    <button
                                        type="button"
                                        wire:click="toggleReaction('{{ $key }}')"
                                        @click="openPopover = null"
                                        data-reaction-btn="{{ $key }}"
                                        title="{{ $meta['label'] }}"
                                        class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold transition hover:scale-110 cursor-pointer {{ $isActive ? 'bg-[#6d28d9] text-white' : 'hover:bg-slate-100 text-slate-700' }}"
                                    >
                                        <span class="text-base leading-none">{{ $meta['emoji'] }}</span>
                                        <span class="tabular-nums text-[11px] {{ $isActive ? 'text-purple-100' : 'text-slate-400' }}">{{ $count }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <span class="h-5 w-px bg-slate-200" aria-hidden="true"></span>

                        {{-- Comment Icon + Pop-up Composer --}}
                        <livewire:public.hub-comment-composer :post="$post" :key="'hub-composer-' . $post->id" />

                        <span class="h-5 w-px bg-slate-200" aria-hidden="true"></span>

                        {{-- 2. Rate Icon + Floating Star Bar --}}
                        <div class="relative">
                            <button
                                type="button"
                                @click="openPopover = (openPopover === 'rate' ? null : 'rate')"
                                data-engage-trigger="rate"
                                title="Rate this article (1–5 stars)"
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 sm:px-3.5 py-2 text-sm font-semibold transition cursor-pointer {{ $myRating ? 'bg-amber-50 text-amber-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                            >
                                <svg class="w-[18px] h-[18px] fill-current {{ ($myRating || $ratingsCount > 0) ? 'text-amber-400' : 'text-slate-400' }}" viewBox="0 0 20 20" aria-hidden="true">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                                <span class="text-xs font-bold tabular-nums">
                                    {{ $ratingsCount > 0 ? number_format($averageRating, 1) : '0.0' }}
                                    <span class="font-medium text-slate-400">({{ $ratingsCount }})</span>
                                </span>
                            </button>

                            <div
                                x-show="openPopover === 'rate'"
                                x-cloak
                                x-transition.origin.bottom
                                class="absolute bottom-full left-1/2 -translate-x-1/2 sm:left-0 sm:translate-x-0 mb-2.5 z-40 flex items-center gap-2 rounded-full bg-white border border-slate-200/90 px-3.5 py-2 shadow-xl whitespace-nowrap"
                            >
                                <div class="flex items-center gap-0.5" @mouseleave="hoveredStar = 0">
                                    @for ($star = 1; $star <= 5; $star++)
                                        @php
                                            $savedActive = ($myRating ?? 0) >= $star;
                                        @endphp
                                        <button
                                            type="button"
                                            wire:click="setRating({{ $star }})"
                                            @mouseenter="hoveredStar = {{ $star }}"
                                            @click="openPopover = null"
                                            data-rate-star="{{ $star }}"
                                            title="Rate {{ $star }} {{ Str::plural('star', $star) }}"
                                            class="p-0.5 transition-transform hover:scale-125 cursor-pointer focus:outline-none"
                                            :class="(hoveredStar ? hoveredStar >= {{ $star }} : {{ $savedActive ? 'true' : 'false' }}) ? 'text-amber-400' : 'text-slate-300 hover:text-amber-300'"
                                        >
                                            <svg class="w-5 h-5 fill-current" viewBox="0 0 20 20" aria-hidden="true">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                            </svg>
                                        </button>
                                    @endfor
                                </div>

                                @if ($myRating)
                                    <button
                                        type="button"
                                        wire:click="clearRating"
                                        @click="openPopover = null"
                                        class="text-[11px] font-semibold text-slate-400 hover:text-rose-600 underline pl-1 border-l border-slate-200 cursor-pointer"
                                    >
                                        Clear
                                    </button>
                                @endif
                            </div>
                        </div>

                        <span class="h-5 w-px bg-slate-200" aria-hidden="true"></span>

                        {{-- 3. Share Icon + Floating Channel Picker --}}
                        <div
                            class="relative"
                            data-hub-share-group="1"
                            data-share-endpoint="{{ route('hub.share', $post) }}"
                            data-share-url="{{ $postUrl }}"
                            data-share-title="{{ $post->title }}"
                        >
                            <button
                                type="button"
                                @click="openPopover = (openPopover === 'share' ? null : 'share')"
                                data-engage-trigger="share"
                                title="Share this article"
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 sm:px-3.5 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition cursor-pointer"
                            >
                                <svg class="w-[18px] h-[18px] text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/>
                                </svg>
                                <span class="text-xs font-bold tabular-nums" data-share-count="bar">{{ number_format($sharesCount) }}</span>
                            </button>

                            <div
                                x-show="openPopover === 'share'"
                                x-cloak
                                x-transition.origin.bottom
                                class="absolute bottom-full right-0 sm:left-0 sm:right-auto mb-2.5 z-40 flex items-center gap-1.5 rounded-full bg-white border border-slate-200/90 px-2.5 py-1.5 shadow-xl whitespace-nowrap"
                            >
                                <button
                                    type="button"
                                    data-share-action="copy"
                                    @click="openPopover = null"
                                    title="Copy article link"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[#3b0764] hover:bg-[#2e1065] text-white transition cursor-pointer"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                    </svg>
                                </button>

                                <button
                                    type="button"
                                    data-share-action="native"
                                    @click="openPopover = null"
                                    title="Share via device"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0-12l-4 4m4-4l4 4"/>
                                    </svg>
                                </button>

                                <a
                                    href="https://wa.me/?text={{ urlencode($post->title . ' — ' . $postUrl) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    data-share-channel="whatsapp"
                                    @click="openPopover = null"
                                    title="Share on WhatsApp"
                                    style="background-color: #25D366; color: #ffffff;"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-full hover:scale-105 transition"
                                >
                                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12.03 2a9.94 9.94 0 00-8.6 14.9L2 22l5.25-1.38A9.95 9.95 0 1012.03 2zm5.8 14.12c-.24.68-1.42 1.3-1.96 1.38-.52.08-1.18.11-1.9-.12-.44-.14-1-.33-1.72-.64-3.03-1.3-5-4.37-5.15-4.57-.15-.2-1.23-1.64-1.23-3.13 0-1.49.78-2.22 1.06-2.53.28-.3.61-.38.81-.38h.58c.19 0 .44-.07.69.53.25.6.85 2.08.93 2.23.07.15.12.33.02.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.54-.15.15-.31.32-.13.62.18.3.8 1.32 1.71 2.13 1.18 1.05 2.17 1.38 2.48 1.53.3.15.48.13.66-.08.18-.2.76-.88.96-1.18.2-.3.4-.25.68-.15.28.1 1.77.84 2.07.99.3.15.5.22.58.35.07.12.07.72-.17 1.4z"/>
                                    </svg>
                                </a>

                                <a
                                    href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($postUrl) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    data-share-channel="linkedin"
                                    @click="openPopover = null"
                                    title="Share on LinkedIn"
                                    style="background-color: #0A66C2; color: #ffffff;"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-full hover:scale-105 transition"
                                >
                                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M6.94 8.5H3.56V19.5H6.94V8.5ZM5.25 3.5C4.14 3.5 3.25 4.39 3.25 5.5C3.25 6.6 4.14 7.5 5.25 7.5C6.35 7.5 7.25 6.6 7.25 5.5C7.25 4.39 6.35 3.5 5.25 3.5ZM20.44 13.02C20.44 9.88 18.76 8.22 16.16 8.22C14.37 8.22 13.48 9.2 13.02 9.93V8.5H9.65C9.7 9.48 9.65 19.5 9.65 19.5H13.02V13.36C13.02 13.02 13.05 12.69 13.15 12.45C13.42 11.78 14.03 11.09 15.07 11.09C16.41 11.09 17.06 12.11 17.06 13.6V19.5H20.44V13.02Z"/>
                                    </svg>
                                </a>

                                <a
                                    href="https://twitter.com/intent/tweet?text={{ urlencode($post->title) }}&url={{ urlencode($postUrl) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    data-share-channel="x"
                                    @click="openPopover = null"
                                    title="Share on X"
                                    style="background-color: #0F172A; color: #ffffff;"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-full hover:scale-105 transition"
                                >
                                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                                    </svg>
                                </a>

                                <a
                                    href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($postUrl) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    data-share-channel="facebook"
                                    @click="openPopover = null"
                                    title="Share on Facebook"
                                    style="background-color: #1877F2; color: #ffffff;"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-full hover:scale-105 transition"
                                >
                                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M13.5 21v-8.2h2.75l.41-3.2H13.5V7.56c0-.93.26-1.56 1.59-1.56h1.7V3.14c-.3-.04-1.31-.14-2.49-.14-2.46 0-4.15 1.5-4.15 4.26V9.6H7.4v3.2h2.75V21h3.35z"/>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="text-xs">
                        @if ($ratingNotice)
                            <span class="font-semibold text-emerald-600">✓ {{ $ratingNotice }}</span>
                        @elseif ($shareNotice)
                            <span class="font-semibold text-teal-600" data-share-notice="1">✓ {{ $shareNotice }}</span>
                        @else
                            <span class="text-slate-400 font-medium" data-share-notice="1">Tap an icon to react, rate, or share</span>
                        @endif
                    </div>
                </div>

                {{-- Conversation (most liked / replied first) --}}
                <livewire:public.hub-comments :post="$post" :key="'hub-comments-' . $post->id" />

                {{-- Related Posts Grid --}}
                @if ($relatedPosts->count() > 0)
                    <div class="mt-16 pt-12 border-t border-slate-200">
                        <div class="flex items-center justify-between mb-8">
                            <h3 class="text-xl font-bold text-slate-900">More Resources &amp; Insights</h3>
                            <a href="{{ route('hub.index') }}" class="text-xs font-bold text-[#6d28d9] hover:underline flex items-center gap-1">
                                View All <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                        </div>

                        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($relatedPosts as $rel)
                                <article class="bg-white rounded-[1.5rem] p-5 border border-slate-200 hover:border-teal-500 transition-all duration-300 flex flex-col justify-between">
                                    <div>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 bg-slate-100 px-2.5 py-0.5 rounded-full">
                                            {{ $rel->category }}
                                        </span>
                                        <h4 class="mt-3 text-sm font-bold text-slate-900 line-clamp-2 hover:text-teal-700">
                                            <a href="{{ route('hub.show', $rel->slug) }}">{{ $rel->title }}</a>
                                        </h4>
                                    </div>
                                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
                                        <span>{{ $rel->created_at->format('M j') }}</span>
                                        @if ($rel->type === 'opportunity' && $rel->opportunity_link)
                                            <a
                                                href="{{ $rel->opportunity_link }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="font-bold text-emerald-600 hover:underline flex items-center gap-1"
                                            >
                                                Apply <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                                            </a>
                                        @else
                                            <a href="{{ route('hub.show', $rel->slug) }}" class="font-bold text-[#6d28d9] hover:underline">
                                                Read Page <i class="fa-solid fa-arrow-right text-[9px]"></i>
                                            </a>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    </div>

                    {{-- Desktop Sticky Section Tracker (Bigger, Unboxed with Subtle Separators) --}}
                    @if (! empty($sections))
                        <aside aria-label="Section Tracker" class="hidden lg:block w-80 shrink-0 sticky top-24 pt-1" data-hub-desktop-tracker="1">
                            <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-200/80">
                                <span class="text-xs font-extrabold uppercase tracking-[0.14em] text-slate-500">
                                    On this page
                                </span>
                                <span class="text-sm font-extrabold text-[#6d28d9] tabular-nums" data-hub-progress-text="1">
                                    0%
                                </span>
                            </div>

                            <div class="h-0.5 w-full bg-slate-200/70 overflow-hidden mb-4">
                                <div
                                    data-hub-progress-bar="1"
                                    class="h-full w-0 bg-gradient-to-r from-[#6d28d9] to-teal-500 transition-[width] duration-150"
                                ></div>
                            </div>

                            <nav aria-label="Article sections" class="max-h-[58vh] overflow-y-auto pr-1 space-y-1">
                                @foreach ($sections as $sec)
                                    <a
                                        href="#{{ $sec['id'] }}"
                                        data-hub-tracker-link="{{ $sec['id'] }}"
                                        class="hub-tracker-link block border-l-2 border-slate-200/90 py-1.5 text-sm font-medium text-slate-600 hover:text-[#6d28d9] hover:border-purple-300 transition {{ $sec['level'] >= 3 ? 'pl-6 text-[13px]' : 'pl-4' }}"
                                    >
                                        <span class="line-clamp-2 leading-snug">{{ $sec['label'] }}</span>
                                    </a>
                                @endforeach
                            </nav>

                            <div class="mt-4 pt-3.5 border-t border-slate-200/80 flex items-center justify-between text-xs font-semibold text-slate-500">
                                <a href="#sec-engage" data-hub-jump="sec-engage" class="inline-flex items-center gap-1 hover:text-[#6d28d9] transition">
                                    <span>{{ $activeReactionEmoji }}</span>
                                    <span class="tabular-nums">{{ $totalReactions }}</span>
                                </a>
                                <span class="h-3.5 w-px bg-slate-200" aria-hidden="true"></span>
                                <a href="#sec-engage" data-hub-jump="sec-engage" class="inline-flex items-center gap-1 hover:text-amber-600 transition">
                                    <span class="text-amber-400">★</span>
                                    <span class="tabular-nums">{{ $ratingsCount > 0 ? number_format($averageRating, 1) : '0.0' }}</span>
                                </a>
                                <span class="h-3.5 w-px bg-slate-200" aria-hidden="true"></span>
                                <a href="#sec-engage" data-hub-jump="sec-engage" class="inline-flex items-center gap-1 hover:text-teal-600 transition">
                                    <span>↗</span>
                                    <span class="tabular-nums" data-share-count="tracker">{{ $sharesCount }}</span>
                                </a>
                            </div>
                        </aside>
                    @endif
                </div>

            </div>
        </section>
    </main>

    @include('partials.public-footer')
    @include('partials.legal-modals')

    <style>
        /* Explicit H1-H6 Visual Hierarchy & Justify Alignment on Public Hub Articles */
        .hub-article-prose h1 { font-size: 2.25rem; font-weight: 900; line-height: 1.2; color: #0f172a; margin: 1.75rem 0 0.85rem; letter-spacing: -0.025em; }
        .hub-article-prose h2 { font-size: 1.75rem; font-weight: 800; line-height: 1.25; color: #0f172a; margin: 1.5rem 0 0.7rem; letter-spacing: -0.02em; }
        .hub-article-prose h3 { font-size: 1.4rem; font-weight: 700; line-height: 1.3; color: #1e293b; margin: 1.3rem 0 0.55rem; }
        .hub-article-prose h4 { font-size: 1.18rem; font-weight: 700; line-height: 1.35; color: #1e293b; margin: 1.15rem 0 0.45rem; }
        .hub-article-prose h5 { font-size: 1rem; font-weight: 700; line-height: 1.4; color: #334155; text-transform: uppercase; letter-spacing: 0.04em; margin: 1rem 0 0.4rem; }
        .hub-article-prose h6 { font-size: 0.875rem; font-weight: 700; line-height: 1.4; color: #64748b; text-transform: uppercase; letter-spacing: 0.06em; margin: 0.9rem 0 0.35rem; }
        .hub-article-prose [style*="text-align: justify"] { text-align: justify; }
        .hub-article-prose [data-hub-section="1"],
        [id^="sec-"] {
            scroll-margin-top: 6.5rem;
        }
        .hub-tracker-link.is-active {
            color: #6d28d9;
            font-weight: 700;
            border-left-color: #6d28d9;
        }
        /* Conversation thread */
        .hub-conversation-scroll { scrollbar-width: thin; scrollbar-color: #cbd5e1 transparent; }
        .hub-conversation-scroll::-webkit-scrollbar { width: 6px; }
        .hub-conversation-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        .hub-comment-flash { animation: hubCommentFlash 2.2s ease-out; }
        @keyframes hubCommentFlash { 0%, 35% { background-color: #ede9fe; } 100% { background-color: transparent; } }
        [x-cloak] { display: none !important; }

        /* Minimal in-article quotes */
        .hub-article-prose blockquote {
            border-left: 2px solid #7c3aed;
            background: transparent;
            padding: 0.15rem 0 0.15rem 1.1rem;
            border-radius: 0;
            font-style: italic;
            font-weight: 400;
            color: #475569;
            margin: 1.5rem 0;
            quotes: none;
        }
        .hub-article-prose blockquote p { margin: 0.35rem 0; }
        .hub-article-prose blockquote p::before,
        .hub-article-prose blockquote p::after { content: none; }

        /* Embedded links: distinct colour, clearly clickable */
        .hub-article-prose a {
            color: #6d28d9;
            font-weight: 600;
            text-decoration: underline;
            text-decoration-color: rgba(109, 40, 217, 0.35);
            text-decoration-thickness: 1.5px;
            text-underline-offset: 3px;
            word-break: break-word;
            cursor: pointer;
            transition: color .15s ease, text-decoration-color .15s ease;
        }
        .hub-article-prose a:hover,
        .hub-article-prose a:focus-visible {
            color: #0d9488;
            text-decoration-color: currentColor;
        }

        /* Clean, readable outline for body content */
        .hub-article-prose p { margin: 0 0 1.1em; }
        .hub-article-prose ul,
        .hub-article-prose ol { padding-left: 1.5em; margin: 0 0 1.1em; list-style-position: outside; }
        .hub-article-prose ul { list-style-type: disc; }
        .hub-article-prose ol { list-style-type: decimal; }
        .hub-article-prose ul ul { list-style-type: circle; margin: 0.3em 0; }
        .hub-article-prose ul ul ul { list-style-type: square; }
        .hub-article-prose ol ol { list-style-type: lower-alpha; margin: 0.3em 0; }
        .hub-article-prose ol ol ol { list-style-type: lower-roman; }
        .hub-article-prose li { display: list-item; margin: 0.3em 0; padding-left: 0.2em; }
        .hub-article-prose li > p { margin: 0; }
        .hub-article-prose li::marker { color: #6d28d9; }
        .hub-article-prose img { border-radius: 0.75rem; max-width: 100%; height: auto; }
        .hub-article-prose hr { margin: 2em 0; border-color: #e2e8f0; }
        .hub-article-prose table { display: block; overflow-x: auto; font-size: 0.9em; }
        .hub-article-prose :not(pre) > code {
            background: #f1f5f9;
            color: #6d28d9;
            padding: 0.12em 0.4em;
            border-radius: 0.35rem;
            font-size: 0.875em;
            font-weight: 500;
        }
        .hub-article-prose :not(pre) > code::before,
        .hub-article-prose :not(pre) > code::after { content: none; }

        /* Mobile: comfortable, not oversized */
        @media (max-width: 639px) {
            .hub-article-prose { font-size: 1rem; line-height: 1.7; }
            .hub-article-prose h1 { font-size: 1.5rem; margin: 1.5rem 0 0.6rem; }
            .hub-article-prose h2 { font-size: 1.3rem; margin: 1.4rem 0 0.55rem; padding-bottom: 0.3rem; border-bottom: 1px solid #e2e8f0; }
            .hub-article-prose h3 { font-size: 1.15rem; margin: 1.2rem 0 0.45rem; }
            .hub-article-prose h4 { font-size: 1.05rem; margin: 1.05rem 0 0.4rem; }
            .hub-article-prose h5 { font-size: 0.9rem; }
            .hub-article-prose h6 { font-size: 0.8rem; }
            .hub-article-prose [style*="text-align: justify"] { text-align: left; }
            .hub-article-prose blockquote { padding-left: 0.9rem; margin: 1.25rem 0; }
            .hub-code-editor pre { font-size: 12.5px !important; padding: 1rem !important; }
            .hub-code-editor > div:first-child { padding: 0.6rem 1rem; }
        }

        /* Dark Code Editor Syntax Highlighting Palette (Python / JS / PHP / SQL / Multi-Language) */
        .hub-code-editor pre code.hljs,
        .hub-code-editor pre code {
            display: block;
            background: transparent !important;
            color: #e4e4e7;
            padding: 0 !important;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        }
        .hub-code-editor .hljs-keyword,
        .hub-code-editor .hljs-selector-tag,
        .hub-code-editor .hljs-built_in { color: #82aaff; }
        .hub-code-editor .hljs-meta,
        .hub-code-editor .hljs-type,
        .hub-code-editor .hljs-attribute,
        .hub-code-editor .hljs-attr { color: #ff9e64; }
        .hub-code-editor .hljs-title,
        .hub-code-editor .hljs-title.class_,
        .hub-code-editor .hljs-title.function_,
        .hub-code-editor .hljs-section { color: #ffcb6b; }
        .hub-code-editor .hljs-string,
        .hub-code-editor .hljs-doctag,
        .hub-code-editor .hljs-regexp { color: #9ece6a; }
        .hub-code-editor .hljs-number,
        .hub-code-editor .hljs-literal,
        .hub-code-editor .hljs-symbol { color: #f7768e; }
        .hub-code-editor .hljs-comment,
        .hub-code-editor .hljs-quote { color: #71717a; font-style: italic; }
        .hub-code-editor .hljs-variable,
        .hub-code-editor .hljs-params,
        .hub-code-editor .hljs-property { color: #e4e4e7; }
        .hub-code-editor .hljs-operator,
        .hub-code-editor .hljs-punctuation { color: #a1a1aa; }
    </style>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/highlight.min.js" defer></script>
    <script>
        (function () {
            const EXT_MAP = {
                python: 'py', javascript: 'js', typescript: 'ts', php: 'php', html: 'html',
                xml: 'html', css: 'css', sql: 'sql', bash: 'sh', shell: 'sh', json: 'json',
                java: 'java', cpp: 'cpp', csharp: 'cs', go: 'go', rust: 'rs', dart: 'dart', yaml: 'yml', ini: 'env'
            };
            const LABEL_MAP = {
                python: 'Python', javascript: 'JavaScript', typescript: 'TypeScript', php: 'PHP',
                html: 'HTML', xml: 'HTML', css: 'CSS', sql: 'SQL', bash: 'Bash', shell: 'Shell',
                json: 'JSON', java: 'Java', cpp: 'C++', csharp: 'C#', go: 'Go', rust: 'Rust',
                dart: 'Dart', yaml: 'YAML', ini: 'ENV / Config'
            };

            // Restrict auto-detection to languages the hub supports (prevents shell being labelled as Lua, etc.)
            const AUTO_SUBSET = ['bash', 'python', 'javascript', 'typescript', 'php', 'xml', 'css', 'sql', 'json', 'java', 'cpp', 'csharp', 'go', 'rust', 'dart', 'yaml', 'ini'];
            const LANG_ALIASES = {
                sh: 'bash', shell: 'bash', zsh: 'bash', console: 'bash', terminal: 'bash', shellsession: 'bash',
                html: 'xml', js: 'javascript', ts: 'typescript', py: 'python', yml: 'yaml', 'c++': 'cpp', cs: 'csharp', 'c#': 'csharp',
                env: 'ini', dotenv: 'ini', properties: 'ini', toml: 'ini', conf: 'ini', config: 'ini'
            };
            const SHELL_CMD = /^\s*(?:\$\s+|#\s+)?(?:sudo\s+)?(?:apt(?:-get)?|brew|npm|npx|yarn|pnpm|pip3?|pipx|git|cd|ls|mkdir|rm|cp|mv|curl|wget|chmod|chown|export|echo|docker(?:-compose)?|composer|php\s+artisan|python3?\s+-m|node|cat|touch|source|systemctl|service|ssh|scp|tar|unzip|kubectl|make|cargo|go\s+(?:run|build|get|mod)|flutter|dart\s+pub|conda|virtualenv|grep|find|which|whoami|pwd|nano|vim|code|history|alias|set|unset|env|ln|ps|kill|top|df|du|head|tail|less|sed|awk|xargs|tee|ping|nslookup|ifconfig|ip|winget|choco|pm2|nginx|supervisorctl|crontab|mysql|psql|redis-cli|heroku|vercel|gh|ufw)(?=\s|$)/;

            function normalizeLang(lang) {
                const l = String(lang || '').toLowerCase().trim();
                return LANG_ALIASES[l] || l;
            }

            function looksLikeShell(text) {
                const lines = String(text || '').split(/\r?\n/).map((l) => l.trim()).filter((l) => l && !l.startsWith('//'));
                if (!lines.length) return false;
                if (/^#!.*\b(ba|z)?sh\b/.test(lines[0])) return true;
                const code = lines.filter((l) => !l.startsWith('#'));
                if (!code.length) return false;
                const hits = code.filter((l) => SHELL_CMD.test(l) && !/[;{]\s*$/.test(l)).length;
                return hits / code.length >= 0.5;
            }

            // KEY=value config lines (.env, ini, properties), with optional [section] headers
            function looksLikeEnv(text) {
                const lines = String(text || '').split(/\r?\n/).map((l) => l.trim())
                    .filter((l) => l && !l.startsWith('#') && !l.startsWith(';'));
                if (!lines.length) return false;
                const hits = lines.filter((l) =>
                    /^\[[^\]]+\]$/.test(l) ||
                    /^(?:export\s+)?[A-Z_][A-Z0-9_]*\s*=/.test(l) ||
                    /^[A-Za-z_][\w.-]*=(?!=)/.test(l)
                ).length;
                return hits / lines.length >= 0.7;
            }

            function bindCodeCardActions(card) {
                if (card.dataset.actionsBound) return;
                card.dataset.actionsBound = '1';

                const codeEl = card.querySelector('pre code');
                const copyBtn = card.querySelector('[data-code-copy="1"]');
                const dlBtn = card.querySelector('[data-code-download="1"]');

                if (copyBtn && codeEl) {
                    copyBtn.addEventListener('click', async () => {
                        try {
                            await navigator.clipboard.writeText(codeEl.textContent || '');
                            copyBtn.innerHTML = '<i class="fa-solid fa-check text-emerald-400 text-sm"></i>';
                            setTimeout(() => {
                                copyBtn.innerHTML = '<i class="fa-regular fa-copy text-sm"></i>';
                            }, 1600);
                        } catch (_) {}
                    });
                }

                if (dlBtn && codeEl) {
                    dlBtn.addEventListener('click', () => {
                        const lang = (card.dataset.codeLang || 'txt').toLowerCase();
                        const ext = EXT_MAP[lang] || 'txt';
                        const slug = card.dataset.codeSlug || 'snippet';
                        const blob = new Blob([codeEl.textContent || ''], { type: 'text/plain;charset=utf-8' });
                        const url = URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = slug + '.' + ext;
                        document.body.appendChild(a);
                        a.click();
                        a.remove();
                        URL.revokeObjectURL(url);
                    });
                }
            }

            function upgradeInlineCodeBlocks() {
                const body = document.querySelector('[data-hub-article-body="1"]');
                if (!body) return;
                const slug = body.dataset.postSlug || 'code-snippet';

                body.querySelectorAll('pre').forEach((pre) => {
                    if (pre.closest('[data-hub-code-card="1"]')) return;
                    const code = pre.querySelector('code') || pre;
                    const langMatch = (code.className || '').match(/language-([a-z0-9_+-]+)/i);
                    const detectedLang = langMatch ? normalizeLang(langMatch[1]) : 'auto';
                    const label = LABEL_MAP[detectedLang] || (detectedLang !== 'auto' ? detectedLang.toUpperCase() : 'Code');

                    const wrapper = document.createElement('div');
                    wrapper.className = 'hub-code-editor not-prose my-6 rounded-2xl overflow-hidden bg-[#18181b] border border-[#2b2b30] shadow-lg';
                    wrapper.dataset.hubCodeCard = '1';
                    wrapper.dataset.codeLang = detectedLang;
                    wrapper.dataset.codeSlug = slug;

                    wrapper.innerHTML = `
                        <div class="flex items-center justify-between px-5 py-3.5 bg-[#18181b] border-b border-[#27272a]">
                            <span class="hub-code-lang-label text-xs sm:text-sm font-semibold tracking-wide text-slate-200">${label}</span>
                            <div class="flex items-center gap-2">
                                <button type="button" data-code-download="1" title="Download code snippet" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-slate-300 hover:bg-white/10 hover:text-white transition cursor-pointer">
                                    <i class="fa-solid fa-circle-arrow-down text-base"></i>
                                </button>
                                <button type="button" data-code-copy="1" title="Copy code" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-slate-300 hover:bg-white/10 hover:text-white transition cursor-pointer">
                                    <i class="fa-regular fa-copy text-sm"></i>
                                </button>
                            </div>
                        </div>
                    `;

                    pre.parentNode.insertBefore(wrapper, pre);
                    pre.className = 'm-0 p-5 overflow-x-auto text-[13.5px] leading-[1.68] font-mono bg-[#18181b]';
                    wrapper.appendChild(pre);
                });
            }

            function highlightAllCodeCards() {
                upgradeInlineCodeBlocks();
                document.querySelectorAll('[data-hub-code-card="1"]').forEach((card) => {
                    bindCodeCardActions(card);
                    const codeEl = card.querySelector('pre code');
                    if (!codeEl || codeEl.dataset.highlighted) return;

                    if (!window.hljs || typeof window.hljs.highlight !== 'function') return;

                    const text = codeEl.textContent || '';
                    const declared = normalizeLang(card.dataset.codeLang || '');
                    let lang = (declared && declared !== 'auto') ? declared : '';
                    if (!lang && looksLikeShell(text)) lang = 'bash';
                    if (!lang && looksLikeEnv(text)) lang = 'ini';

                    let result = null;
                    try {
                        if (lang && window.hljs.getLanguage(lang)) {
                            result = window.hljs.highlight(text, { language: lang, ignoreIllegals: true });
                        } else if (!lang) {
                            const subset = AUTO_SUBSET.filter((l) => window.hljs.getLanguage(l));
                            result = window.hljs.highlightAuto(text, subset);
                            lang = (result && result.language) || '';
                        }
                    } catch (_) { result = null; }

                    if (result) {
                        codeEl.innerHTML = result.value;
                        codeEl.classList.add('hljs');
                    }
                    codeEl.dataset.highlighted = 'yes';

                    if (lang && (!declared || declared === 'auto')) {
                        card.dataset.codeLang = lang;
                        const lbl = card.querySelector('.hub-code-lang-label');
                        if (lbl) lbl.textContent = LABEL_MAP[lang] || (lang.charAt(0).toUpperCase() + lang.slice(1));
                    }
                });
            }

            function postYtCommand(iframe, func, args = []) {
                try {
                    iframe.contentWindow?.postMessage(JSON.stringify({
                        event: 'listening',
                        id: iframe.id || '',
                    }), '*');
                    iframe.contentWindow?.postMessage(JSON.stringify({
                        event: 'command',
                        func,
                        args,
                    }), '*');
                } catch (_) {}
            }

            function clearYtRetryTimers(iframe) {
                if (Array.isArray(iframe._ytTimers)) {
                    iframe._ytTimers.forEach((t) => clearTimeout(t));
                    iframe._ytTimers = [];
                }
            }

            function playYtIframe(iframe) {
                clearYtRetryTimers(iframe);
                iframe.dataset.shouldPlay = '1';
                postYtCommand(iframe, 'mute', []);
                postYtCommand(iframe, 'playVideo', []);
                iframe._ytTimers = [300, 900].map((delay) => setTimeout(() => {
                    if (iframe.dataset.shouldPlay === '1') {
                        postYtCommand(iframe, 'mute', []);
                        postYtCommand(iframe, 'playVideo', []);
                    }
                }, delay));
            }

            function pauseYtIframe(iframe) {
                clearYtRetryTimers(iframe);
                iframe.dataset.shouldPlay = '0';
                postYtCommand(iframe, 'pauseVideo', []);
            }

            function initScrollAutoplayVideos() {
                if (typeof IntersectionObserver === 'undefined') return;
                const videos = Array.from(document.querySelectorAll('[data-hub-scroll-video="1"]'))
                    .filter((el) => el.dataset.hubVideoBound !== '1');
                const ytFrames = Array.from(document.querySelectorAll('[data-hub-youtube="1"]'))
                    .filter((el) => el.dataset.hubVideoBound !== '1');

                if (!videos.length && !ytFrames.length) return;

                videos.forEach((v) => {
                    v.dataset.hubVideoBound = '1';
                    v.addEventListener('canplay', () => {
                        if (v.dataset.shouldPlay === '1' && v.paused) {
                            v.muted = true;
                            v.play?.().catch(() => {});
                        }
                    });
                });

                ytFrames.forEach((f) => {
                    f.dataset.hubVideoBound = '1';
                    f.addEventListener('load', () => {
                        if (f.dataset.shouldPlay === '1') {
                            playYtIframe(f);
                        }
                    });
                });

                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        const el = entry.target;
                        if (el.tagName === 'VIDEO') {
                            if (entry.isIntersecting && entry.intersectionRatio >= 0.25) {
                                el.dataset.shouldPlay = '1';
                                el.muted = true;
                                el.play?.().catch(() => {});
                            } else if (!entry.isIntersecting || entry.intersectionRatio < 0.12) {
                                el.dataset.shouldPlay = '0';
                                el.pause?.();
                            }
                        } else if (el.tagName === 'IFRAME' && el.dataset.hubYoutube === '1') {
                            if (entry.isIntersecting && entry.intersectionRatio >= 0.25) {
                                playYtIframe(el);
                            } else if (!entry.isIntersecting || entry.intersectionRatio < 0.12) {
                                pauseYtIframe(el);
                            }
                        }
                    });
                }, { threshold: [0, 0.12, 0.25, 0.5] });

                videos.forEach((v) => observer.observe(v));
                ytFrames.forEach((f) => observer.observe(f));
            }

            function initSectionTracker() {
                const links = Array.from(document.querySelectorAll('[data-hub-tracker-link]'));
                const topBars = document.querySelectorAll('[data-hub-top-progress="1"], [data-hub-progress-bar="1"]');
                const pctLabels = document.querySelectorAll('[data-hub-progress-text="1"]');
                const currentLabel = document.querySelector('[data-hub-current-section="1"]');
                const readingRoot = document.querySelector('[data-hub-reading-root="1"]');
                const sectionEls = [];
                const seenIds = new Set();

                links.forEach((link) => {
                    const id = link.dataset.hubTrackerLink;
                    if (!id || seenIds.has(id)) return;
                    const target = document.getElementById(id);
                    if (target) {
                        seenIds.add(id);
                        sectionEls.push(target);
                    }
                });

                const setActiveSection = (activeId) => {
                    if (!activeId) return;
                    let activeTitle = '';
                    links.forEach((link) => {
                        const isMatch = link.dataset.hubTrackerLink === activeId;
                        link.classList.toggle('is-active', isMatch);
                        if (isMatch && !activeTitle) {
                            activeTitle = (link.textContent || '').trim();
                        }
                    });
                    if (currentLabel && activeTitle) {
                        currentLabel.textContent = activeTitle;
                    }
                };

                const updateProgressAndActive = () => {
                    if (readingRoot) {
                        const rect = readingRoot.getBoundingClientRect();
                        const totalScrollable = Math.max(1, readingRoot.offsetHeight - window.innerHeight * 0.6);
                        const scrolled = Math.max(0, -rect.top + window.innerHeight * 0.2);
                        const pct = Math.max(0, Math.min(100, Math.round((scrolled / totalScrollable) * 100)));
                        topBars.forEach((bar) => {
                            bar.style.width = pct + '%';
                        });
                        pctLabels.forEach((lbl) => {
                            lbl.textContent = pct + '%';
                        });
                    }

                    if (sectionEls.length) {
                        let current = sectionEls[0].id;
                        const offsetThreshold = 150;
                        for (const sec of sectionEls) {
                            if (sec.getBoundingClientRect().top <= offsetThreshold) {
                                current = sec.id;
                            }
                        }
                        if ((window.innerHeight + window.scrollY) >= (document.documentElement.scrollHeight - 40)) {
                            current = sectionEls[sectionEls.length - 1].id;
                        }
                        setActiveSection(current);
                    }
                };

                if (!window.__hubSectionScrollBound) {
                    window.__hubSectionScrollBound = true;
                    window.addEventListener('scroll', updateProgressAndActive, { passive: true });
                    window.addEventListener('resize', updateProgressAndActive, { passive: true });
                }

                document.querySelectorAll('[data-hub-tracker-link], [data-hub-jump]').forEach((anchor) => {
                    if (anchor.dataset.scrollBound === '1') return;
                    anchor.dataset.scrollBound = '1';
                    anchor.addEventListener('click', (e) => {
                        const id = anchor.dataset.hubTrackerLink || anchor.dataset.hubJump;
                        const target = id ? document.getElementById(id) : null;
                        if (target) {
                            e.preventDefault();
                            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            setActiveSection(id);
                            history.replaceState?.(null, '', '#' + id);
                        }
                    });
                });

                updateProgressAndActive();
            }

            // Share counting: sendBeacon survives the page being left for WhatsApp / LinkedIn / X /
            // Facebook / the native share sheet, unlike a Livewire round-trip.
            function recordHubShare(group, channel) {
                const endpoint = group?.dataset.shareEndpoint;
                if (!endpoint) return;

                const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const data = new FormData();
                data.append('_token', token);
                data.append('channel', channel);

                let sent = false;
                try {
                    sent = typeof navigator.sendBeacon === 'function' && navigator.sendBeacon(endpoint, data);
                } catch (_) { sent = false; }

                if (!sent) {
                    fetch(endpoint, {
                        method: 'POST',
                        body: data,
                        keepalive: true,
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    }).catch(() => {});
                }

                // Optimistically bump every visible share counter.
                document.querySelectorAll('[data-share-count]').forEach((el) => {
                    const current = parseInt(String(el.textContent).replace(/[^0-9]/g, ''), 10) || 0;
                    el.textContent = (current + 1).toLocaleString();
                });

                document.querySelectorAll('[data-share-notice="1"]').forEach((el) => {
                    el.textContent = channel === 'copy' ? '✓ Link copied to clipboard!' : '✓ Thanks for sharing this article!';
                    el.className = 'font-semibold text-teal-600';
                });
            }

            function bindShareButtons() {
                document.querySelectorAll('[data-hub-share-group="1"] [data-share-action="native"]').forEach((btn) => {
                    if (!navigator.share) btn.classList.add('hidden');
                });

                if (window.__hubShareDelegated) return;
                window.__hubShareDelegated = true;

                document.addEventListener('click', async (event) => {
                    const target = event.target.closest('[data-share-channel], [data-share-action]');
                    if (!target) return;
                    const group = target.closest('[data-hub-share-group="1"]');
                    if (!group) return;

                    const shareUrl = group.dataset.shareUrl || window.location.href;
                    const shareTitle = group.dataset.shareTitle || document.title;

                    if (target.dataset.shareChannel) {
                        // Social link: count it, then let the link open normally.
                        recordHubShare(group, target.dataset.shareChannel);
                        return;
                    }

                    if (target.dataset.shareAction === 'copy') {
                        try {
                            if (navigator.clipboard?.writeText) {
                                await navigator.clipboard.writeText(shareUrl);
                            } else {
                                const ta = document.createElement('textarea');
                                ta.value = shareUrl;
                                ta.setAttribute('readonly', '');
                                ta.style.position = 'fixed';
                                ta.style.opacity = '0';
                                document.body.appendChild(ta);
                                ta.select();
                                document.execCommand('copy');
                                ta.remove();
                            }
                        } catch (_) {}
                        recordHubShare(group, 'copy');
                        return;
                    }

                    if (target.dataset.shareAction === 'native' && navigator.share) {
                        try {
                            await navigator.share({ title: shareTitle, url: shareUrl });
                            recordHubShare(group, 'native');
                        } catch (_) { /* cancelled */ }
                    }
                });
            }

            const boot = () => {
                highlightAllCodeCards();
                initScrollAutoplayVideos();
                initSectionTracker();
                bindShareButtons();
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => setTimeout(boot, 60));
            } else {
                setTimeout(boot, 60);
            }
            window.addEventListener('load', boot);
            document.addEventListener('livewire:navigated', () => setTimeout(boot, 60));
        })();
    </script>
</div>
