<div class="public-layout hub-public bg-[#f8fcf9] text-slate-900 font-sans antialiased min-h-screen">
    @include('partials.public-header')

    <main>
        {{-- Post Header Hero --}}
        <section class="bg-[#6d28d9] relative overflow-hidden py-12 lg:py-16 text-white">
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

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-white leading-tight tracking-tight">
                    {{ $post->title }}
                </h1>

                <div class="mt-6 flex items-center gap-4 text-xs text-slate-300 border-t border-white/10 pt-6">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-full bg-teal-100 text-teal-800 font-bold text-sm flex items-center justify-center border border-white/20">
                            {{ strtoupper(substr($post->author->name ?? 'T', 0, 1)) }}
                        </div>
                        <div>
                            <p class="font-bold text-white text-sm">{{ $post->author->name ?? 'Thinker HUB Team' }}</p>
                            <p class="text-[11px] text-slate-400">Published {{ $post->created_at->format('F j, Y') }} ({{ $post->created_at->diffForHumans() }})</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="absolute top-0 right-0 w-96 h-96 bg-teal-500/10 rounded-full blur-3xl -mr-32 -mt-32 pointer-events-none"></div>
        </section>

        {{-- Main Article Content Section --}}
        <section class="py-12 lg:py-16">
            <div class="mx-auto max-w-4xl px-6 lg:px-8">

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

                {{-- Opportunity Structured Data Table Header --}}
                @if ($post->type === 'opportunity')
                    <div class="mb-10 bg-white rounded-[2rem] p-6 border border-emerald-100 grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Host / Organization</p>
                            <p class="text-sm font-bold text-emerald-800 mt-1">
                                {{ $post->extra['provider'] ?? ($post->author->name ?? 'Thinker HUB') }}
                            </p>
                        </div>
                        <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Location</p>
                            <p class="text-sm font-bold text-slate-800 mt-1">
                                <i class="fa-solid fa-location-dot text-emerald-600 mr-1"></i>
                                {{ $post->extra['location'] ?? 'Remote' }}
                            </p>
                        </div>
                        <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Compensation / Prize</p>
                            <p class="text-sm font-bold text-slate-800 mt-1">
                                <i class="fa-solid fa-coins text-amber-500 mr-1"></i>
                                {{ $post->extra['compensation'] ?? 'Competitive' }}
                            </p>
                        </div>
                    </div>
                @endif

                {{-- Excerpt / Core Summary Box --}}
                @if ($post->excerpt)
                    <div class="mb-8 p-6 bg-teal-50/80 border-l-4 border-teal-600 rounded-r-3xl text-slate-800 text-base sm:text-lg font-medium leading-relaxed">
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
                    <div class="hub-article-prose prose prose-lg max-w-none text-slate-800 leading-relaxed space-y-5" data-hub-article-body="1" data-post-slug="{{ $post->slug }}">
                        {!! $renderedContent !!}
                    </div>
                @endif

                {{-- Featured Quote Block Section (Always at Bottom of Blog / Article) --}}
                @if (! empty($quoteText))
                    <aside class="hub-featured-quote mt-12 relative overflow-hidden rounded-[2rem] border border-purple-200/80 bg-gradient-to-br from-purple-50 via-white to-teal-50/70 p-7 sm:p-9 shadow-xs">
                        <div class="flex items-start gap-4 sm:gap-5">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#6d28d9] text-white shadow-sm">
                                <i class="fa-solid fa-quote-left text-lg"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-[#6d28d9] mb-2">
                                    Featured Quote
                                </p>
                                <blockquote class="text-lg sm:text-xl font-semibold italic text-slate-800 leading-relaxed">
                                    &ldquo;{{ $quoteText }}&rdquo;
                                </blockquote>
                                @if (! empty($quoteAuthor))
                                    <p class="mt-3 text-xs sm:text-sm font-bold text-slate-600">
                                        &mdash; {{ $quoteAuthor }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    </aside>
                @endif

                {{-- Media Attachments Section --}}
                @if ($post->media && $post->media->isNotEmpty())
                    <div class="mt-12 p-6 sm:p-8 rounded-[2rem] bg-white border border-slate-200">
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

                {{-- Opportunity Action Container --}}
                @if ($post->type === 'opportunity')
                    <div class="mt-12 p-8 rounded-[2.5rem] bg-gradient-to-br from-emerald-900 to-[#6d28d9] text-white flex flex-col sm:flex-row items-center justify-between gap-6 border border-emerald-800">
                        <div>
                            <span class="inline-block bg-emerald-500/20 text-emerald-300 text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-2 border border-emerald-400/20">
                                Opportunity Action
                            </span>
                            <h3 class="text-xl font-bold text-white">Ready to apply for this opportunity?</h3>
                            @if ($post->opportunity_deadline)
                                <p class="text-xs text-slate-300 mt-1">
                                    <i class="fa-regular fa-calendar-check text-yellow-400 mr-1"></i>
                                    Application Deadline: <strong class="text-white">{{ $post->opportunity_deadline->format('F j, Y') }}</strong>
                                </p>
                            @endif
                        </div>

                        <div>
                            @if ($post->opportunity_link)
                                <a
                                    href="{{ $post->opportunity_link }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-2 rounded-full bg-yellow-400 px-8 py-3.5 text-sm font-bold text-[#6d28d9] hover:bg-white transition-all transform hover:-translate-y-0.5 shrink-0"
                                >
                                    Apply / Access Opportunity <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                                </a>
                            @else
                                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-800/80 px-6 py-3 text-xs font-semibold text-emerald-200">
                                    <i class="fa-solid fa-building-columns"></i> Thinker HUB Opportunity
                                </span>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Author Bio Card --}}
                <div class="mt-12 p-6 rounded-[2rem] bg-slate-50 border border-slate-200/80 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-[#6d28d9] text-white font-bold text-lg flex items-center justify-center shrink-0">
                        {{ strtoupper(substr($post->author->name ?? 'T', 0, 1)) }}
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900">Written by {{ $post->author->name ?? 'Thinker HUB Mentor' }}</h4>
                        <p class="text-xs text-slate-500 mt-0.5">Contributing practical insights and opportunities to the Thinker HUB learning community.</p>
                    </div>
                </div>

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
        .hub-article-prose blockquote {
            border-left: 4px solid #7c3aed;
            background: #f5f3ff;
            padding: 1rem 1.35rem;
            border-radius: 0 1rem 1rem 0;
            font-style: italic;
            color: #334155;
            margin: 1.4rem 0;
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
                java: 'java', cpp: 'cpp', csharp: 'cs', go: 'go', rust: 'rs', dart: 'dart', yaml: 'yml'
            };
            const LABEL_MAP = {
                python: 'Python', javascript: 'JavaScript', typescript: 'TypeScript', php: 'PHP',
                html: 'HTML', xml: 'HTML', css: 'CSS', sql: 'SQL', bash: 'Bash', shell: 'Shell',
                json: 'JSON', java: 'Java', cpp: 'C++', csharp: 'C#', go: 'Go', rust: 'Rust',
                dart: 'Dart', yaml: 'YAML'
            };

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
                    const detectedLang = langMatch ? langMatch[1].toLowerCase() : 'auto';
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

                    if (window.hljs && typeof window.hljs.highlightElement === 'function') {
                        window.hljs.highlightElement(codeEl);
                        const hljsResult = codeEl.result?.language || codeEl.className.match(/language-([a-z0-9_+-]+)/i)?.[1];
                        if (hljsResult && (card.dataset.codeLang === 'auto' || !card.dataset.codeLang)) {
                            const norm = hljsResult.toLowerCase();
                            card.dataset.codeLang = norm;
                            const lbl = card.querySelector('.hub-code-lang-label');
                            if (lbl) lbl.textContent = LABEL_MAP[norm] || (norm.charAt(0).toUpperCase() + norm.slice(1));
                        }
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

            const boot = () => {
                highlightAllCodeCards();
                initScrollAutoplayVideos();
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
