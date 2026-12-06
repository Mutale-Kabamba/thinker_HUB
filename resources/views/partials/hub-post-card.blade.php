@php
    $spotlightSlot = $spotlightSlot ?? null;
    $openVideoDirect = (bool) ($openVideoDirect ?? false);
@endphp

@if ($post->type === 'video')
    {{-- 1. Video Tutorial Card --}}
    <article class="group bg-white rounded-3xl p-4 border border-rose-100/90 hover:border-rose-300 transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">
        <div>
            @if ($openVideoDirect)
                <div class="relative h-44 sm:h-48 overflow-hidden rounded-2xl bg-slate-900 cursor-pointer" wire:click="openVideoModal({{ $post->id }})">
            @else
                <a href="{{ route('hub.show', $post->slug) }}" class="relative block h-44 sm:h-48 overflow-hidden rounded-2xl bg-slate-900">
            @endif
                    <img
                        src="{{ $post->card_image_url }}"
                        alt="{{ $post->title }}"
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-900/25 to-transparent group-hover:from-slate-950/60 transition-colors flex items-center justify-center">
                        <div class="w-12 h-12 rounded-full bg-rose-600/95 text-white flex items-center justify-center group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-play text-base ml-0.5"></i>
                        </div>
                    </div>
                    <span class="absolute top-2.5 left-2.5 bg-rose-600 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">
                        <i class="fa-solid fa-video mr-1"></i> Video Tutorial
                    </span>
                    <span class="absolute top-2.5 right-2.5 bg-slate-900/85 text-white text-[10px] font-bold px-2.5 py-1 rounded-full backdrop-blur-xs">
                        YouTube
                    </span>
                    @if ($post->media->isNotEmpty())
                        <span class="absolute bottom-2.5 left-2.5 bg-white/95 text-slate-800 text-[10px] font-bold px-2.5 py-0.5 rounded-lg flex items-center gap-1">
                            <i class="fa-solid fa-paperclip text-rose-600"></i> {{ $post->media->count() }} Attached
                        </span>
                    @endif
            @if ($openVideoDirect)
                </div>
            @else
                </a>
            @endif

            <div class="pt-3.5 px-1">
                <div class="flex items-center justify-between gap-2 text-[11px] font-semibold text-slate-500 mb-2">
                    <span class="inline-flex items-center gap-1.5 text-rose-700 bg-rose-50 px-2.5 py-0.5 rounded-full border border-rose-100 font-bold">
                        {{ $spotlightSlot ?: $post->category }}
                    </span>
                    <span>{{ $post->created_at->format('M j, Y') }}</span>
                </div>

                <h3 class="text-base sm:text-lg font-extrabold text-slate-900 group-hover:text-rose-600 transition-colors leading-snug cursor-pointer line-clamp-2">
                    <a href="{{ route('hub.show', $post->slug) }}">{{ $post->title }}</a>
                </h3>

                @if ($post->excerpt)
                    <p class="mt-2 text-xs text-slate-600 leading-relaxed line-clamp-2">{{ $post->excerpt }}</p>
                @endif
            </div>
        </div>

        <div class="mt-4 pt-3 px-1 border-t border-slate-100 flex items-center justify-between gap-2">
            <a
                href="{{ route('hub.show', $post->slug) }}"
                class="text-xs font-semibold text-slate-500 hover:text-rose-600 transition-colors"
            >
                View Details
            </a>
            @if ($openVideoDirect)
                <button
                    wire:click="openVideoModal({{ $post->id }})"
                    type="button"
                    class="inline-flex items-center justify-center gap-1.5 rounded-full bg-rose-600 px-4 py-1.5 text-xs font-bold text-white hover:bg-rose-700 transition-colors cursor-pointer"
                >
                    <i class="fa-solid fa-play text-[10px]"></i> Play Video
                </button>
            @else
                <a
                    href="{{ route('hub.show', $post->slug) }}"
                    class="inline-flex items-center justify-center gap-1.5 rounded-full bg-rose-600 px-4 py-1.5 text-xs font-bold text-white hover:bg-rose-700 transition-colors"
                >
                    <i class="fa-solid fa-play text-[10px]"></i> Watch Video
                </a>
            @endif
        </div>
    </article>

@elseif ($post->type === 'tip_trick')
    {{-- 2. Tips & Tricks Card (Practical quick-win & code/pro-tip layout) --}}
    <article class="group bg-white rounded-3xl p-4 border border-teal-100/90 hover:border-teal-300 transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">
        <div>
            {{-- Course-Card Style Image Frame --}}
            <a href="{{ route('hub.show', $post->slug) }}" class="relative block h-44 sm:h-48 overflow-hidden rounded-2xl bg-teal-950">
                <img
                    src="{{ $post->card_image_url }}"
                    alt="{{ $post->title }}"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-teal-950/75 via-teal-950/15 to-transparent"></div>

                <span class="absolute top-2.5 left-2.5 bg-teal-700 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">
                    <i class="fa-solid fa-bolt mr-1 text-amber-300"></i> Tip &amp; Trick
                </span>

                <span class="absolute top-2.5 right-2.5 bg-white/95 text-teal-900 text-[10px] font-bold px-2.5 py-1 rounded-full">
                    {{ $post->category }}
                </span>

                {{-- Bottom Format Indicator inside Thumbnail --}}
                <div class="absolute bottom-2.5 left-2.5 right-2.5 flex items-center justify-between gap-2">
                    @if ($post->code_snippet)
                        <span class="inline-flex items-center gap-1.5 bg-slate-950/90 text-teal-300 text-[10px] font-bold px-2.5 py-1 rounded-lg backdrop-blur-xs">
                            <i class="fa-solid fa-code"></i> Includes Code
                        </span>
                    @elseif ($post->pro_tip)
                        <span class="inline-flex items-center gap-1.5 bg-amber-400 text-slate-950 text-[10px] font-extrabold px-2.5 py-1 rounded-lg">
                            <i class="fa-solid fa-lightbulb"></i> Pro Hack
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 bg-teal-900/90 text-teal-100 text-[10px] font-bold px-2.5 py-1 rounded-lg backdrop-blur-xs">
                            <i class="fa-solid fa-wand-magic-sparkles"></i> Quick Insight
                        </span>
                    @endif

                    @if ($post->media->isNotEmpty())
                        <span class="bg-white/95 text-teal-900 text-[10px] font-bold px-2 py-1 rounded-lg flex items-center gap-1">
                            <i class="fa-solid fa-paperclip"></i> {{ $post->media->count() }}
                        </span>
                    @endif
                </div>
            </a>

            {{-- Body Content --}}
            <div class="pt-3.5 px-1">
                <div class="flex items-center justify-between gap-2 text-[11px] font-semibold text-slate-500 mb-1.5">
                    <span class="inline-flex items-center gap-1 text-teal-700 font-bold">
                        <i class="fa-solid fa-circle-nodes text-[10px]"></i> {{ $spotlightSlot ?: 'Practical Guide' }}
                    </span>
                    <span>{{ $post->created_at->format('M j, Y') }}</span>
                </div>

                <h3 class="text-base sm:text-[17px] font-extrabold text-slate-900 group-hover:text-teal-700 transition-colors leading-snug line-clamp-2">
                    <a href="{{ route('hub.show', $post->slug) }}">{{ $post->title }}</a>
                </h3>

                @if ($post->excerpt)
                    <p class="mt-2 text-xs text-slate-600 leading-relaxed line-clamp-2">
                        {{ $post->excerpt }}
                    </p>
                @endif

                @if ($post->code_snippet)
                    <div class="mt-3 rounded-xl bg-slate-900 px-3 py-2 text-slate-100 text-[11px] font-mono border border-slate-800">
                        <div class="flex items-center gap-1.5 text-[10px] text-teal-300 font-sans font-semibold mb-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-teal-400"></span>
                            Code Preview
                        </div>
                        <pre class="line-clamp-2 overflow-hidden text-slate-200"><code>{{ $post->code_snippet }}</code></pre>
                    </div>
                @elseif ($post->pro_tip)
                    <div class="mt-3 rounded-r-xl border-l-4 border-amber-400 bg-amber-50/80 px-3 py-2 text-amber-950 text-xs flex items-start gap-2">
                        <i class="fa-solid fa-lightbulb text-amber-500 mt-0.5 text-xs shrink-0"></i>
                        <p class="leading-snug line-clamp-2">
                            <strong class="font-bold">Pro Tip:</strong> {{ $post->pro_tip }}
                        </p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Card Footer --}}
        <div class="mt-4 pt-3 px-1 border-t border-teal-50 flex items-center justify-between gap-2">
            <span class="text-xs text-slate-500 font-medium truncate">
                By {{ $post->author?->name ?: 'Researcher' }}
            </span>
            <a
                href="{{ route('hub.show', $post->slug) }}"
                class="inline-flex items-center justify-center rounded-full bg-teal-700 px-4 py-1.5 text-xs font-bold text-white hover:bg-teal-800 transition-colors shrink-0"
            >
                View Tip <i class="fa-solid fa-arrow-right text-[10px] ml-1.5"></i>
            </a>
        </div>
    </article>

@elseif ($post->type === 'opportunity')
    {{-- 3. Job / Opportunity Card (Career & employer metadata layout) --}}
    @php
        $appMode = $post->effectiveApplicationMode();
        $isExternalApply = $appMode === 'external_link' && ! empty($post->opportunity_link);
        $isClosed = $post->isOpportunityExpired();
    @endphp
    <article class="group bg-white rounded-3xl p-4 border border-emerald-200/80 hover:border-emerald-400 transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">
        <div>
            {{-- Course-Card Style Image Frame --}}
            <a href="{{ route('hub.show', $post->slug) }}" class="relative block h-44 sm:h-48 overflow-hidden rounded-2xl bg-emerald-950">
                <img
                    src="{{ $post->card_image_url }}"
                    alt="{{ $post->title }}"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/85 via-slate-900/20 to-transparent"></div>

                <span class="absolute top-2.5 left-2.5 bg-emerald-700 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">
                    <i class="fa-solid fa-briefcase mr-1"></i> {{ $post->extra['opportunity_type'] ?? 'Job Opening' }}
                </span>

                @if ($post->opportunity_deadline)
                    @if ($isClosed)
                        <span class="absolute top-2.5 right-2.5 bg-slate-900/90 text-slate-200 text-[10px] font-bold px-2.5 py-1 rounded-full">
                            Closed
                        </span>
                    @else
                        <span class="absolute top-2.5 right-2.5 bg-amber-400 text-slate-950 text-[10px] font-extrabold px-2.5 py-1 rounded-full flex items-center gap-1">
                            <i class="fa-regular fa-clock text-[10px]"></i> Due {{ $post->opportunity_deadline->format('M j') }}
                        </span>
                    @endif
                @else
                    <span class="absolute top-2.5 right-2.5 bg-white/95 text-emerald-800 text-[10px] font-extrabold px-2.5 py-1 rounded-full">
                        Open Now
                    </span>
                @endif

                {{-- Bottom Employer & Work Mode Strip inside Image --}}
                <div class="absolute bottom-2.5 left-2.5 right-2.5 flex items-center justify-between gap-2">
                    <span class="bg-white/95 text-slate-900 text-[11px] font-extrabold px-2.5 py-1 rounded-lg truncate max-w-[68%] flex items-center gap-1.5">
                        <i class="fa-solid fa-building text-emerald-600 text-[10px] shrink-0"></i>
                        <span class="truncate">{{ $post->extra['provider'] ?? ($post->author->name ?? 'Thinker HUB') }}</span>
                    </span>
                    @if (!empty($post->extra['work_mode']))
                        <span class="bg-emerald-950/90 text-emerald-100 text-[10px] font-bold px-2.5 py-1 rounded-lg backdrop-blur-xs shrink-0">
                            {{ $post->extra['work_mode'] }}
                        </span>
                    @endif
                </div>
            </a>

            {{-- Body Content --}}
            <div class="pt-3.5 px-1">
                @if ($spotlightSlot)
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 mb-1">
                        {{ $spotlightSlot }}
                    </p>
                @endif

                <h3 class="text-base sm:text-[17px] font-extrabold text-slate-900 group-hover:text-emerald-700 transition-colors leading-snug line-clamp-2">
                    <a href="{{ route('hub.show', $post->slug) }}">{{ $post->title }}</a>
                </h3>

                {{-- Career Spec Strip --}}
                <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                    <div class="bg-emerald-50/60 px-2.5 py-2 rounded-xl border border-emerald-100 flex items-center gap-1.5 min-w-0">
                        <i class="fa-solid fa-location-dot text-emerald-600 shrink-0"></i>
                        <span class="font-semibold text-slate-700 truncate">
                            {{ $post->extra['location'] ?? ($post->extra['work_mode'] ?? 'Remote') }}
                        </span>
                    </div>
                    <div class="bg-emerald-50/60 px-2.5 py-2 rounded-xl border border-emerald-100 flex items-center gap-1.5 min-w-0">
                        <i class="fa-solid fa-coins text-amber-500 shrink-0"></i>
                        <span class="font-semibold text-slate-700 truncate">
                            {{ $post->extra['compensation'] ?? 'Competitive' }}
                        </span>
                    </div>
                </div>

                @if (!empty($post->extra['requirements']) && is_array($post->extra['requirements']))
                    <ul class="mt-3 space-y-1 text-xs text-slate-600">
                        @foreach (array_slice($post->extra['requirements'], 0, 2) as $req)
                            <li class="flex items-start gap-1.5 line-clamp-1">
                                <i class="fa-solid fa-circle-check text-emerald-600 text-[11px] mt-0.5 shrink-0"></i>
                                <span class="truncate">{{ $req }}</span>
                            </li>
                        @endforeach
                    </ul>
                @elseif ($post->excerpt)
                    <p class="mt-3 text-xs text-slate-600 leading-relaxed line-clamp-2">
                        {{ $post->excerpt }}
                    </p>
                @endif
            </div>
        </div>

        <div class="mt-4 pt-3 px-1 border-t border-emerald-50 flex items-center justify-between gap-2">
            @if ($post->media->isNotEmpty())
                <span class="text-[11px] text-emerald-700 font-semibold flex items-center gap-1">
                    <i class="fa-solid fa-paperclip"></i> Spec Doc
                </span>
            @else
                <span class="text-xs text-slate-400 font-medium">
                    {{ $post->created_at->diffForHumans() }}
                </span>
            @endif

            @if ($isExternalApply)
                <a
                    href="{{ $post->opportunity_link }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 rounded-full bg-emerald-600 px-4 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 transition-colors shrink-0"
                >
                    Apply Now <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                </a>
            @else
                <a
                    href="{{ route('hub.show', $post->slug) }}"
                    class="inline-flex items-center gap-1.5 rounded-full bg-emerald-700 px-4 py-1.5 text-xs font-bold text-white hover:bg-emerald-800 transition-colors shrink-0"
                >
                    View &amp; Apply <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            @endif
        </div>
    </article>

@else
    {{-- 4. Article / Short Blog Card (Editorial layout with cover image, NO Key Takeaway box) --}}
    <article class="group bg-white rounded-3xl p-4 border border-indigo-100/90 hover:border-indigo-300 transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">
        <div>
            {{-- Course-Card Style Image Frame --}}
            <a href="{{ route('hub.show', $post->slug) }}" class="relative block h-44 sm:h-48 overflow-hidden rounded-2xl bg-indigo-50">
                <img
                    src="{{ $post->card_image_url }}"
                    alt="{{ $post->title }}"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-indigo-950/75 via-indigo-950/15 to-transparent"></div>

                <span class="absolute top-2.5 left-2.5 bg-indigo-700 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">
                    <i class="fa-solid fa-newspaper mr-1"></i> Article
                </span>

                <span class="absolute top-2.5 right-2.5 bg-white/95 text-indigo-900 text-[10px] font-bold px-2.5 py-1 rounded-full flex items-center gap-1">
                    <i class="fa-regular fa-clock text-[10px] text-indigo-600"></i> {{ $post->reading_time }} min read
                </span>

                <div class="absolute bottom-2.5 left-2.5 right-2.5 flex items-center justify-between gap-2">
                    <span class="bg-slate-950/80 text-white text-[10px] font-bold px-2.5 py-1 rounded-lg backdrop-blur-xs">
                        {{ $post->category }}
                    </span>
                    @if ($post->media->isNotEmpty())
                        <span class="bg-white/95 text-indigo-900 text-[10px] font-bold px-2 py-1 rounded-lg flex items-center gap-1">
                            <i class="fa-solid fa-paperclip text-indigo-600"></i> {{ $post->media->count() }}
                        </span>
                    @endif
                </div>
            </a>

            {{-- Editorial Body --}}
            <div class="pt-3.5 px-1">
                <div class="flex items-center justify-between gap-2 text-[11px] font-semibold text-slate-400 mb-1.5">
                    <span class="text-indigo-700 font-bold uppercase tracking-wider text-[10px]">
                        {{ $spotlightSlot ? $spotlightSlot . ' · ' : '' }}{{ $post->created_at->format('M j, Y') }}
                    </span>
                    @if (($post->ratings_count ?? 0) > 0)
                        <span class="inline-flex items-center gap-1 text-amber-600 font-bold">
                            <i class="fa-solid fa-star text-[10px]"></i>
                            {{ number_format((float) $post->ratings_avg_rating, 1) }}
                        </span>
                    @elseif (($post->reactions_count ?? 0) > 0)
                        <span class="inline-flex items-center gap-1 text-indigo-600 font-bold">
                            <i class="fa-solid fa-heart text-[10px]"></i>
                            {{ $post->reactions_count }}
                        </span>
                    @endif
                </div>

                <h3 class="text-lg sm:text-[19px] font-bold text-slate-900 group-hover:text-indigo-700 transition-colors leading-snug line-clamp-2">
                    <a href="{{ route('hub.show', $post->slug) }}">{{ $post->title }}</a>
                </h3>

                @php
                    $summaryText = $post->excerpt ?: Str::limit(trim(strip_tags((string) $post->content)), 135);
                @endphp
                @if ($summaryText !== '')
                    <p class="mt-2 text-xs text-slate-600 leading-relaxed line-clamp-3">
                        {{ $summaryText }}
                    </p>
                @endif
            </div>
        </div>

        {{-- Editorial Author & Action Footer --}}
        <div class="mt-4 pt-3 px-1 border-t border-indigo-50 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <div class="w-7 h-7 rounded-full bg-indigo-100 text-indigo-800 font-bold text-xs flex items-center justify-center shrink-0">
                    {{ strtoupper(substr($post->author->name ?? 'T', 0, 1)) }}
                </div>
                <span class="text-xs font-semibold text-slate-700 truncate">
                    {{ $post->author->name ?? 'Thinker HUB' }}
                </span>
            </div>

            <a
                href="{{ route('hub.show', $post->slug) }}"
                class="inline-flex items-center gap-1 rounded-full bg-indigo-900 px-4 py-1.5 text-xs font-bold text-white transition hover:bg-indigo-950 shrink-0"
            >
                Read Article <i class="fa-solid fa-arrow-right text-[10px] ml-0.5"></i>
            </a>
        </div>
    </article>
@endif
