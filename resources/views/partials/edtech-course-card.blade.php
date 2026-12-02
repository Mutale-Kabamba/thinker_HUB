@php
    /** @var \App\Models\Course $course */
    $cardIndex = (int) ($cardIndex ?? 0);
    $courseImage = $course->course_image_url;
    $avgRating = (float) ($course->average_rating ?? ($course->ratings_avg_rating ?? 0));
    if ($avgRating <= 0) {
        $avgRating = 5.0;
    }
    $ratingCount = (int) ($course->review_count ?? ($course->ratings_count ?? 0));
    $studentsCount = (int) ($course->enrollments_count ?? 0);
    if ($studentsCount === 0) {
        $studentsCount = (int) ($course->selected_participants_count ?? 0);
    }
    $lessonsCount = (int) ($course->lessons_count ?? 0);
    $isOpenEnrollment = $course->is_open_enrollment !== false;
    $fullTitle = (string) $course->title;
    $displayTitle = \Illuminate\Support\Str::limit($fullTitle, 68);

    $badge = $course->getCatalogBadge($maxOpenStudents ?? 0, $newestCourseId ?? 0);
    $promoBadge = $course->getPromoBadge($activePromoFilter ?? null);
    $isFreeCourse = $course->isFreeCourse();
    $feeOptions = $isFreeCourse ? [] : $course->getFeeOptions();
    $hasMultipleOptions = count($feeOptions) > 1;

    $positiveOptionAmounts = array_values(array_filter(
        array_map(static fn (array $opt): float => (float) ($opt['amount'] ?? 0), $feeOptions),
        static fn (float $amt): bool => $amt > 0
    ));
    $startingFee = $isFreeCourse
        ? 0.0
        : (! empty($positiveOptionAmounts)
            ? (float) min($positiveOptionAmounts)
            : (float) $course->getNumericFee());

    $singleOptionParams = ! empty($feeOptions[0])
        ? ['course' => $course, 'track' => $feeOptions[0]['level'], 'mode' => $feeOptions[0]['category']]
        : ['course' => $course];
    if ($promoBadge) {
        $singleOptionParams['promo'] = $promoBadge['code'];
    } elseif (request()->filled('promo')) {
        $singleOptionParams['promo'] = strtoupper(trim((string) request('promo')));
    }

    $checkoutBaseParams = $promoBadge
        ? ['course' => $course->id, 'promo' => $promoBadge['code']]
        : (request()->filled('promo') ? ['course' => $course->id, 'promo' => strtoupper(trim((string) request('promo')))] : $course);

    $courseModalData = [
        'id' => $course->id,
        'title' => $course->title,
        'code' => $course->code,
        'checkoutUrl' => route('checkout.show', $checkoutBaseParams),
        'options' => $feeOptions,
    ];

    $courseShowUrl = route('landing.courses.show', [
        'course' => $course->id,
        'slug' => \Illuminate\Support\Str::slug($course->title ?: ($course->code ?: (string) $course->id)),
    ]);

    $palettes = [
        ['playBg' => '#10b981', 'pillBg' => '#7c3aed', 'pillText' => '#ffffff'],
        ['playBg' => '#06b6d4', 'pillBg' => '#f97316', 'pillText' => '#ffffff'],
        ['playBg' => '#8b5cf6', 'pillBg' => '#7c3aed', 'pillText' => '#ffffff'],
        ['playBg' => '#a855f7', 'pillBg' => '#f97316', 'pillText' => '#ffffff'],
        ['playBg' => '#f97316', 'pillBg' => '#7c3aed', 'pillText' => '#ffffff'],
        ['playBg' => '#3b82f6', 'pillBg' => '#f97316', 'pillText' => '#ffffff'],
    ];
    $accent = $palettes[$cardIndex % count($palettes)];

    $primaryInstructor = $course->instructors->first();
    $instructorName = $primaryInstructor?->name ?: ($course->instructor_label ?: $course->course_owner_label);
    $instructorAvatar = $primaryInstructor ? $primaryInstructor->getFilamentAvatarUrl() : null;
    $instructorRoleLabel = $course->code ?: 'Instructor';
@endphp

<article class="group bg-white rounded-3xl p-4 border border-slate-100 hover:-translate-y-1.5 transition-all duration-300 flex flex-col justify-between" style="box-shadow: 0 12px 32px -14px rgba(30, 27, 75, 0.08);">
    <div>
        {{-- Course Thumbnail --}}
        <div class="relative h-44 sm:h-48 overflow-hidden rounded-2xl bg-purple-50">
            <a href="{{ $courseShowUrl }}{{ $promoBadge ? '?promo=' . urlencode($promoBadge['code']) : '' }}" class="block w-full h-full">
                <img src="{{ $courseImage }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" alt="{{ $course->title }} image">
            </a>

            <div class="absolute top-2.5 left-2.5 flex flex-wrap items-center gap-1.5 max-w-[65%]">
                @if ($promoBadge)
                    <a href="{{ $courseShowUrl }}?promo={{ urlencode($promoBadge['code']) }}" class="inline-flex items-center gap-1 text-[10px] font-black px-2.5 py-0.5 rounded-full border shadow-xs" style="background-color: #f97316; color: #ffffff; border-color: #ea580c;" title="Use promo code {{ $promoBadge['code'] }} for {{ $promoBadge['discount'] }}">
                        <i class="{{ $promoBadge['icon'] }} text-[9px]" style="color: #fef08a;"></i>
                        <span>{{ $promoBadge['label'] }}</span>
                    </a>
                @elseif (! empty($badge['label']))
                    <span class="inline-flex items-center gap-1 rounded-full bg-white/95 backdrop-blur-xs px-2.5 py-0.5 text-[10px] font-extrabold text-slate-800 shadow-xs">
                        @if (! empty($badge['icon']))
                            <i class="{{ $badge['icon'] }} text-[9px]" style="color: #7c3aed;"></i>
                        @endif
                        <span>{{ $badge['label'] }}</span>
                    </span>
                @endif
            </div>

            {{-- High-Contrast Top-Right Price Pill --}}
            <div class="absolute top-2.5 right-2.5">
                @if ($startingFee > 0)
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-extrabold tabular-nums shadow-sm" style="background-color: #ffffff; color: #5b21b6; border: 1.5px solid #ddd6fe;">
                        {{ $hasMultipleOptions ? 'From ' : '' }}K{{ number_format($startingFee, 0) }}
                    </span>
                @elseif ($isOpenEnrollment)
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-extrabold shadow-sm" style="background-color: #ecfdf5; color: #047857; border: 1.5px solid #a7f3d0;">
                        Free
                    </span>
                @endif
            </div>

            @if ($promoBadge)
                <a href="{{ $courseShowUrl }}?promo={{ urlencode($promoBadge['code']) }}" class="hub-promo-strip absolute bottom-2 left-2.5 right-2.5 flex items-center justify-between gap-2 rounded-xl px-2.5 py-1 text-[10px] text-white" style="background: rgba(76, 29, 149, 0.92);">
                    <span class="font-bold flex items-center gap-1 truncate" style="color: #fde047;">
                        <i class="fa-solid fa-bolt text-[9px]"></i> {{ $promoBadge['discount'] }}
                    </span>
                    <span class="font-mono font-extrabold tracking-wider px-1.5 py-0.5 rounded text-[9px] shrink-0" style="background-color: rgba(255,255,255,0.16); color: #fde047;">
                        CODE: {{ $promoBadge['code'] }}
                    </span>
                </a>
            @endif
        </div>

        {{-- Lesson Pill + Star Rating Row --}}
        <div class="px-1 pt-4 pb-1">
            <div class="flex items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-white text-[8px]" style="background-color: {{ $accent['playBg'] }};">
                        <i class="fa-solid fa-play ml-0.5"></i>
                    </span>
                    @if ($lessonsCount > 0)
                        <span>{{ $lessonsCount }}x Lesson</span>
                    @else
                        <span>{{ ($course->isOngoing() && $course->activeIntake ? $course->activeIntake->formattedDateRange() : null) ?: ($course->timeline ?: 'Self-paced') }}</span>
                    @endif
                </span>

                <x-rating-stars :rating="$avgRating" :count="$ratingCount" size="xs" />
            </div>

            {{-- Course Title --}}
            <h3 class="et-serif mt-3 text-base sm:text-[17px] font-bold text-slate-900 group-hover:text-purple-700 transition-colors leading-snug line-clamp-2" title="{{ $fullTitle }}">
                <a href="{{ $courseShowUrl }}">
                    {{ $displayTitle }}
                </a>
            </h3>

            @if ($course->isOngoing() && $course->activeIntake)
                <p class="mt-1.5 text-[11px] font-semibold" style="color: #7c3aed;">
                    <i class="fa-regular fa-calendar-check mr-1 text-[10px]"></i>
                    Intake: {{ $course->activeIntake->name }}
                </p>
            @endif

            {{-- Instructor Mini Row --}}
            <div class="mt-3 flex items-center gap-2 min-w-0">
                <div class="h-7 w-7 shrink-0 rounded-full overflow-hidden bg-purple-100 flex items-center justify-center border border-purple-200/60">
                    @if ($instructorAvatar)
                        <img src="{{ $instructorAvatar }}" alt="{{ $instructorName }}" class="h-full w-full object-cover" onerror="this.style.display='none'">
                    @else
                        <span class="text-[10px] font-extrabold" style="color: #6d28d9;">{{ strtoupper(substr((string) $instructorName, 0, 2)) }}</span>
                    @endif
                </div>
                <div class="min-w-0 text-[11px] text-slate-500 truncate">
                    @if ($primaryInstructor)
                        <a href="{{ route('landing.instructors.show', ['instructor' => $primaryInstructor->id, 'slug' => \Illuminate\Support\Str::slug($primaryInstructor->name ?: (string) $primaryInstructor->id)]) }}" class="font-bold text-slate-700 hover:text-purple-700 transition">
                            {{ $instructorName }}
                        </a>
                    @else
                        <span class="font-bold text-slate-700">{{ $instructorName }}</span>
                    @endif
                    <span class="mx-1 text-slate-300">&middot;</span>
                    <span>{{ $studentsCount }} {{ \Illuminate\Support\Str::plural('student', $studentsCount) }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Prominent Amount + Enroll Footer Bar --}}
    <div class="mt-3.5 pt-3 border-t border-slate-100 flex items-center justify-between gap-2 px-1">
        <div class="min-w-0">
            @if ($startingFee > 0)
                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 leading-none">
                    {{ $hasMultipleOptions ? 'Starting From' : 'Course Fee' }}
                </span>
                <span class="mt-1 inline-block text-lg sm:text-xl font-extrabold tabular-nums leading-none" style="color: #7c3aed;">
                    K{{ number_format($startingFee, 0) }}
                </span>
            @elseif ($isOpenEnrollment)
                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 leading-none">Tuition</span>
                <span class="mt-1 inline-block text-lg font-extrabold leading-none" style="color: #10b981;">Free</span>
            @else
                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 leading-none">Access</span>
                <span class="mt-1 inline-block text-xs font-extrabold text-slate-600 leading-none">Selected Cohort</span>
            @endif
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
            <a
                href="{{ $courseShowUrl }}"
                class="inline-flex items-center justify-center rounded-full border border-purple-200 bg-purple-50/50 px-3 py-1.5 text-[11px] font-bold hover:bg-purple-100 transition"
                style="color: #6d28d9;"
            >
                Details
            </a>
            @if ($isOpenEnrollment)
                @if ($hasMultipleOptions)
                    <button
                        type="button"
                        onclick="window.openCourseOptionModal(@js($courseModalData))"
                        @click.prevent="window.openCourseOptionModal(@js($courseModalData))"
                        class="inline-flex items-center justify-center rounded-full px-4 py-1.5 text-[11px] font-bold transition hover:opacity-90 cursor-pointer shadow-xs"
                        style="background-color: {{ $accent['pillBg'] }}; color: {{ $accent['pillText'] }};"
                    >
                        Enroll
                    </button>
                @else
                    <a
                        href="{{ $startingFee > 0 ? route('checkout.show', $singleOptionParams) : route('register', ['course' => $course->id]) }}"
                        class="inline-flex items-center justify-center rounded-full px-4 py-1.5 text-[11px] font-bold transition hover:opacity-90 shadow-xs"
                        style="background-color: {{ $accent['pillBg'] }}; color: {{ $accent['pillText'] }};"
                    >
                        {{ $startingFee > 0 ? 'Enroll' : 'Enroll Free' }}
                    </a>
                @endif
            @endif
        </div>
    </div>
</article>
