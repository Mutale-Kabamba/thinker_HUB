<div class="contents lg:block lg:order-1">
    @if(!empty($courseCards) || !empty($recentScores) || $certificates->isNotEmpty())
        <div class="contents lg:mb-5 lg:grid lg:grid-cols-3 lg:gap-5">
            @if(!empty($courseCards))
                {{-- Resume Learning & Real-Time Course Progress (Self-Paced / SCORM Only) --}}
                <div id="tour-student-continue" class="order-2 lg:order-none lg:col-span-2 edtech-card rounded-3xl border border-[#ede9fe] bg-white p-4 sm:p-6 dark:border-[#2a2447] dark:bg-[#171329]">
                <div class="mb-3.5 sm:mb-4 flex items-center justify-between gap-2">
                    <div>
                        <h3 class="et-serif text-base sm:text-lg font-extrabold tracking-tight text-slate-900 dark:text-white">
                            Continue <span style="color: #7c3aed;">Learning</span>
                        </h3>
                        <p class="text-[11px] text-slate-500 dark:text-purple-200/70">Pick up right where you left off</p>
                    </div>
                    <a
                        href="{{ route('offline.library') }}"
                        class="inline-flex min-h-[40px] sm:min-h-[36px] items-center gap-1.5 rounded-full border border-[#ddd6fe] bg-[#f5f3ff] px-3.5 py-1.5 text-[11px] font-bold text-[#6d28d9] hover:bg-[#ede9fe] dark:border-purple-800 dark:bg-purple-950/60 dark:text-purple-200 transition shrink-0"
                    >
                        <span>Offline Library</span>
                    </a>
                </div>
                <div class="space-y-3">
                    @foreach($courseCards as $card)
                        <div
                            x-data="{
                                saving: false,
                                saved: false,
                                async saveOffline() {
                                    if (!window.ThinkerOffline || this.saving) return;
                                    this.saving = true;
                                    try {
                                        await window.ThinkerOffline.downloadCourse(@js($card['bundle_url']));
                                        this.saved = true;
                                    } catch (e) {
                                        console.warn('Offline save failed', e);
                                    } finally {
                                        this.saving = false;
                                    }
                                }
                            }"
                            class="flex flex-col gap-3 rounded-2xl border border-[#ede9fe] bg-[#f9f8fe] p-3.5 sm:flex-row sm:items-center sm:justify-between hover:border-[#c4b5fd] dark:border-[#2a2447] dark:bg-[#211c3a]/70 transition"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0 flex-wrap">
                                        <p class="truncate text-xs sm:text-sm font-bold text-slate-900 dark:text-white max-w-full">{{ $card['title'] }}</p>
                                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $card['delivery_mode'] === 'cohort' ? 'bg-purple-100/80 text-purple-800 dark:bg-purple-900/60 dark:text-purple-200' : ($card['delivery_mode'] === 'hybrid' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-orange-50 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300') }}">
                                            {{ $card['delivery_label'] }}
                                        </span>
                                    </div>
                                    @if($card['uses_classroom'] || $card['progress'] > 0)
                                        <span class="shrink-0 text-xs font-extrabold text-[#7c3aed] dark:text-purple-300 tabular-nums">{{ $card['progress'] }}%</span>
                                    @endif
                                </div>
                                @if($card['uses_classroom'] || $card['progress'] > 0)
                                    <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-purple-100 dark:bg-purple-950">
                                        <div class="h-full rounded-full transition-all duration-300" style="width: {{ min(100, $card['progress']) }}%; background: linear-gradient(90deg, #7c3aed 0%, #f97316 100%);"></div>
                                    </div>
                                @endif
                                @if($card['uses_classroom'] && $card['resume_lesson_title'])
                                    <p class="mt-1.5 truncate text-[11px] text-slate-500 dark:text-purple-200/70">Next: {{ $card['resume_lesson_title'] }}</p>
                                @elseif(!$card['uses_classroom'])
                                    <p class="mt-1.5 text-[11px] text-slate-500 dark:text-purple-200/70">Instructor-led sessions, materials, assignments &amp; quizzes</p>
                                @endif
                            </div>
                            <div class="flex shrink-0 items-center gap-2 w-full sm:w-auto">
                                @if($card['uses_classroom'] && $card['bundle_url'])
                                    <button
                                        type="button"
                                        x-on:click="saveOffline()"
                                        :disabled="saving"
                                        class="inline-flex min-h-[44px] sm:min-h-[38px] flex-1 sm:flex-initial items-center justify-center rounded-full border border-[#ddd6fe] bg-white px-3.5 py-2 text-xs font-bold text-[#6d28d9] hover:bg-[#f5f3ff] active:scale-[0.98] dark:border-purple-800 dark:bg-[#171329] dark:text-purple-200 transition cursor-pointer"
                                        x-text="saving ? 'Saving...' : (saved ? 'Saved' : 'Save Offline')"
                                    ></button>
                                @endif
                                @if($card['resume_url'])
                                    <a
                                        href="{{ $card['resume_url'] }}"
                                        class="et-btn-purple inline-flex min-h-[44px] sm:min-h-[38px] flex-1 sm:flex-initial shrink-0 items-center justify-center rounded-full px-4 py-2 text-xs font-bold text-white active:scale-[0.98] transition"
                                    >
                                        @if($card['uses_classroom'])
                                            {{ $card['is_completed'] ? 'Review' : 'Resume' }}
                                        @else
                                            Open Course Hub
                                        @endif
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Recent Scores & Certificates --}}
            <div id="tour-student-scores" class="order-7 lg:order-none {{ empty($courseCards) ? 'lg:col-span-3' : '' }} edtech-card rounded-3xl border border-[#ede9fe] bg-white p-4 sm:p-6 dark:border-[#2a2447] dark:bg-[#171329] space-y-4">
                <div>
                    <h3 class="et-serif mb-3 text-base font-extrabold tracking-tight text-slate-900 dark:text-white">Recent Scores</h3>
                    @forelse($recentScores as $item)
                        <div class="flex items-center justify-between py-2 text-xs border-b border-purple-50 last:border-0 dark:border-[#2a2447]">
                            <div class="min-w-0 pr-2">
                                <p class="truncate font-semibold text-slate-800 dark:text-slate-100">{{ $item['title'] }}</p>
                                <span class="text-[10px] uppercase tracking-wider text-slate-400">{{ $item['type'] }}</span>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $item['passed'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-orange-50 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' }}">
                                {{ $item['score'] }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">No quiz or SCORM scores yet.</p>
                    @endforelse
                </div>

                @if($certificates->isNotEmpty())
                    <div class="border-t border-purple-50 pt-3.5 dark:border-[#2a2447]">
                        <h3 class="et-serif mb-2 text-sm font-extrabold tracking-tight text-slate-900 dark:text-white">Certificates</h3>
                        <div class="space-y-1.5">
                            @foreach($certificates as $cert)
                                <a
                                    href="{{ route('filament.student.pages.certificates') }}"
                                    class="flex items-center justify-between rounded-2xl bg-[#f5f3ff] px-3.5 py-2 text-xs font-bold text-[#6d28d9] hover:bg-[#ede9fe] dark:bg-purple-950/50 dark:text-purple-200 transition"
                                >
                                    <span class="truncate">{{ $cert->course?->title ?? 'Certificate' }}</span>
                                    <span class="ml-2 shrink-0 underline">Download</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
