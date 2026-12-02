<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('partials.seo-meta', [
        'title' => 'Knowledge Network | think.er HUB',
        'description' => 'Meet our network of Instructors, Researchers, Bloggers, and Employers on think.er HUB.',
        'keywords' => 'knowledge network, tutors, researchers, bloggers, employers, thinker hub',
        'type' => 'website',
    ])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.pwa-register')
</head>
<body class="public-layout hub-public bg-white text-slate-900 font-sans antialiased" x-data="{ mobileMenu: false }">

    @include('partials.public-header')

    @php
        $memberMeta = collect($instructors ?? [])->map(static fn ($m): array => [
            'id' => (int) $m->id,
            'q' => strtolower(trim(($m->name ?? '') . ' ' . ($m->role ?? '') . ' ' . ($m->specialty ?? '') . ' ' . ($m->proficiency ?? '') . ' ' . ($m->occupation ?? '') . ' ' . ($m->company ?? ''))),
        ])->values()->all();
    @endphp
    <main
        class="overflow-x-clip"
        x-data="{
            search: '',
            meta: @js($memberMeta),
            matchesMember(id) {
                const q = this.search.trim().toLowerCase();
                if (!q) return true;
                const item = this.meta.find(m => m.id === id);
                return item ? item.q.includes(q) : true;
            },
            get filteredCount() {
                const q = this.search.trim().toLowerCase();
                if (!q) return this.meta.length;
                return this.meta.filter(m => m.q.includes(q)).length;
            }
        }"
    >
        <section class="pt-6 sm:pt-10 pb-6 bg-white">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="relative rounded-[2rem] sm:rounded-[2.5rem] border-2 px-6 sm:px-12 py-10 sm:py-14 text-center overflow-hidden" style="border-color: #ddd6fe; background: radial-gradient(650px 240px at 50% 0%, rgba(139, 92, 246, 0.06), transparent 70%), #ffffff;">
                    <svg class="pointer-events-none hidden sm:block absolute -top-5 -right-5 h-24 w-24" viewBox="0 0 120 120" fill="none" aria-hidden="true">
                        <path d="M22 20C22 63.0782 56.9218 98 100 98" stroke="#DDD6FE" stroke-width="22" stroke-linecap="round"/>
                    </svg>
                    <p class="text-xs font-extrabold uppercase tracking-[0.2em]" style="color: #f97316;">Thinker Hub Network</p>
                    <h1 class="et-serif mt-3 text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 leading-tight">
                        Knowledge &amp; <span style="color: #7c3aed;">Talent Network</span>
                    </h1>
                    <p class="mx-auto mt-3 max-w-2xl text-slate-500 text-xs sm:text-sm leading-relaxed">
                        Connect with course instructors, tech researchers, article bloggers, and hiring employers.
                    </p>

                    {{-- Instant Member Search --}}
                    @if ($instructors->isNotEmpty())
                        <div class="mx-auto mt-6 max-w-md relative">
                            <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs pointer-events-none absolute left-4 top-1/2 -translate-y-1/2"></i>
                            <input
                                type="text"
                                x-model="search"
                                placeholder="Search members by name, skill, or company..."
                                class="w-full rounded-full border border-purple-200 bg-[#f9f8fe] pl-10 pr-16 py-2.5 text-xs sm:text-sm font-medium text-slate-800 placeholder-slate-400 focus:bg-white focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 focus:outline-none transition"
                            >
                            <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400 tabular-nums" x-show="search.length === 0">
                                <span x-text="meta.length"></span>
                            </span>
                            <button type="button" x-show="search.length > 0" x-cloak @click="search = ''" aria-label="Clear search" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 cursor-pointer">
                                <i class="fa-solid fa-circle-xmark text-sm"></i>
                            </button>
                        </div>
                    @endif

                    {{-- Role Filter Tabs --}}
                    <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
                        <a
                            href="{{ route('landing.instructors', ['role' => 'all']) }}"
                            class="px-4 py-1.5 rounded-full text-xs font-bold transition-all border"
                            style="{{ $activeRole === 'all' ? 'background-color: #7c3aed; color: #ffffff; border-color: #7c3aed;' : 'background-color: #f9f8fe; color: #475569; border-color: #e2e8f0;' }}"
                        >
                            All Members
                        </a>
                        <a
                            href="{{ route('landing.instructors', ['role' => 'instructor']) }}"
                            class="px-4 py-1.5 rounded-full text-xs font-bold transition-all border"
                            style="{{ $activeRole === 'instructor' ? 'background-color: #f97316; color: #ffffff; border-color: #f97316;' : 'background-color: #f9f8fe; color: #475569; border-color: #e2e8f0;' }}"
                        >
                            <i class="fa-solid fa-chalkboard-user mr-1 text-[11px]"></i> Instructors
                        </a>
                        <a
                            href="{{ route('landing.instructors', ['role' => 'researcher']) }}"
                            class="px-4 py-1.5 rounded-full text-xs font-bold transition-all border"
                            style="{{ $activeRole === 'researcher' ? 'background-color: #06b6d4; color: #ffffff; border-color: #06b6d4;' : 'background-color: #f9f8fe; color: #475569; border-color: #e2e8f0;' }}"
                        >
                            <i class="fa-solid fa-wand-magic-sparkles mr-1 text-[11px]"></i> Researchers
                        </a>
                        <a
                            href="{{ route('landing.instructors', ['role' => 'blogger']) }}"
                            class="px-4 py-1.5 rounded-full text-xs font-bold transition-all border"
                            style="{{ $activeRole === 'blogger' ? 'background-color: #6366f1; color: #ffffff; border-color: #6366f1;' : 'background-color: #f9f8fe; color: #475569; border-color: #e2e8f0;' }}"
                        >
                            <i class="fa-solid fa-newspaper mr-1 text-[11px]"></i> Bloggers
                        </a>
                        <a
                            href="{{ route('landing.instructors', ['role' => 'employer']) }}"
                            class="px-4 py-1.5 rounded-full text-xs font-bold transition-all border"
                            style="{{ $activeRole === 'employer' ? 'background-color: #10b981; color: #ffffff; border-color: #10b981;' : 'background-color: #f9f8fe; color: #475569; border-color: #e2e8f0;' }}"
                        >
                            <i class="fa-solid fa-briefcase mr-1 text-[11px]"></i> Employers
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-12 lg:py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                @if ($instructors->isNotEmpty())
                    <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                        @foreach ($instructors as $member)
                            @php
                                $roleTitle = match($member->role) {
                                    'instructor' => 'INSTRUCTOR',
                                    'researcher' => 'RESEARCHER',
                                    'blogger' => 'BLOGGER',
                                    'employer' => 'EMPLOYER',
                                    default => strtoupper($member->role)
                                };
                                $profileSlug = \Illuminate\Support\Str::slug($member->name ?: (string) $member->id);
                                $avatarUrl = $member->getFilamentAvatarUrl();

                                $skillsRaw = $member->specialty ?: $member->proficiency;
                                $skills = [];
                                if ($skillsRaw) {
                                    $delimiter = str_contains($skillsRaw, '|') ? '|' : (str_contains($skillsRaw, ',') ? ',' : null);
                                    $skills = $delimiter ? array_filter(array_map('trim', explode($delimiter, $skillsRaw))) : [trim($skillsRaw)];
                                }
                            @endphp

                            <article x-show="matchesMember({{ (int) $member->id }})" class="group bg-white rounded-2xl p-3.5 sm:p-4 border border-purple-100 hover:border-purple-400 hover:shadow-md transition-all duration-300 flex flex-col justify-between">
                                <div>
                                    {{-- Centered Instructor Avatar (Clean & Proportional) --}}
                                    <div class="flex items-center justify-center mb-2.5">
                                        <div class="relative w-20 h-20 sm:w-24 sm:h-24 rounded-full overflow-hidden ring-4 ring-purple-50 border border-purple-200/80 bg-slate-100 flex items-center justify-center shadow-sm">
                                            @if ($avatarUrl)
                                                <img
                                                    src="{{ $avatarUrl }}"
                                                    loading="lazy"
                                                    decoding="async"
                                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                                    alt="{{ $member->name }}"
                                                    onerror="this.parentElement.innerHTML='<div class=\'w-full h-full bg-purple-100 flex items-center justify-center\'><span class=\'text-lg font-black text-purple-700\'>{{ strtoupper(substr($member->name, 0, 2)) }}</span></div>'"
                                                >
                                            @else
                                                <div class="w-full h-full bg-purple-100 flex items-center justify-center">
                                                    <span class="text-xl font-black text-purple-700">{{ strtoupper(substr($member->name, 0, 2)) }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Member Details --}}
                                    <div class="text-center px-0.5">
                                        {{-- Neatly Placed Role Badge --}}
                                        <div class="mb-1">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase tracking-wider text-teal-800 bg-teal-50 border border-teal-200/70">
                                                {{ $roleTitle }}
                                            </span>
                                        </div>

                                        <h3 class="text-sm sm:text-base font-bold text-[#0a2d27] group-hover:text-teal-700 transition-colors leading-snug truncate">
                                            <a href="{{ route('landing.instructors.show', ['instructor' => $member->id, 'slug' => $profileSlug]) }}" title="{{ $member->name }}">
                                                {{ $member->name }}
                                            </a>
                                        </h3>

                                        <div class="my-1 flex items-center justify-center">
                                            <x-rating-stars :rating="$member->instructor_rating ?? 0" :count="$member->instructor_review_count ?? 0" size="xs" />
                                        </div>

                                        @if ($member->occupation || $member->company)
                                            <p class="text-[11px] sm:text-xs font-medium text-slate-500 mt-0.5 truncate" title="{{ $member->occupation ?: $member->company }}">
                                                {{ $member->occupation ?: $member->company }}
                                            </p>
                                        @endif

                                        {{-- Skills / Specialty Tags --}}
                                        @if (!empty($skills))
                                            <div class="flex flex-wrap items-center justify-center gap-1 my-1.5">
                                                @foreach (array_slice($skills, 0, 2) as $skill)
                                                    <span class="inline-flex items-center bg-teal-50/90 text-teal-800 border border-teal-200/60 text-[10px] font-medium rounded-md px-1.5 py-0.5 leading-tight truncate max-w-[130px]" title="{{ $skill }}">
                                                        {{ $skill }}
                                                    </span>
                                                @endforeach
                                                @if (count($skills) > 2)
                                                    <span class="inline-flex items-center bg-slate-100 text-slate-600 text-[9px] font-bold rounded-md px-1.5 py-0.5" title="{{ implode(', ', array_slice($skills, 2)) }}">
                                                        +{{ count($skills) - 2 }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- Action Bar: Centered with Social Icons & View Profile Button Below on Mobile, Inline on Desktop --}}
                                <div class="px-0.5 pt-3 mt-auto border-t border-slate-100 flex flex-col sm:flex-row items-center sm:justify-between gap-2.5 sm:gap-1.5">
                                    {{-- Social Icons Row --}}
                                    <div class="flex items-center justify-center gap-1.5">
                                        @if ($member->whatsapp)
                                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $member->whatsapp) }}" target="_blank" rel="noopener" class="w-6 h-6 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center hover:bg-emerald-100 transition" title="WhatsApp">
                                                <i class="fa-brands fa-whatsapp text-[11px]"></i>
                                            </a>
                                        @endif
                                        @if ($member->linkedin_url)
                                            <a href="{{ $member->linkedin_url }}" target="_blank" rel="noopener" class="w-6 h-6 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center hover:bg-blue-100 transition" title="LinkedIn">
                                                <i class="fa-brands fa-linkedin-in text-[10px]"></i>
                                            </a>
                                        @endif
                                        @if ($member->facebook_url)
                                            <a href="{{ $member->facebook_url }}" target="_blank" rel="noopener" class="w-6 h-6 rounded-full bg-indigo-50 text-indigo-600 flex items-center justify-center hover:bg-indigo-100 transition" title="Facebook">
                                                <i class="fa-brands fa-facebook-f text-[10px]"></i>
                                            </a>
                                        @endif
                                        @if ($member->github_url)
                                            <a href="{{ $member->github_url }}" target="_blank" rel="noopener" class="w-6 h-6 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center hover:bg-slate-200 transition" title="GitHub">
                                                <i class="fa-brands fa-github text-[10px]"></i>
                                            </a>
                                        @endif
                                        @if ($member->instagram_url)
                                            <a href="{{ $member->instagram_url }}" target="_blank" rel="noopener" class="w-6 h-6 rounded-full bg-pink-50 text-pink-600 flex items-center justify-center hover:bg-pink-100 transition" title="Instagram">
                                                <i class="fa-brands fa-instagram text-[10px]"></i>
                                            </a>
                                        @endif
                                        @if ($member->portfolio_url)
                                            <a href="{{ $member->portfolio_url }}" target="_blank" rel="noopener" class="w-6 h-6 rounded-full bg-teal-50 text-teal-700 flex items-center justify-center hover:bg-teal-100 transition" title="Portfolio">
                                                <i class="fa-solid fa-globe text-[10px]"></i>
                                            </a>
                                        @endif
                                    </div>

                                     {{-- CTA Small Pill Button --}}
                                     <a
                                         href="{{ route('landing.instructors.show', ['instructor' => $member->id, 'slug' => $profileSlug]) }}"
                                         class="inline-flex items-center justify-center rounded-full border border-purple-200 bg-purple-50/60 hover:bg-purple-600 hover:border-purple-600 hover:text-white px-3 py-1 text-[10px] sm:text-[11px] font-bold transition-all shadow-2xs shrink-0"
                                         style="color: #6d28d9;"
                                     >
                                         View Profile &rarr;
                                     </a>
                                </div>
                            </article>
                        @endforeach
                        <div x-show="filteredCount === 0" x-cloak class="col-span-full py-12 text-center bg-white rounded-3xl border border-dashed border-purple-200 space-y-2">
                            <p class="text-sm font-bold text-slate-700">No members match your search.</p>
                            <button type="button" @click="search = ''" class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-[#7c3aed] text-white text-xs font-bold cursor-pointer">Clear Search</button>
                        </div>
                    </div>
                @else
                    <div class="text-center py-16 bg-white rounded-3xl border border-slate-200">
                        <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fa-solid fa-users text-xl text-slate-400"></i>
                        </div>
                        <p class="text-slate-800 font-bold text-base">No network members listed yet for this role.</p>
                        <p class="mt-1 text-xs text-slate-500 max-w-md mx-auto">Be the first to join our network! Register as an Instructor, Blogger, Researcher, or Employer.</p>
                    </div>
                @endif
            </div>
        </section>

        {{-- Call to Action Section --}}
        <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pb-8">
            <div class="rounded-[2rem] border-2 p-8 lg:p-12 text-center lg:text-left relative overflow-hidden" style="border-color: #ddd6fe; background-color: #f9f8fe;">
                <div class="relative z-10 flex flex-col lg:flex-row items-center justify-between gap-6">
                    <div class="max-w-xl">
                        <p class="text-xs font-extrabold uppercase tracking-[0.2em] mb-2" style="color: #f97316;">JOIN THE NETWORK</p>
                        <h2 class="et-serif text-2xl lg:text-3xl font-extrabold leading-tight text-slate-900">
                            Share your knowledge &amp; <span style="color: #7c3aed;">post opportunities.</span>
                        </h2>
                        <p class="mt-2.5 text-slate-500 text-xs sm:text-sm leading-relaxed">Join as an Instructor, Researcher, Blogger, or Employer to connect with tech enthusiasts and upskill our community.</p>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-3.5 w-full lg:w-auto shrink-0">
                        <a href="{{ route('landing.instructors.apply') }}" class="et-btn-orange px-7 py-3.5 font-bold text-center text-xs sm:text-sm">Join as Instructor</a>
                        <a href="{{ route('hub.index', ['register' => 1]) }}" class="et-btn-purple px-7 py-3.5 font-bold text-center text-xs sm:text-sm">Register as Contributor</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('partials.public-footer')

    @include('partials.legal-modals')

</body>
</html>
