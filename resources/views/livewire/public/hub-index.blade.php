<div class="public-layout hub-public bg-white text-slate-900 font-sans antialiased min-h-screen">
    @include('partials.public-header')

    <main class="overflow-x-clip">
        {{-- Full-Bleed Hero & Search Header --}}
        <section class="w-full py-10 sm:py-14 border-b border-purple-100 text-center" style="background: radial-gradient(760px 280px at 50% 0%, rgba(124, 58, 237, 0.10), transparent 65%), radial-gradient(480px 220px at 85% 30%, rgba(16, 185, 129, 0.08), transparent 70%), radial-gradient(420px 220px at 15% 35%, rgba(249, 115, 22, 0.07), transparent 70%), #ffffff;">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <span class="inline-flex items-center gap-2 rounded-full border border-orange-200 bg-orange-50 px-3.5 py-1 text-[11px] font-extrabold uppercase tracking-[0.18em] text-orange-700">
                    <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                    Knowledge &amp; Opportunities Hub
                </span>

                <h1 class="mt-3.5 text-3xl font-extrabold text-slate-900 sm:text-5xl leading-tight">
                    Tips, Insights &amp; <span style="color: #7c3aed;">Opportunities</span>
                </h1>
                <p class="mx-auto mt-3.5 max-w-2xl text-slate-600 text-xs sm:text-sm leading-relaxed">
                    Discover practical tech tips, career opportunities, short articles, and curated video tutorials from our mentors.
                </p>

                {{-- Modern Tinted Search & Action Dock --}}
                <div class="mx-auto mt-7 max-w-3xl rounded-3xl border border-purple-200/80 bg-[#f9f8fe] p-3.5 sm:p-4">
                    <div class="relative flex items-center">
                        <span class="pointer-events-none absolute left-4 text-purple-500">
                            <i class="fa-solid fa-magnifying-glass text-sm"></i>
                        </span>
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Search by keywords, job role, tech stack, or topic..."
                            class="w-full rounded-2xl bg-white text-slate-900 placeholder-slate-400 pl-10 pr-10 py-3 border border-purple-200 focus:border-purple-500 focus:outline-none text-sm font-medium transition-colors duration-200"
                        >
                        @if ($search !== '')
                            <button
                                wire:click="resetSearch"
                                type="button"
                                class="absolute right-3.5 text-slate-400 hover:text-slate-700 transition-colors p-1 cursor-pointer"
                                title="Clear search"
                            >
                                <i class="fa-solid fa-circle-xmark text-base"></i>
                            </button>
                        @endif
                    </div>

                    {{-- Action Buttons Row --}}
                    <div class="mt-3 flex flex-wrap items-center justify-center gap-2.5">
                        <button
                            wire:click="openTrackModal"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-full border border-emerald-300 bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-emerald-700 transition cursor-pointer"
                        >
                            <i class="fa-solid fa-magnifying-glass-chart"></i> Track Application
                        </button>

                        @auth
                            <button
                                wire:click="openSubmitModal"
                                type="button"
                                class="et-btn-orange inline-flex items-center gap-2 px-6 py-2.5 text-xs font-bold cursor-pointer"
                            >
                                <i class="fa-solid fa-plus"></i> Submit Resource / Opportunity
                            </button>
                        @else
                            <button
                                wire:click="openRegisterModal"
                                type="button"
                                class="et-btn-orange inline-flex items-center gap-2 px-6 py-2.5 text-xs font-bold cursor-pointer"
                            >
                                <i class="fa-solid fa-user-plus"></i> Register to Submit (Blogger / Researcher / Employer)
                            </button>
                        @endauth
                    </div>
                </div>

                {{-- Notice Banner --}}
                @if ($submitNoticeMessage)
                    <div class="mx-auto mt-6 max-w-xl p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-emerald-800 text-xs font-semibold flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                            <span>{{ $submitNoticeMessage }}</span>
                        </div>
                        <button wire:click="$set('submitNoticeMessage', null)" type="button" class="text-emerald-600 hover:text-emerald-900">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                @endif
            </div>
        </section>

        {{-- Filters Section --}}
        <section class="border-b border-slate-200/80 bg-white/95 backdrop-blur-md sticky top-[57px] z-30">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-3 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                {{-- Type Filter Pills --}}
                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-1 md:pb-0">
                    <button
                        wire:click="selectType('all')"
                        type="button"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 flex items-center gap-1.5 cursor-pointer {{ $type === 'all' ? 'bg-[#7c3aed] text-white shadow-2xs' : 'bg-slate-100/90 text-slate-700 hover:bg-slate-200' }}"
                    >
                        <i class="fa-solid fa-border-all text-[11px]"></i> All
                    </button>
                    <button
                        wire:click="selectType('video')"
                        type="button"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 flex items-center gap-1.5 cursor-pointer {{ $type === 'video' ? 'bg-rose-600 text-white shadow-2xs' : 'bg-slate-100/90 text-slate-700 hover:bg-rose-50 hover:text-rose-700' }}"
                    >
                        <i class="fa-solid fa-video text-[11px]"></i> Videos
                    </button>
                    <button
                        wire:click="selectType('tip_trick')"
                        type="button"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 flex items-center gap-1.5 cursor-pointer {{ $type === 'tip_trick' ? 'bg-teal-700 text-white shadow-2xs' : 'bg-slate-100/90 text-slate-700 hover:bg-teal-50 hover:text-teal-700' }}"
                    >
                        <i class="fa-solid fa-wand-magic-sparkles text-[11px]"></i> Tips &amp; Tricks
                    </button>
                    <button
                        wire:click="selectType('blog')"
                        type="button"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 flex items-center gap-1.5 cursor-pointer {{ $type === 'blog' ? 'bg-indigo-700 text-white shadow-2xs' : 'bg-slate-100/90 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700' }}"
                    >
                        <i class="fa-solid fa-newspaper text-[11px]"></i> Short Blogs
                    </button>
                    <button
                        wire:click="selectType('opportunity')"
                        type="button"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 flex items-center gap-1.5 cursor-pointer {{ $type === 'opportunity' ? 'bg-emerald-700 text-white shadow-2xs' : 'bg-slate-100/90 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700' }}"
                    >
                        <i class="fa-solid fa-briefcase text-[11px]"></i> Opportunities
                    </button>
                </div>

                {{-- Category Filter & Reset --}}
                <div class="flex items-center gap-3 shrink-0">
                    <select
                        wire:model.live="category"
                        class="rounded-full bg-slate-100 border border-slate-200 px-3.5 py-1.5 text-xs font-bold text-slate-700 focus:ring-2 focus:ring-teal-500 cursor-pointer"
                    >
                        <option value="all">All Categories</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>

                    @if ($search !== '' || $type !== 'all' || $category !== 'all')
                        <button
                            wire:click="resetFilters"
                            type="button"
                            class="text-xs font-bold text-rose-600 hover:text-rose-700 underline underline-offset-2 flex items-center gap-1 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-rotate-left"></i> Reset
                        </button>
                    @endif
                </div>
            </div>
        </section>

        {{-- Posts Listing Grid --}}
        <section class="py-10 lg:py-14">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

                {{-- Result Count Header --}}
                <div class="mb-6 flex items-center justify-between">
                    <p class="text-xs sm:text-sm font-semibold text-slate-500">
                        Showing <span class="font-bold text-slate-900">{{ $posts->total() }}</span> {{ Str::plural('resource', $posts->total()) }}
                        @if ($type !== 'all')
                            for <span class="font-bold text-slate-900">{{ App\Models\HubPost::TYPES[$type] ?? ucfirst($type) }}</span>
                        @endif
                        @if ($category !== 'all')
                            in <span class="font-bold text-[#7c3aed]">{{ $category }}</span>
                        @endif
                    </p>
                </div>

                @if ($posts->count() > 0)
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($posts as $post)
                            @if ($post->type === 'video')
                                {{-- 1. Video Tutorial Card --}}
                                <article class="group bg-white rounded-3xl p-4 border border-rose-100/90 hover:border-rose-300 shadow-xs hover:shadow-md transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">
                                    <div>
                                        <div class="relative h-44 sm:h-48 overflow-hidden rounded-2xl bg-slate-900 cursor-pointer" wire:click="openVideoModal({{ $post->id }})">
                                            <img
                                                src="{{ $post->card_image_url }}"
                                                alt="{{ $post->title }}"
                                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                            >
                                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-900/25 to-transparent group-hover:from-slate-950/60 transition-colors flex items-center justify-center">
                                                <div class="w-12 h-12 rounded-full bg-rose-600/95 text-white flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                                                    <i class="fa-solid fa-play text-base ml-0.5"></i>
                                                </div>
                                            </div>
                                            <span class="absolute top-2.5 left-2.5 bg-rose-600 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full shadow-xs">
                                                <i class="fa-solid fa-video mr-1"></i> Video Tutorial
                                            </span>
                                            <span class="absolute top-2.5 right-2.5 bg-slate-900/85 text-white text-[10px] font-bold px-2.5 py-1 rounded-full backdrop-blur-xs">
                                                YouTube
                                            </span>
                                            @if ($post->media->isNotEmpty())
                                                <span class="absolute bottom-2.5 left-2.5 bg-white/95 text-slate-800 text-[10px] font-bold px-2.5 py-0.5 rounded-lg flex items-center gap-1 shadow-xs">
                                                    <i class="fa-solid fa-paperclip text-rose-600"></i> {{ $post->media->count() }} Attached
                                                </span>
                                            @endif
                                        </div>

                                        <div class="pt-3.5 px-1">
                                            <div class="flex items-center justify-between gap-2 text-[11px] font-semibold text-slate-500 mb-2">
                                                <span class="inline-flex items-center gap-1.5 text-rose-700 bg-rose-50 px-2.5 py-0.5 rounded-full border border-rose-100 font-bold">
                                                    {{ $post->category }}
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
                                        <button
                                            wire:click="openVideoModal({{ $post->id }})"
                                            type="button"
                                            class="inline-flex items-center justify-center gap-1.5 rounded-full bg-rose-600 px-4 py-1.5 text-xs font-bold text-white hover:bg-rose-700 transition-colors cursor-pointer"
                                        >
                                            <i class="fa-solid fa-play text-[10px]"></i> Play Video
                                        </button>
                                    </div>
                                </article>

                            @elseif ($post->type === 'tip_trick')
                                {{-- 2. Tips & Tricks Card (Practical quick-win & code/pro-tip layout) --}}
                                <article class="group bg-white rounded-3xl p-4 border border-teal-100/90 hover:border-teal-300 shadow-xs hover:shadow-md transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">
                                    <div>
                                        {{-- Course-Card Style Image Frame --}}
                                        <a href="{{ route('hub.show', $post->slug) }}" class="relative block h-44 sm:h-48 overflow-hidden rounded-2xl bg-teal-950">
                                            <img
                                                src="{{ $post->card_image_url }}"
                                                alt="{{ $post->title }}"
                                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                            >
                                            <div class="absolute inset-0 bg-gradient-to-t from-teal-950/75 via-teal-950/15 to-transparent"></div>

                                            <span class="absolute top-2.5 left-2.5 bg-teal-700 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full shadow-xs">
                                                <i class="fa-solid fa-bolt mr-1 text-amber-300"></i> Tip &amp; Trick
                                            </span>

                                            <span class="absolute top-2.5 right-2.5 bg-white/95 text-teal-900 text-[10px] font-bold px-2.5 py-1 rounded-full shadow-xs">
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
                                                    <i class="fa-solid fa-circle-nodes text-[10px]"></i> Practical Guide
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
                                <article class="group bg-white rounded-3xl p-4 border border-emerald-200/80 hover:border-emerald-400 shadow-xs hover:shadow-md transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">
                                    <div>
                                        {{-- Course-Card Style Image Frame --}}
                                        <a href="{{ route('hub.show', $post->slug) }}" class="relative block h-44 sm:h-48 overflow-hidden rounded-2xl bg-emerald-950">
                                            <img
                                                src="{{ $post->card_image_url }}"
                                                alt="{{ $post->title }}"
                                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                            >
                                            <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/85 via-slate-900/20 to-transparent"></div>

                                            <span class="absolute top-2.5 left-2.5 bg-emerald-700 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full shadow-xs">
                                                <i class="fa-solid fa-briefcase mr-1"></i> {{ $post->extra['opportunity_type'] ?? 'Job Opening' }}
                                            </span>

                                            @if ($post->opportunity_deadline)
                                                @if ($isClosed)
                                                    <span class="absolute top-2.5 right-2.5 bg-slate-900/90 text-slate-200 text-[10px] font-bold px-2.5 py-1 rounded-full">
                                                        Closed
                                                    </span>
                                                @else
                                                    <span class="absolute top-2.5 right-2.5 bg-amber-400 text-slate-950 text-[10px] font-extrabold px-2.5 py-1 rounded-full flex items-center gap-1 shadow-xs">
                                                        <i class="fa-regular fa-clock text-[10px]"></i> Due {{ $post->opportunity_deadline->format('M j') }}
                                                    </span>
                                                @endif
                                            @else
                                                <span class="absolute top-2.5 right-2.5 bg-white/95 text-emerald-800 text-[10px] font-extrabold px-2.5 py-1 rounded-full shadow-xs">
                                                    Open Now
                                                </span>
                                            @endif

                                            {{-- Bottom Employer & Work Mode Strip inside Image --}}
                                            <div class="absolute bottom-2.5 left-2.5 right-2.5 flex items-center justify-between gap-2">
                                                <span class="bg-white/95 text-slate-900 text-[11px] font-extrabold px-2.5 py-1 rounded-lg truncate max-w-[68%] shadow-xs flex items-center gap-1.5">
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
                                <article class="group bg-white rounded-3xl p-4 border border-indigo-100/90 hover:border-indigo-300 shadow-xs hover:shadow-md transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">
                                    <div>
                                        {{-- Course-Card Style Image Frame --}}
                                        <a href="{{ route('hub.show', $post->slug) }}" class="relative block h-44 sm:h-48 overflow-hidden rounded-2xl bg-indigo-50">
                                            <img
                                                src="{{ $post->card_image_url }}"
                                                alt="{{ $post->title }}"
                                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                            >
                                            <div class="absolute inset-0 bg-gradient-to-t from-indigo-950/75 via-indigo-950/15 to-transparent"></div>

                                            <span class="absolute top-2.5 left-2.5 bg-indigo-700 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full shadow-xs">
                                                <i class="fa-solid fa-newspaper mr-1"></i> Article
                                            </span>

                                            <span class="absolute top-2.5 right-2.5 bg-white/95 text-indigo-900 text-[10px] font-bold px-2.5 py-1 rounded-full flex items-center gap-1 shadow-xs">
                                                <i class="fa-regular fa-clock text-[10px] text-indigo-600"></i> {{ $post->reading_time }} min read
                                            </span>

                                            <div class="absolute bottom-2.5 left-2.5 right-2.5 flex items-center justify-between gap-2">
                                                <span class="bg-slate-950/80 text-white text-[10px] font-bold px-2.5 py-1 rounded-lg backdrop-blur-xs">
                                                    {{ $post->category }}
                                                </span>
                                                @if ($post->media->isNotEmpty())
                                                    <span class="bg-white/95 text-indigo-900 text-[10px] font-bold px-2 py-1 rounded-lg flex items-center gap-1 shadow-xs">
                                                        <i class="fa-solid fa-paperclip text-indigo-600"></i> {{ $post->media->count() }}
                                                    </span>
                                                @endif
                                            </div>
                                        </a>

                                        {{-- Editorial Body --}}
                                        <div class="pt-3.5 px-1">
                                            <div class="flex items-center justify-between gap-2 text-[11px] font-semibold text-slate-400 mb-1.5">
                                                <span class="text-indigo-700 font-bold uppercase tracking-wider text-[10px]">
                                                    {{ $post->created_at->format('M j, Y') }}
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
                        @endforeach
                    </div>

                    {{-- Pagination Links --}}
                    <div class="mt-12">
                        {{ $posts->links() }}
                    </div>

                @else
                    {{-- Empty State --}}
                    <div class="py-20 text-center border-2 border-dashed border-slate-200 rounded-[3rem] bg-white">
                        <div class="bg-teal-50 w-20 h-20 rounded-full flex items-center justify-center mx-auto border border-teal-200 mb-4">
                            <i class="fa-solid fa-folder-open text-teal-600 text-3xl"></i>
                        </div>
                        <h3 class="text-lg font-bold text-slate-900">No resources found</h3>
                        <p class="text-slate-500 text-sm mt-1 max-w-sm mx-auto">
                            We couldn't find any resources matching your selected search or filters.
                        </p>
                        <button
                            wire:click="resetFilters"
                            type="button"
                            class="mt-6 inline-flex items-center gap-2 rounded-full bg-[#7c3aed] px-6 py-2.5 text-xs font-bold text-white transition hover:bg-[#11443c]"
                        >
                            <i class="fa-solid fa-rotate-left"></i> Reset All Filters
                        </button>
                    </div>
                @endif

            </div>
        </section>
    </main>

    {{-- Dynamic Adaptive Submit Resource Modal with Media Attachment Support --}}
    @if ($showSubmitModal)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-md flex items-center justify-center p-4 sm:p-6"
            wire:click.self="closeSubmitModal"
            @keydown.escape.window="$wire.closeSubmitModal()"
        >
            <div class="bg-white w-full max-w-2xl rounded-[2.5rem] overflow-hidden relative max-h-[90vh] flex flex-col border border-slate-200">
                <div class="p-6 sm:p-8 bg-[#7c3aed] text-white relative shrink-0">
                    <button
                        wire:click="closeSubmitModal"
                        type="button"
                        class="absolute top-6 right-6 text-slate-300 hover:text-white bg-white/10 hover:bg-white/20 w-9 h-9 rounded-full flex items-center justify-center transition"
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                    <span class="bg-yellow-400 text-[#7c3aed] text-[10px] font-bold uppercase tracking-wider px-3 py-1 rounded-full">
                        Community Submission
                    </span>
                    <h2 class="text-2xl font-black text-white mt-2">Submit Resource or Opportunity</h2>
                    <p class="text-xs text-slate-300 mt-1">
                        @if (auth()->user()?->isAdmin())
                            Publish directly to the Knowledge &amp; Opportunities Hub.
                        @else
                            Submissions are reviewed by an Admin before going live.
                        @endif
                    </p>

                    {{-- Role-Based Dynamic Type Switcher Tabs --}}
                    <div class="mt-6 flex items-center gap-1.5 overflow-x-auto no-scrollbar bg-white/10 p-1.5 rounded-full border border-white/15">
                        @if (auth()->user()?->canSubmitType('tip_trick'))
                            <button
                                type="button"
                                wire:click="setSubmitType('tip_trick')"
                                class="px-4 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 {{ $submitType === 'tip_trick' ? 'bg-teal-500 text-white' : 'text-slate-200 hover:text-white' }}"
                            >
                                <i class="fa-solid fa-wand-magic-sparkles mr-1"></i> Tip / Trick (Researcher)
                            </button>
                        @endif

                        @if (auth()->user()?->canSubmitType('blog'))
                            <button
                                type="button"
                                wire:click="setSubmitType('blog')"
                                class="px-4 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 {{ $submitType === 'blog' ? 'bg-indigo-600 text-white' : 'text-slate-200 hover:text-white' }}"
                            >
                                <i class="fa-solid fa-newspaper mr-1"></i> Short Blog (Blogger)
                            </button>
                        @endif

                        @if (auth()->user()?->canSubmitType('opportunity'))
                            <button
                                type="button"
                                wire:click="setSubmitType('opportunity')"
                                class="px-4 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 {{ $submitType === 'opportunity' ? 'bg-emerald-500 text-white' : 'text-slate-200 hover:text-white' }}"
                            >
                                <i class="fa-solid fa-briefcase mr-1"></i> Opportunity (Employer)
                            </button>
                        @endif

                        @if (auth()->user()?->canSubmitType('video'))
                            <button
                                type="button"
                                wire:click="setSubmitType('video')"
                                class="px-4 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 {{ $submitType === 'video' ? 'bg-rose-600 text-white' : 'text-slate-200 hover:text-white' }}"
                            >
                                <i class="fa-solid fa-video mr-1"></i> Video
                            </button>
                        @endif
                    </div>
                </div>

                <form wire:submit.prevent="submitResource" class="p-6 sm:p-8 overflow-y-auto grow space-y-5">
                    {{-- Common Title --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Title *</label>
                        <input
                            type="text"
                            wire:model="submitTitle"
                            placeholder="e.g. Mastering Flexbox Alignment or Senior Developer Role..."
                            class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                            required
                        >
                        @error('submitTitle') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    @if ($submitType === 'opportunity')
                        {{-- Opportunity Specific Adaptive Fields --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Organization / Host *</label>
                                <input
                                    type="text"
                                    wire:model="submitProvider"
                                    placeholder="e.g. Thinker HUB, Google, Remote Co..."
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                    required
                                >
                                @error('submitProvider') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Opportunity Type *</label>
                                <select
                                    wire:model="submitOpportunityType"
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                >
                                    <option value="Job">Job</option>
                                    <option value="Hackathon">Hackathon</option>
                                    <option value="Internship">Internship</option>
                                    <option value="Scholarship">Scholarship</option>
                                    <option value="Promo Code">Promo Code</option>
                                    <option value="Event">Event</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Location</label>
                                <input
                                    type="text"
                                    wire:model="submitLocation"
                                    placeholder="e.g. Remote, Lusaka Zambia, Hybrid"
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Compensation / Prize</label>
                                <input
                                    type="text"
                                    wire:model="submitCompensation"
                                    placeholder="e.g. $1,500/mo, $5,000 Prize, Free"
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Application Link</label>
                                <input
                                    type="url"
                                    wire:model="submitOpportunityLink"
                                    placeholder="https://company.com/careers/apply"
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Application Deadline</label>
                                <input
                                    type="date"
                                    wire:model="submitOpportunityDeadline"
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                >
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Requirements (One per line)</label>
                            <textarea
                                wire:model="submitRequirements"
                                rows="3"
                                placeholder="3+ years Laravel experience&#10;Strong Tailwind CSS skills..."
                                class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                            ></textarea>
                        </div>

                    @else
                        {{-- Tip/Trick, Blog, Video Fields --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Category / Track *</label>
                                <input
                                    type="text"
                                    wire:model="submitCategory"
                                    placeholder="e.g. Programming, Design, Career"
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                    required
                                >
                            </div>

                            @if ($submitType === 'video')
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">YouTube URL *</label>
                                    <input
                                        type="url"
                                        wire:model="submitYoutubeUrl"
                                        placeholder="https://www.youtube.com/watch?v=..."
                                        class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                    >
                                </div>
                            @endif
                        </div>

                        @if ($submitType === 'tip_trick')
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Code Snippet (Optional)</label>
                                <textarea
                                wire:model="submitCodeSnippet"
                                rows="3"
                                placeholder="Paste your code snippet here..."
                                class="w-full font-mono text-xs rounded-xl bg-slate-900 text-teal-300 border border-slate-800 px-4 py-2.5 focus:ring-2 focus:ring-teal-500 focus:outline-none"
                            ></textarea>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Pro Tip / Quick Takeaway</label>
                                <textarea
                                    wire:model="submitProTip"
                                    rows="2"
                                    placeholder="e.g. Always clear cache after updating environment variables!"
                                    class="w-full rounded-xl bg-amber-50/60 border border-amber-200 px-4 py-2 text-xs font-medium text-amber-900 focus:bg-white focus:ring-2 focus:ring-amber-500 focus:outline-none"
                                ></textarea>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Summary / Excerpt</label>
                            <textarea
                                wire:model="submitExcerpt"
                                rows="2"
                                placeholder="Short overview displayed on resource cards..."
                                class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                            ></textarea>
                        </div>

                        @if ($submitType === 'blog' || $submitType === 'tip_trick')
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Full Article / Content</label>
                                <textarea
                                    wire:model="submitContent"
                                    rows="4"
                                    placeholder="Write your complete article or detailed tip walkthrough..."
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                ></textarea>
                            </div>
                        @endif
                    @endif

                    {{-- Multi-Format Media Upload Component --}}
                    <div class="rounded-2xl border-2 border-dashed border-slate-200 p-4 bg-slate-50/70 text-center">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1 cursor-pointer">
                            <i class="fa-solid fa-cloud-arrow-up text-teal-600 text-lg mr-1"></i> Attach Files (Any format — PDF, Word, ZIP, RAR, Image, Video, etc.)
                        </label>
                        <p class="text-[11px] text-slate-500 mb-2">Upload up to 5 files of any type (Up to 50MB per file)</p>
                        <input
                            type="file"
                            wire:model="submitFiles"
                            multiple
                            class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 cursor-pointer"
                        >
                        @error('submitFiles') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        @error('submitFiles.*') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror

                        <div wire:loading wire:target="submitFiles" class="mt-2 text-xs text-teal-600 font-semibold flex items-center justify-center gap-1">
                            <i class="fa-solid fa-spinner fa-spin"></i> Uploading files...
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                        <button
                            wire:click="closeSubmitModal"
                            type="button"
                            class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200 transition"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="px-6 py-2.5 rounded-full bg-[#7c3aed] text-white text-xs font-bold hover:bg-[#11443c] transition flex items-center gap-1.5"
                        >
                            <i class="fa-solid fa-paperplane text-[11px]"></i> Submit Resource
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Contributor Registration Modal --}}
    @if ($showRegisterModal)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-md flex items-center justify-center p-4 sm:p-6 lg:p-8"
            wire:click.self="closeRegisterModal"
            @keydown.escape.window="$wire.closeRegisterModal()"
        >
            <div class="bg-white w-full max-w-2xl rounded-3xl overflow-hidden relative border border-slate-200 transform transition-all duration-300">
                
                {{-- Header --}}
                <div class="bg-[#7c3aed] px-6 py-6 sm:px-10 sm:py-8 text-white relative overflow-hidden">
                    <div class="absolute -top-10 -right-10 w-40 h-40 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>
                    <div class="relative z-10 flex items-start justify-between gap-4">
                        <div class="space-y-1.5">
                            <span class="inline-block text-[10px] font-extrabold uppercase tracking-widest text-yellow-400 bg-yellow-400/15 px-3.5 py-1 rounded-full border border-yellow-400/30">
                                Contributor Signup
                            </span>
                            <h3 class="text-xl sm:text-2xl font-black text-white tracking-tight pt-1">
                                Register to Publish Resources
                            </h3>
                            <p class="text-xs sm:text-sm text-slate-300 font-medium">
                                Join our network to publish blogs, research tips, or job opportunities.
                            </p>
                        </div>
                        <button
                            wire:click="closeRegisterModal"
                            type="button"
                            class="text-white/70 hover:text-white bg-white/10 hover:bg-white/20 w-9 h-9 rounded-full flex items-center justify-center transition-all shrink-0 mt-0.5"
                            aria-label="Close modal"
                        >
                            <i class="fa-solid fa-xmark text-sm"></i>
                        </button>
                    </div>
                </div>

                <form wire:submit.prevent="registerContributor" class="p-6 sm:p-10 space-y-6 max-h-[80vh] overflow-y-auto">
                    
                    {{-- 🌟 1. CHECK & PULL EXISTING STUDENT / INSTRUCTOR DETAILS --}}
                    <div class="rounded-2xl border border-teal-200/90 bg-gradient-to-br from-teal-50/70 via-emerald-50/40 to-slate-50 p-5 sm:p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-teal-100/90">
                            <div class="flex items-center gap-3">
                                <span class="w-9 h-9 rounded-xl bg-[#7c3aed] text-yellow-400 flex items-center justify-center text-sm shrink-0">
                                    <i class="fa-solid fa-id-card-clip"></i>
                                </span>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-900">
                                        Already an Instructor or Student?
                                    </h4>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Pull your profile, contact details, and social links automatically.
                                    </p>
                                </div>
                            </div>
                            @if ($existingUserRole)
                                <span class="inline-flex items-center gap-1.5 self-start sm:self-auto text-xs font-bold text-emerald-800 bg-emerald-100/90 px-3 py-1 rounded-full border border-emerald-300">
                                    <i class="fa-solid fa-circle-check text-emerald-600"></i> {{ $existingUserRole }} Account Linked
                                </span>
                            @endif
                        </div>

                        <div class="mt-4 space-y-3">
                            <div class="flex flex-col sm:flex-row gap-2.5">
                                <div class="relative flex-1">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-envelope text-sm"></i>
                                    </div>
                                    <input
                                        type="email"
                                        wire:model="lookupEmail"
                                        wire:keydown.enter.prevent="checkAndPullDetails"
                                        placeholder="Enter your registered email address (e.g. thinker.net01@gmail.com)..."
                                        class="w-full rounded-xl bg-white border border-teal-200/90 pl-11 pr-4 py-2.5 text-xs sm:text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 focus:outline-none transition-all"
                                    >
                                </div>
                                <button
                                    type="button"
                                    wire:click="checkAndPullDetails"
                                    class="px-5 py-2.5 rounded-xl bg-[#7c3aed] hover:bg-[#11443c] text-white text-xs sm:text-sm font-bold transition-all flex items-center justify-center gap-2 shrink-0 cursor-pointer active:scale-98"
                                >
                                    <span wire:loading.remove wire:target="checkAndPullDetails" class="inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-magnifying-glass text-xs"></i> Check &amp; Pull Details
                                    </span>
                                    <span wire:loading wire:target="checkAndPullDetails" class="inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-spinner fa-spin text-xs"></i> Checking...
                                    </span>
                                </button>
                            </div>

                            {{-- Status / Feedback Alert Banner --}}
                            @if ($lookupMessage)
                                <div class="p-3.5 rounded-xl text-xs font-medium flex items-start gap-2.5 {{ $lookupStatus === 'success' ? 'bg-emerald-50 text-emerald-900 border border-emerald-300' : 'bg-rose-50 text-rose-900 border border-rose-200' }}">
                                    <div class="w-5 h-5 rounded-full {{ $lookupStatus === 'success' ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600' }} flex items-center justify-center shrink-0 mt-0.5 text-xs">
                                        <i class="fa-solid {{ $lookupStatus === 'success' ? 'fa-check' : 'fa-exclamation' }}"></i>
                                    </div>
                                    <span class="leading-relaxed flex-1">{{ $lookupMessage }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Personal Information --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">Full Name <span class="text-rose-500">*</span></label>
                            <input
                                type="text"
                                wire:model="regName"
                                placeholder="John Doe"
                                class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                required
                            >
                            @error('regName') <span class="text-xs text-rose-600 mt-1.5 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">Email Address <span class="text-rose-500">*</span></label>
                            <input
                                type="email"
                                wire:model="regEmail"
                                placeholder="john@example.com"
                                class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                required
                            >
                            @error('regEmail') <span class="text-xs text-rose-600 mt-1.5 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    {{-- Role & Specialty --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">Role / Specialization <span class="text-rose-500">*</span></label>
                        <select
                            wire:model.live="regRole"
                            class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-4 py-3 text-sm font-semibold text-slate-900 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200 cursor-pointer"
                        >
                            <option value="blogger">Blogger (Short Blogs &amp; Tech Articles)</option>
                            <option value="researcher">Researcher (Tips, Tricks &amp; Code Walkthroughs)</option>
                            <option value="employer">Employer (Opportunities &amp; Job Postings)</option>
                        </select>
                        <p class="text-xs text-slate-500 mt-2 leading-relaxed">Select your specialty. All contributor registrations require admin approval before posts go live.</p>
                        @error('regRole') <span class="text-xs text-rose-600 mt-1.5 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        @if ($regRole === 'employer')
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-2">Company / Organization <span class="text-rose-500">*</span></label>
                                <input
                                    type="text"
                                    wire:model="regCompany"
                                    placeholder="e.g. Thinker HUB"
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                >
                                @error('regCompany') <span class="text-xs text-rose-600 mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <div class="{{ $regRole === 'employer' ? '' : 'sm:col-span-2' }}">
                            <label class="block text-xs font-bold text-slate-700 mb-2">
                                Technical Specialty <span class="text-rose-500">*</span>
                            </label>
                            <select
                                wire:model.live="regSpecialty"
                                class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-4 py-3 text-sm font-semibold text-slate-900 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200 cursor-pointer"
                                required
                            >
                                <option value="">-- Select Technical Specialty --</option>
                                @foreach ($this->specialtyOptions as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-slate-500 mt-1.5 leading-relaxed">
                                Suggested specialties tailored dynamically for {{ match($regRole) { 'blogger' => 'Bloggers', 'researcher' => 'Researchers', 'employer' => 'Employers', default => 'Contributors' } }}.
                            </p>
                            @error('regSpecialty') <span class="text-xs text-rose-600 mt-1.5 block">{{ $message }}</span> @enderror

                            @if ($regSpecialty === 'Other / Custom Specialty')
                                <div class="mt-2.5">
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Specify Your Custom Technical Specialty</label>
                                    <input
                                        type="text"
                                        wire:model="customSpecialty"
                                        placeholder="e.g. Distributed Systems, Bio-Informatics, Robotics, FinTech"
                                        class="w-full rounded-xl bg-white border border-teal-300 px-4 py-2.5 text-xs font-medium text-slate-900 placeholder:text-slate-400 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 focus:outline-none transition-all"
                                        required
                                    >
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Bio --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">Bio / Profile Summary</label>
                        <textarea
                            wire:model="regBio"
                            rows="3"
                            placeholder="Tell the community about your expertise, background, and what you plan to share..."
                            class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 p-4 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200 resize-none"
                        ></textarea>
                    </div>

                    {{-- Social & Contact Links --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">Social &amp; Contact Links</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">WhatsApp Phone / Link</label>
                                <input
                                    type="text"
                                    wire:model="regWhatsapp"
                                    placeholder="+260..."
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-3.5 py-2.5 text-xs font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                >
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">LinkedIn URL</label>
                                <input
                                    type="url"
                                    wire:model="regLinkedinUrl"
                                    placeholder="https://linkedin.com/in/..."
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-3.5 py-2.5 text-xs font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                >
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Facebook URL</label>
                                <input
                                    type="url"
                                    wire:model="regFacebookUrl"
                                    placeholder="https://facebook.com/..."
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-3.5 py-2.5 text-xs font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                >
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">GitHub / Portfolio</label>
                                <input
                                    type="url"
                                    wire:model="regGithubUrl"
                                    placeholder="https://github.com/..."
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-3.5 py-2.5 text-xs font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                >
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Instagram URL</label>
                                <input
                                    type="url"
                                    wire:model="regInstagramUrl"
                                    placeholder="https://instagram.com/..."
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-3.5 py-2.5 text-xs font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                >
                            </div>
                        </div>
                    </div>

                    {{-- Security / Password Section --}}
                    @if (! $existingUserId)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-2">
                                    Password <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="password"
                                    wire:model="regPassword"
                                    placeholder="••••••••"
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                    required
                                >
                                @error('regPassword') <span class="text-xs text-rose-600 mt-1.5 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-2">
                                    Confirm Password <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="password"
                                    wire:model="regPasswordConfirmation"
                                    placeholder="••••••••"
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                    required
                                >
                            </div>
                        </div>
                    @else
                        <div class="rounded-2xl border border-teal-200/90 bg-gradient-to-br from-teal-50/80 via-emerald-50/50 to-slate-50 p-5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-2.5 border-b border-teal-100/80">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-lg bg-[#7c3aed] text-yellow-400 flex items-center justify-center text-xs shrink-0">
                                        <i class="fa-solid fa-arrows-rotate"></i>
                                    </span>
                                    <h5 class="text-xs sm:text-sm font-bold text-slate-900">
                                        Single Sign-On &amp; Role Switching
                                    </h5>
                                </div>
                                <span class="inline-flex items-center gap-1.5 self-start sm:self-auto text-[11px] font-bold text-emerald-800 bg-emerald-100/90 px-2.5 py-0.5 rounded-full border border-emerald-300">
                                    <i class="fa-solid fa-lock text-[10px] text-emerald-600"></i> Same Password Used
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 mt-2.5 leading-relaxed">
                                Your existing Thinker HUB password will be used for this profile. Once approved by Admin, you can switch smoothly between your roles in the portal without logging in separately.
                            </p>
                        </div>
                    @endif

                    {{-- Actions --}}
                    <div class="pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                        <span class="text-xs text-slate-500">
                            Already registered? <a href="{{ route('login') }}" class="text-teal-700 font-bold hover:underline">Log in</a>
                        </span>
                        <div class="flex items-center gap-3 w-full sm:w-auto">
                            <button
                                wire:click="closeRegisterModal"
                                type="button"
                                class="flex-1 sm:flex-none px-6 py-3 rounded-full bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200 transition-colors"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="flex-1 sm:flex-none px-8 py-3 rounded-full bg-[#7c3aed] text-white text-xs font-bold hover:bg-[#11443c] transition-all duration-200 flex items-center justify-center gap-2"
                            >
                                <span wire:loading.remove wire:target="registerContributor">Register</span>
                                <span wire:loading wire:target="registerContributor" class="flex items-center gap-2">
                                    <i class="fa-solid fa-spinner fa-spin text-xs"></i> Processing...
                                </span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Video Player Modal --}}
    @if ($activeVideo)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6"
            wire:click.self="closeVideoModal"
            @keydown.escape.window="$wire.closeVideoModal()"
        >
            <div class="bg-white w-full max-w-4xl rounded-[2.5rem] overflow-hidden relative border border-slate-800">
                <div class="p-4 bg-slate-950 text-white flex items-center justify-between px-6">
                    <div class="flex items-center gap-2 truncate pr-4">
                        <span class="bg-rose-600 text-white text-[10px] font-bold uppercase tracking-wider px-3 py-1 rounded-full">
                            Video Tutorial
                        </span>
                        <h3 class="text-sm font-bold truncate text-slate-200">{{ $activeVideo->title }}</h3>
                    </div>
                    <button
                        wire:click="closeVideoModal"
                        type="button"
                        class="text-slate-400 hover:text-white bg-white/10 hover:bg-white/20 w-8 h-8 rounded-full flex items-center justify-center transition shrink-0"
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                {{-- Responsive 16:9 Video Embed Container --}}
                <div class="relative aspect-video bg-black">
                    @if ($activeVideo->video_id)
                        <iframe
                            src="https://www.youtube-nocookie.com/embed/{{ $activeVideo->video_id }}?autoplay=1&enablejsapi=1&rel=0"
                            title="{{ $activeVideo->title }}"
                            class="w-full h-full"
                            frameborder="0"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
                            allowfullscreen
                        ></iframe>
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 p-8 text-center">
                            <i class="fa-solid fa-triangle-exclamation text-4xl text-amber-400 mb-3"></i>
                            <p class="font-semibold text-white">Video unavailable</p>
                            <p class="text-xs mt-1">Direct link: <a href="{{ $activeVideo->youtube_url }}" target="_blank" class="text-teal-400 underline">{{ $activeVideo->youtube_url }}</a></p>
                        </div>
                    @endif
                </div>

                <div class="p-6 bg-white flex items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-xs font-bold text-rose-700 bg-rose-50 px-3 py-0.5 rounded-full border border-rose-100">
                                {{ $activeVideo->category }}
                            </span>
                            <span class="text-xs text-slate-400 font-medium">Published {{ $activeVideo->created_at->format('M j, Y') }}</span>
                        </div>
                        <h2 class="text-xl font-bold text-slate-900">{{ $activeVideo->title }}</h2>
                    </div>

                    <a
                        href="{{ route('hub.show', $activeVideo->slug) }}"
                        class="inline-flex items-center gap-1 rounded-full bg-[#7c3aed] px-4 py-2 text-xs font-bold text-white shrink-0 hover:bg-[#11443c]"
                    >
                        Full Details <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- Colorful Modern Track Application Modal --}}
    @if ($showTrackModal)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4 sm:p-6"
            wire:click.self="closeTrackModal"
            @keydown.escape.window="$wire.closeTrackModal()"
        >
            <div class="bg-white w-full max-w-2xl rounded-3xl overflow-hidden relative max-h-[90vh] flex flex-col border border-purple-200">
                {{-- Gradient Banner Header --}}
                <div
                    class="px-6 py-5 text-white relative overflow-hidden shrink-0"
                    style="background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 52%, #047857 100%);"
                >
                    <div class="pointer-events-none absolute -right-10 -top-10 w-36 h-36 rounded-full border border-white/15 bg-white/5"></div>
                    <div class="pointer-events-none absolute right-14 -bottom-8 w-24 h-24 rounded-full border border-white/10 bg-emerald-400/15"></div>

                    <div class="relative flex items-start justify-between gap-4">
                        <div>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 border border-white/25 px-3 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-amber-200">
                                <i class="fa-solid fa-bolt"></i> Live Application Tracker
                            </span>
                            <h2 class="mt-2 text-xl sm:text-2xl font-extrabold text-white tracking-tight">
                                Track Your Job Application
                            </h2>
                            <p class="text-xs text-purple-100/90 mt-1">
                                Enter your confirmation reference code (e.g. <span class="font-mono font-bold text-amber-200">TH-2026-NRGQZS</span>) to view live review updates.
                            </p>
                        </div>

                        <button
                            wire:click="closeTrackModal"
                            type="button"
                            class="text-white/85 hover:text-white bg-white/15 hover:bg-white/25 border border-white/20 w-9 h-9 rounded-full flex items-center justify-center transition shrink-0 cursor-pointer"
                            aria-label="Close tracker"
                        >
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>

                {{-- Body --}}
                <div class="p-5 sm:p-6 overflow-y-auto space-y-5 bg-[#fbfaff]">
                    {{-- Lookup Bar Card --}}
                    <form wire:submit.prevent="lookupApplication" class="rounded-2xl border border-purple-200/80 bg-white p-3">
                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <div class="relative flex-1">
                                <label for="hub-track-code-input" class="sr-only">Application Reference Code</label>
                                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-purple-600">
                                    <i class="fa-solid fa-ticket text-sm"></i>
                                </span>
                                <input
                                    id="hub-track-code-input"
                                    type="text"
                                    wire:model="trackCode"
                                    placeholder="TH-2026-NRGQZS"
                                    class="w-full rounded-xl border border-purple-100 bg-purple-50/40 pl-10 pr-4 py-2.5 text-sm font-mono font-bold uppercase tracking-wider text-slate-900 placeholder-slate-400 focus:bg-white focus:border-purple-500 focus:outline-none"
                                >
                            </div>
                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                class="inline-flex items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-xs font-extrabold text-white transition cursor-pointer shrink-0 disabled:opacity-60"
                                style="background: linear-gradient(135deg, #7c3aed 0%, #059669 100%);"
                            >
                                <span wire:loading.remove wire:target="lookupApplication">
                                    <i class="fa-solid fa-magnifying-glass mr-1"></i> Check Status
                                </span>
                                <span wire:loading wire:target="lookupApplication">
                                    Checking...
                                </span>
                            </button>
                        </div>
                    </form>

                    @if ($trackError)
                        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-800 flex items-start gap-2.5">
                            <span class="w-6 h-6 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-circle-exclamation"></i>
                            </span>
                            <span class="pt-0.5">{{ $trackError }}</span>
                        </div>
                    @endif

                    @if ($trackedApplication)
                        @php
                            $statusKey = (string) ($trackedApplication->status ?: 'submitted');
                            $statusLabel = \App\Models\HubOpportunityApplication::STATUSES[$statusKey] ?? \Illuminate\Support\Str::headline($statusKey);
                            $statusTheme = match ($statusKey) {
                                'under_review' => [
                                    'card' => 'border-amber-200 bg-amber-50/60',
                                    'badge' => 'bg-amber-500 text-white border-amber-600',
                                    'icon' => 'fa-solid fa-hourglass-half',
                                    'note' => 'Your application is actively being reviewed by the hiring team.',
                                ],
                                'shortlisted' => [
                                    'card' => 'border-purple-200 bg-purple-50/70',
                                    'badge' => 'bg-purple-700 text-white border-purple-800',
                                    'icon' => 'fa-solid fa-star',
                                    'note' => 'Great news! You have been shortlisted for the next stage.',
                                ],
                                'interview' => [
                                    'card' => 'border-indigo-200 bg-indigo-50/70',
                                    'badge' => 'bg-indigo-700 text-white border-indigo-800',
                                    'icon' => 'fa-solid fa-calendar-check',
                                    'note' => 'Interview stage active. Watch your email or phone for scheduling updates.',
                                ],
                                'accepted' => [
                                    'card' => 'border-emerald-200 bg-emerald-50/70',
                                    'badge' => 'bg-emerald-600 text-white border-emerald-700',
                                    'icon' => 'fa-solid fa-circle-check',
                                    'note' => 'Congratulations! Your application has been accepted.',
                                ],
                                'rejected' => [
                                    'card' => 'border-rose-200 bg-rose-50/70',
                                    'badge' => 'bg-rose-600 text-white border-rose-700',
                                    'icon' => 'fa-solid fa-circle-xmark',
                                    'note' => 'This application was not selected to move forward. Thank you for applying.',
                                ],
                                default => [
                                    'card' => 'border-sky-200 bg-sky-50/60',
                                    'badge' => 'bg-sky-700 text-white border-sky-800',
                                    'icon' => 'fa-solid fa-paper-plane',
                                    'note' => 'Received cleanly. Waiting for initial review by the employer.',
                                ],
                            };
                            $stepsOrder = ['submitted', 'under_review', 'shortlisted', 'interview', 'accepted'];
                            $currentStepIndex = array_search($statusKey, $stepsOrder, true);
                            $fieldLabels = [];
                            if ($trackedApplication->post) {
                                foreach ($trackedApplication->post->normalizedFormFields() as $f) {
                                    $fieldLabels[$f['key']] = $f['label'];
                                }
                            }
                            $answers = is_array($trackedApplication->answers) ? $trackedApplication->answers : [];
                            $documents = is_array($trackedApplication->documents) ? $trackedApplication->documents : [];
                        @endphp

                        <div class="space-y-4">
                            {{-- Colorful Hero Status Card --}}
                            <div class="rounded-2xl border p-4 sm:p-5 {{ $statusTheme['card'] }}">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-extrabold text-purple-900 bg-white border border-purple-200 px-2.5 py-0.5 rounded-lg">
                                                {{ $trackedApplication->reference_code }}
                                            </span>
                                            @if ($trackedApplication->post?->extra['opportunity_type'] ?? null)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-white/90 border border-slate-200 px-2.5 py-0.5 text-[10px] font-bold text-slate-700">
                                                    <i class="fa-solid fa-briefcase text-emerald-600 text-[9px]"></i>
                                                    {{ $trackedApplication->post->extra['opportunity_type'] }}
                                                </span>
                                            @endif
                                        </div>

                                        <h3 class="mt-2.5 text-lg sm:text-xl font-extrabold text-slate-900 leading-snug">
                                            {{ $trackedApplication->post?->title ?? 'Submitted Opportunity' }}
                                        </h3>

                                        @if ($trackedApplication->post)
                                            <p class="text-xs font-bold text-emerald-800 mt-1 flex flex-wrap items-center gap-1.5">
                                                <span class="inline-flex items-center gap-1">
                                                    <i class="fa-solid fa-building text-emerald-600 text-[11px]"></i>
                                                    {{ $trackedApplication->post->extra['provider'] ?? 'Thinker HUB Employer' }}
                                                </span>
                                                @if (!empty($trackedApplication->post->extra['location']) || !empty($trackedApplication->post->extra['work_mode']))
                                                    <span class="text-slate-400 font-normal">&middot;</span>
                                                    <span class="text-slate-600 font-semibold">
                                                        {{ $trackedApplication->post->extra['location'] ?? $trackedApplication->post->extra['work_mode'] }}
                                                    </span>
                                                @endif
                                            </p>
                                        @endif
                                    </div>

                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-extrabold shrink-0 {{ $statusTheme['badge'] }}">
                                        <i class="{{ $statusTheme['icon'] }} text-[11px]"></i>
                                        {{ $statusLabel }}
                                    </span>
                                </div>

                                <p class="mt-3 text-xs font-medium text-slate-700 bg-white/80 border border-white rounded-xl px-3 py-2">
                                    {{ $statusTheme['note'] }}
                                </p>
                            </div>

                            {{-- Modern Connected Stage Stepper --}}
                            @if ($statusKey !== 'rejected')
                                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                                    <div class="grid grid-cols-5 gap-2">
                                        @foreach ($stepsOrder as $idx => $stepKey)
                                            @php
                                                $isReached = $currentStepIndex !== false && $idx <= $currentStepIndex;
                                                $isCurrent = $currentStepIndex === $idx;
                                                $stepTitle = \App\Models\HubOpportunityApplication::STATUSES[$stepKey] ?? \Illuminate\Support\Str::headline($stepKey);
                                            @endphp
                                            <div class="flex flex-col items-center text-center">
                                                <div class="flex items-center w-full justify-center mb-1.5">
                                                    <span
                                                        class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-extrabold border {{ $isCurrent ? 'bg-purple-700 text-white border-purple-700' : ($isReached ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-100 text-slate-400 border-slate-200') }}"
                                                    >
                                                        @if ($isReached)
                                                            <i class="fa-solid fa-check text-[9px]"></i>
                                                        @else
                                                            {{ $idx + 1 }}
                                                        @endif
                                                    </span>
                                                </div>
                                                <div class="w-full h-1 rounded-full {{ $isCurrent ? 'bg-purple-600' : ($isReached ? 'bg-emerald-500' : 'bg-slate-200') }}"></div>
                                                <p class="mt-1.5 text-[10px] font-bold leading-tight {{ $isCurrent ? 'text-purple-800' : ($isReached ? 'text-emerald-800' : 'text-slate-400') }}">
                                                    {{ $stepTitle }}
                                                </p>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- 2-Column Bento Cards: Applicant & Timeline --}}
                            <div class="grid sm:grid-cols-2 gap-3">
                                <div class="rounded-2xl border border-purple-200/80 bg-white p-4">
                                    <div class="flex items-center gap-2.5 mb-2.5">
                                        <span class="w-8 h-8 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center text-xs font-extrabold shrink-0">
                                            {{ strtoupper(substr($trackedApplication->applicant_name, 0, 1)) }}
                                        </span>
                                        <div>
                                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-purple-700">Applicant</p>
                                            <p class="text-sm font-extrabold text-slate-900 leading-tight">{{ $trackedApplication->applicant_name }}</p>
                                        </div>
                                    </div>
                                    <p class="text-xs text-slate-600 flex items-center gap-1.5 truncate">
                                        <i class="fa-regular fa-envelope text-purple-500 text-[11px]"></i>
                                        <span class="truncate">{{ $trackedApplication->applicant_email }}</span>
                                    </p>
                                    @if ($trackedApplication->applicant_phone)
                                        <p class="text-xs text-slate-600 mt-1 flex items-center gap-1.5">
                                            <i class="fa-solid fa-phone text-purple-500 text-[10px]"></i>
                                            {{ $trackedApplication->applicant_phone }}
                                        </p>
                                    @endif
                                </div>

                                <div class="rounded-2xl border border-orange-200/80 bg-white p-4">
                                    <div class="flex items-center gap-2.5 mb-2.5">
                                        <span class="w-8 h-8 rounded-xl bg-orange-100 text-orange-700 flex items-center justify-center text-xs shrink-0">
                                            <i class="fa-regular fa-clock"></i>
                                        </span>
                                        <div>
                                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-orange-700">Activity Timeline</p>
                                            <p class="text-xs font-bold text-slate-900 leading-tight">Tracking History</p>
                                        </div>
                                    </div>
                                    <p class="text-xs text-slate-700">
                                        <span class="font-bold text-slate-900">Submitted:</span>
                                        {{ $trackedApplication->created_at?->format('M j, Y · g:i A') }}
                                    </p>
                                    <p class="text-xs text-slate-700 mt-1">
                                        <span class="font-bold text-slate-900">Updated:</span>
                                        {{ ($trackedApplication->reviewed_at ?? $trackedApplication->updated_at)?->format('M j, Y · g:i A') }}
                                    </p>
                                </div>
                            </div>

                            {{-- Submitted Answers --}}
                            @if (count($answers) > 0)
                                <div class="bg-white rounded-2xl border border-indigo-100 overflow-hidden">
                                    <div class="px-4 py-2.5 border-b border-indigo-100 bg-indigo-50/70 flex items-center gap-2">
                                        <i class="fa-solid fa-list-check text-indigo-600 text-xs"></i>
                                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-900">Submitted Application Details</span>
                                    </div>
                                    <div class="divide-y divide-slate-100">
                                        @foreach ($answers as $key => $val)
                                            @php
                                                $labelText = $fieldLabels[$key] ?? \Illuminate\Support\Str::headline((string) $key);
                                                $displayVal = is_array($val) ? implode(', ', $val) : (string) $val;
                                            @endphp
                                            <div class="px-4 py-3 text-xs">
                                                <p class="font-bold text-slate-500 text-[11px]">{{ $labelText }}</p>
                                                @if (filter_var(trim($displayVal), FILTER_VALIDATE_URL))
                                                    <a href="{{ trim($displayVal) }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex items-center gap-1.5 rounded-lg bg-purple-50 border border-purple-200 px-2.5 py-1 text-purple-800 hover:bg-purple-100 font-bold break-all transition">
                                                        <span>{{ trim($displayVal) }}</span>
                                                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px] shrink-0"></i>
                                                    </a>
                                                @else
                                                    <p class="mt-1 text-slate-800 whitespace-pre-line font-medium">{{ $displayVal !== '' ? $displayVal : '—' }}</p>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- Uploaded Documents Grid --}}
                            @if (count($documents) > 0)
                                <div class="bg-white rounded-2xl border border-emerald-200/80 overflow-hidden">
                                    <div class="px-4 py-2.5 border-b border-emerald-100 bg-emerald-50/70 flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-2 text-[11px] font-extrabold uppercase tracking-wider text-emerald-900">
                                            <i class="fa-solid fa-paperclip text-emerald-600"></i>
                                            Attached Documents ({{ count($documents) }})
                                        </span>
                                    </div>
                                    <div class="p-3 grid sm:grid-cols-2 gap-2.5">
                                        @foreach ($documents as $doc)
                                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 flex items-center justify-between gap-2.5 text-xs">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <span class="w-8 h-8 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center shrink-0">
                                                        <i class="fa-regular fa-file-lines text-xs"></i>
                                                    </span>
                                                    <div class="min-w-0">
                                                        <p class="font-bold text-slate-900 truncate">{{ $doc['label'] ?? 'Document' }}</p>
                                                        <p class="text-[11px] text-slate-500 truncate">
                                                            {{ $doc['original_name'] ?? basename((string) ($doc['path'] ?? 'file')) }}
                                                            @if (!empty($doc['size']))
                                                                &middot; {{ number_format(((int) $doc['size']) / 1024, 1) }} KB
                                                            @endif
                                                        </p>
                                                    </div>
                                                </div>
                                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 border border-emerald-200 px-2 py-0.5 text-[10px] font-extrabold text-emerald-800 shrink-0">
                                                    <i class="fa-solid fa-check"></i> Received
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- Footer Actions inside Result --}}
                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                <button
                                    wire:click="resetTrackedApplication"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-purple-200 bg-white px-4 py-2 text-xs font-bold text-purple-800 hover:bg-purple-50 transition cursor-pointer"
                                >
                                    <i class="fa-solid fa-rotate-left text-[10px]"></i> Check another code
                                </button>

                                @if ($trackedApplication->post && $trackedApplication->post->is_published)
                                    <a
                                        href="{{ route('hub.show', $trackedApplication->post->slug) }}"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-slate-900 px-5 py-2 text-xs font-bold text-white hover:bg-purple-700 transition"
                                    >
                                        View Job Posting <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @include('partials.public-footer')
    @include('partials.legal-modals')
</div>
