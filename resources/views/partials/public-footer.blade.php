@php
    $resolvedStats = $stats ?? null;
    if (! is_array($resolvedStats)) {
        $resolvedStats = ['tutors' => 0, 'students' => 0, 'courses' => 0, 'avg_rating' => 5.0];
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
                $resolvedStats['tutors'] = \App\Models\User::where('role', 'instructor')->where('is_active', true)->count();
                $resolvedStats['students'] = \App\Models\User::where('role', 'student')->count();
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('courses')) {
                $resolvedStats['courses'] = \App\Models\Course::where('is_active', true)->count();
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('course_ratings')) {
                $avg = (float) \App\Models\CourseRating::avg('rating');
                if ($avg > 0) {
                    $resolvedStats['avg_rating'] = round($avg, 1);
                }
            }
        } catch (\Throwable) {
            // Safe fallback when DB is unavailable
        }
    }

    $fmtFooterStat = static function (mixed $val, int $minDisplay = 0): string {
        $num = max($minDisplay, (int) $val);
        if ($num >= 1000) {
            return number_format($num) . '+';
        }
        return $num < 5 ? (string) $num : ((int) (floor($num / 5) * 5)) . '+';
    };

    $footerRating = (float) ($resolvedStats['avg_rating'] ?? 5.0);
    if ($footerRating <= 0) {
        $footerRating = 5.0;
    }
@endphp

<div class="relative mt-16 sm:mt-20">
    {{-- Floating Overlapping 4-Stat Card Strip --}}
    <div class="relative z-20 mx-auto max-w-6xl px-3 sm:px-6 lg:px-8 -mb-14 sm:-mb-12">
        <div class="rounded-2xl sm:rounded-3xl bg-white p-4 sm:p-7 border border-purple-200/80">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-6">
                <div class="flex items-center gap-3.5">
                    <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-white shadow-sm" style="background: linear-gradient(135deg, #fb923c 0%, #f97316 100%);">
                        <i class="fa-solid fa-chalkboard-user text-base"></i>
                    </span>
                    <div>
                        <p class="text-lg sm:text-xl font-extrabold text-slate-900 tabular-nums leading-tight">{{ $fmtFooterStat($resolvedStats['tutors'] ?? 0) }}</p>
                        <p class="text-xs font-medium text-slate-500">Instructors</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5">
                    <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-white shadow-sm" style="background: linear-gradient(135deg, #34d399 0%, #10b981 100%);">
                        <i class="fa-solid fa-user-graduate text-base"></i>
                    </span>
                    <div>
                        <p class="text-lg sm:text-xl font-extrabold text-slate-900 tabular-nums leading-tight">{{ $fmtFooterStat($resolvedStats['students'] ?? 0) }}</p>
                        <p class="text-xs font-medium text-slate-500">Students</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5">
                    <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-white shadow-sm" style="background: linear-gradient(135deg, #60a5fa 0%, #2563eb 100%);">
                        <i class="fa-solid fa-circle-play text-base"></i>
                    </span>
                    <div>
                        <p class="text-lg sm:text-xl font-extrabold text-slate-900 tabular-nums leading-tight">{{ $fmtFooterStat($resolvedStats['courses'] ?? 0) }}</p>
                        <p class="text-xs font-medium text-slate-500">Active Courses</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5">
                    <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-white" style="background: linear-gradient(135deg, #4c1d95 0%, #2e1065 100%);">
                        <i class="fa-solid fa-star text-base"></i>
                    </span>
                    <div>
                        <p class="text-lg sm:text-xl font-extrabold text-slate-900 tabular-nums leading-tight">{{ number_format($footerRating, 1) }} / 5.0</p>
                        <p class="text-xs font-medium text-slate-500">Learner Rating</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Deep Regal Purple Footer --}}
    <footer class="pt-24 sm:pt-24 pb-10 text-white" style="background: linear-gradient(135deg, #2e1065 0%, #3b0764 52%, #1a0738 100%);">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-[1.35fr_0.9fr_1.15fr] text-center md:text-left">
                {{-- Brand Column --}}
                <div>
                    <a href="{{ route('home') }}" class="inline-flex items-center justify-center md:justify-start gap-2.5">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-white text-sm font-bold" style="color: #3b0764;">
                            <i class="fa-solid fa-book-open-reader"></i>
                        </span>
                        <span class="text-xl font-extrabold tracking-tight text-white">think.er HUB.</span>
                    </a>
                    <p class="mt-4 max-w-sm text-xs sm:text-sm leading-relaxed text-purple-100/90 mx-auto md:mx-0">
                        think.er HUB is a modern digital learning ecosystem where instructors publish interactive cohorts and SCORM courses, and learners build career-ready skills.
                    </p>
                </div>

                {{-- Quick Links --}}
                <div class="hidden md:block">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-white">Quick Links</h3>
                    <div class="mt-4 grid grid-cols-2 gap-2 text-xs sm:text-sm text-purple-100/90 max-w-xs mx-auto md:mx-0">
                        <a href="{{ route('home') }}" class="transition hover:text-white hover:underline">Home</a>
                        <a href="{{ route('hub.index') }}" class="transition hover:text-white hover:underline">Jobs &amp; Insights</a>
                        <a href="{{ route('landing.courses') }}" class="transition hover:text-white hover:underline">Courses</a>
                        <a href="{{ route('landing.contact') }}" class="transition hover:text-white hover:underline">Contact</a>
                        <a href="{{ route('landing.instructors') }}" class="transition hover:text-white hover:underline">Network</a>
                        @auth
                            <a href="{{ route('dashboard') }}" class="transition hover:text-white hover:underline">Dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="transition hover:text-white hover:underline">Sign in</a>
                        @endauth
                    </div>
                </div>

                {{-- Contact Us --}}
                <div>
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-white">Contact us</h3>
                    <div class="mt-4 space-y-2.5 text-xs sm:text-sm text-purple-100/90">
                        <p class="flex items-center justify-center md:justify-start gap-2.5">
                            <i class="fa-solid fa-phone text-xs text-orange-300"></i>
                            <button type="button" @click="$dispatch('open-contact')" class="hover:text-white hover:underline cursor-pointer">+260 772 640 546</button>
                        </p>
                        <p class="flex items-center justify-center md:justify-start gap-2.5">
                            <i class="fa-solid fa-envelope text-xs text-orange-300"></i>
                            <a href="mailto:thinker.learn@gmail.com" class="hover:text-white hover:underline">thinker.learn@gmail.com</a>
                        </p>
                        <p class="flex items-start justify-center md:justify-start gap-2.5">
                            <i class="fa-solid fa-location-dot text-xs text-orange-300 mt-1 shrink-0"></i>
                            <span>Room FB12 First Floor, Queens Park, Livingstone - Zambia</span>
                        </p>
                    </div>
                </div>
            </div>

            <div class="mt-10 border-t border-white/15 pt-6 flex flex-col md:flex-row items-center justify-between gap-4 text-xs text-purple-200">
                <div class="flex flex-col md:flex-row items-center gap-2 md:gap-4 text-center md:text-left">
                    <p>Copyright &copy; {{ now()->year }} think.er HUB | All Rights Reserved</p>
                    <span class="hidden md:inline text-white/30">|</span>
                    <div class="flex items-center justify-center gap-2.5 whitespace-nowrap">
                        <a href="{{ route('landing.privacy') }}" class="hover:text-white hover:underline">Privacy</a>
                        <span class="text-white/40">|</span>
                        <a href="{{ route('landing.cookies') }}" class="hover:text-white hover:underline">Cookies</a>
                        <span class="text-white/40">|</span>
                        <a href="{{ route('landing.terms') }}" class="hover:text-white hover:underline">T&amp;Cs</a>
                    </div>
                </div>

                <div class="flex items-center gap-2.5">
                    <a href="#" class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white hover:text-[#3b0764]" aria-label="Facebook"><i class="fa-brands fa-facebook-f text-xs"></i></a>
                    <a href="#" class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white hover:text-[#3b0764]" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in text-xs"></i></a>
                    <a href="#" class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white hover:text-[#3b0764]" aria-label="YouTube"><i class="fa-brands fa-youtube text-xs"></i></a>
                </div>
            </div>
        </div>
    </footer>
</div>

<livewire:ai.public-chat-widget />
