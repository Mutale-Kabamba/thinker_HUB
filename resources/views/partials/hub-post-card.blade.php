@php
    $spotlightSlot = $spotlightSlot ?? null;
    $openVideoDirect = (bool) ($openVideoDirect ?? false);
@endphp

@if ($post->type === 'video')
    {{-- 1. Video Tutorial Card --}}
    <article class="group bg-white rounded-3xl p-5 border border-slate-200/85 hover:border-rose-300 transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">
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
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 via-slate-900/20 to-transparent flex items-center justify-center">
                        <div class="w-12 h-12 rounded-full bg-rose-600/95 text-white flex items-center justify-center group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-play text-base ml-0.5"></i>
                        </div>
                    </div>
                    <span class="absolute top-3 left-3 bg-rose-600 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">
                        Video Tutorial
                    </span>
                    <span class="absolute top-3 right-3 bg-white/95 text-slate-800 text-[10px] font-bold px-2.5 py-1 rounded-full">
                        YouTube
                    </span>
            @if ($openVideoDirect)
                </div>
            @else
                </a>
            @endif

            <div class="pt-4">
                <div class="flex items-center justify-between gap-2 text-[11px] font-semibold mb-2">
                    <span class="text-rose-700 font-bold truncate">
                        {{ $spotlightSlot ?: $post->category }}
                    </span>
                    <span class="text-slate-400 shrink-0">{{ $post->created_at->format('M j, Y') }}</span>
                </div>

                <h3 class="text-[17px] font-bold text-slate-900 group-hover:text-rose-600 transition-colors leading-[1.35] min-h-[2.95rem] line-clamp-2">
                    <a href="{{ route('hub.show', $post->slug) }}">{{ $post->title }}</a>
                </h3>

                @if ($post->excerpt)
                    <p class="mt-2 text-[13px] text-slate-600 leading-relaxed line-clamp-2 min-h-[2.6rem]">
                        {{ $post->excerpt }}
                    </p>
                @endif
            </div>
        </div>

        <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between gap-3">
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
    {{-- 2. Tips & Tricks Card --}}
    <article class="group bg-white rounded-3xl p-5 border border-slate-200/85 hover:border-teal-300 transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">
        <div>
            <a href="{{ route('hub.show', $post->slug) }}" class="relative block h-44 sm:h-48 overflow-hidden rounded-2xl bg-teal-950">
                <img
                    src="{{ $post->card_image_url }}"
                    alt="{{ $post->title }}"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/35 via-transparent to-transparent"></div>

                <span class="absolute top-3 left-3 bg-teal-800 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">
                    Tip &amp; Trick
                </span>

                @if ($post->code_snippet)
                    <span class="absolute top-3 right-3 bg-slate-900/90 text-teal-300 text-[10px] font-bold px-2.5 py-1 rounded-full">
                        <i class="fa-solid fa-code mr-1"></i> Includes Code
                    </span>
                @elseif ($post->pro_tip)
                    <span class="absolute top-3 right-3 bg-amber-400 text-slate-950 text-[10px] font-extrabold px-2.5 py-1 rounded-full">
                        <i class="fa-solid fa-lightbulb mr-1"></i> Pro Tip
                    </span>
                @else
                    <span class="absolute top-3 right-3 bg-white/95 text-teal-900 text-[10px] font-bold px-2.5 py-1 rounded-full">
                        {{ $post->category }}
                    </span>
                @endif
            </a>

            <div class="pt-4">
                <div class="flex items-center justify-between gap-2 text-[11px] font-semibold mb-2">
                    <span class="text-teal-700 font-bold truncate">
                        {{ $spotlightSlot ?: $post->category }}
                    </span>
                    <span class="text-slate-400 shrink-0">{{ $post->created_at->format('M j, Y') }}</span>
                </div>

                <h3 class="text-[17px] font-bold text-slate-900 group-hover:text-teal-700 transition-colors leading-[1.35] min-h-[2.95rem] line-clamp-2">
                    <a href="{{ route('hub.show', $post->slug) }}">{{ $post->title }}</a>
                </h3>

                @if ($post->excerpt)
                    <p class="mt-2 text-[13px] text-slate-600 leading-relaxed line-clamp-2">
                        {{ $post->excerpt }}
                    </p>
                @endif

                @if ($post->code_snippet)
                    <div class="mt-3 rounded-xl bg-slate-900 px-3 py-2 text-slate-200 text-[11px] font-mono border border-slate-800">
                        <pre class="line-clamp-1 overflow-hidden"><code>{{ $post->code_snippet }}</code></pre>
                    </div>
                @elseif ($post->pro_tip)
                    <p class="mt-3 rounded-xl bg-amber-50 border border-amber-200/80 px-3 py-2 text-[12px] text-amber-950 line-clamp-1">
                        <strong class="font-bold">Pro Tip:</strong> {{ $post->pro_tip }}
                    </p>
                @endif
            </div>
        </div>

        <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between gap-3">
            <span class="text-xs text-slate-500 font-medium truncate">
                {{ $post->author?->name ?: 'Researcher' }}
            </span>
            <a
                href="{{ route('hub.show', $post->slug) }}"
                class="inline-flex items-center justify-center rounded-full bg-teal-800 px-4 py-1.5 text-xs font-bold text-white hover:bg-teal-900 transition-colors shrink-0"
            >
                View Tip <i class="fa-solid fa-arrow-right text-[10px] ml-1.5"></i>
            </a>
        </div>
    </article>

@elseif ($post->type === 'opportunity')
    {{-- 3. Job / Opportunity Card --}}
    @php
        $appMode = $post->effectiveApplicationMode();
        $isExternalApply = $appMode === 'external_link' && ! empty($post->opportunity_link);
        $isClosed = $post->isOpportunityExpired();
    @endphp
    <article class="group bg-white rounded-3xl p-5 border border-slate-200/85 hover:border-emerald-400 transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">
        <div>
            <a href="{{ route('hub.show', $post->slug) }}" class="relative block h-44 sm:h-48 overflow-hidden rounded-2xl bg-emerald-950">
                <img
                    src="{{ $post->card_image_url }}"
                    alt="{{ $post->title }}"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/35 via-transparent to-transparent"></div>

                <span class="absolute top-3 left-3 bg-emerald-700 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">
                    {{ $post->extra['opportunity_type'] ?? 'Job Opening' }}
                </span>

                @if ($post->opportunity_deadline)
                    @if ($isClosed)
                        <span class="absolute top-3 right-3 bg-slate-900/90 text-slate-200 text-[10px] font-bold px-2.5 py-1 rounded-full">
                            Closed
                        </span>
                    @else
                        <span class="absolute top-3 right-3 bg-white/95 text-emerald-900 text-[10px] font-extrabold px-2.5 py-1 rounded-full">
                            Due {{ $post->opportunity_deadline->format('M j') }}
                        </span>
                    @endif
                @else
                    <span class="absolute top-3 right-3 bg-white/95 text-emerald-800 text-[10px] font-extrabold px-2.5 py-1 rounded-full">
                        Open Now
                    </span>
                @endif
            </a>

            <div class="pt-4">
                <div class="flex items-center justify-between gap-2 text-[11px] font-semibold mb-2">
                    <span class="text-emerald-700 font-bold truncate">
                        {{ $post->extra['provider'] ?? ($post->author->name ?? 'Thinker HUB') }}
                    </span>
                    <span class="text-slate-400 shrink-0">
                        {{ $spotlightSlot ?: ($post->extra['work_mode'] ?? $post->category) }}
                    </span>
                </div>

                <h3 class="text-[17px] font-bold text-slate-900 group-hover:text-emerald-700 transition-colors leading-[1.35] min-h-[2.95rem] line-clamp-2">
                    <a href="{{ route('hub.show', $post->slug) }}">{{ $post->title }}</a>
                </h3>

                <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                    <div class="bg-slate-50 px-2.5 py-2 rounded-xl border border-slate-200/70 flex items-center gap-1.5 min-w-0">
                        <i class="fa-solid fa-location-dot text-emerald-600 shrink-0 text-[11px]"></i>
                        <span class="font-semibold text-slate-700 truncate">
                            {{ $post->extra['location'] ?? ($post->extra['work_mode'] ?? 'Remote') }}
                        </span>
                    </div>
                    <div class="bg-slate-50 px-2.5 py-2 rounded-xl border border-slate-200/70 flex items-center gap-1.5 min-w-0">
                        <i class="fa-solid fa-coins text-amber-500 shrink-0 text-[11px]"></i>
                        <span class="font-semibold text-slate-700 truncate">
                            {{ $post->extra['compensation'] ?? 'Competitive' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between gap-3">
            <span class="text-xs text-slate-400 font-medium truncate">
                {{ $post->created_at->diffForHumans() }}
            </span>

            @if ($isExternalApply)
                <a
                    href="{{ $post->opportunity_link }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 rounded-full bg-emerald-700 px-4 py-1.5 text-xs font-bold text-white hover:bg-emerald-800 transition-colors shrink-0"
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
    {{-- 4. Article / Short Blog Card --}}
    <article class="group bg-white rounded-3xl p-5 border border-slate-200/85 hover:border-[#4c1d95] transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">
        <div>
            <a href="{{ route('hub.show', $post->slug) }}" class="relative block h-44 sm:h-48 overflow-hidden rounded-2xl bg-[#2e1065]">
                <img
                    src="{{ $post->card_image_url }}"
                    alt="{{ $post->title }}"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/35 via-transparent to-transparent"></div>

                <span class="absolute top-3 left-3 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full" style="background-color: #3b0764;">
                    Article
                </span>

                <span class="absolute top-3 right-3 bg-white/95 text-slate-900 text-[10px] font-bold px-2.5 py-1 rounded-full">
                    {{ $post->reading_time }} min read
                </span>
            </a>

            <div class="pt-4">
                <div class="flex items-center justify-between gap-2 text-[11px] font-semibold mb-2">
                    <span class="font-bold truncate" style="color: #4c1d95;">
                        {{ $spotlightSlot ?: $post->category }}
                    </span>
                    <span class="text-slate-400 shrink-0">{{ $post->created_at->format('M j, Y') }}</span>
                </div>

                <h3 class="text-[17px] font-bold text-slate-900 group-hover:text-[#3b0764] transition-colors leading-[1.35] min-h-[2.95rem] line-clamp-2">
                    <a href="{{ route('hub.show', $post->slug) }}">{{ $post->title }}</a>
                </h3>

                @php
                    $summaryText = $post->excerpt ?: Str::limit(trim(strip_tags((string) $post->content)), 135);
                @endphp
                @if ($summaryText !== '')
                    <p class="mt-2 text-[13px] text-slate-600 leading-relaxed line-clamp-2 min-h-[2.6rem]">
                        {{ $summaryText }}
                    </p>
                @endif
            </div>
        </div>

        <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 min-w-0">
                <div class="w-7 h-7 rounded-full font-bold text-xs flex items-center justify-center shrink-0" style="background-color: #f3e8ff; color: #3b0764;">
                    {{ strtoupper(substr($post->author->name ?? 'T', 0, 1)) }}
                </div>
                <span class="text-xs font-semibold text-slate-700 truncate">
                    {{ $post->author->name ?? 'Thinker HUB' }}
                </span>
            </div>

            <a
                href="{{ route('hub.show', $post->slug) }}"
                class="inline-flex items-center gap-1 rounded-full px-4 py-1.5 text-xs font-bold text-white transition hover:opacity-90 shrink-0"
                style="background-color: #3b0764;"
            >
                Read Article <i class="fa-solid fa-arrow-right text-[10px] ml-0.5"></i>
            </a>
        </div>
    </article>
@endif
