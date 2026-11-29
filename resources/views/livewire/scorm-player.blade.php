<div
    x-data="{
        status: @js($attempt?->lesson_status ?? 'not attempted'),
        scoreRaw: @js($attempt?->score_raw),
        location: @js($attempt?->lesson_location ?? ''),
        suspendData: @js($attempt?->suspend_data ?? ''),
        commitUrl: @js($commitUrl),
        xapiUrl: @js($xapiUrl),
        csrfToken: @js(csrf_token()),
        cmiStore: {},
        dirtyCmi: {},
        saving: false,
        ready: false,
        launchUrl: @js($launchUrl),
        init() {
            this.cmiStore = {
                'cmi.core.lesson_status': this.status,
                'cmi.completion_status': this.status,
                'cmi.core.lesson_location': this.location || '',
                'cmi.location': this.location || '',
                'cmi.suspend_data': this.suspendData || '',
                'cmi.core.score.raw': this.scoreRaw !== null ? String(this.scoreRaw) : '',
                'cmi.score.raw': this.scoreRaw !== null ? String(this.scoreRaw) : '',
                'cmi.core.student_name': @js(auth()->user()?->name ?? 'Learner'),
                'cmi.core.student_id': @js((string) (auth()->id() ?? '0')),
            };

            const self = this;
            const detectIframeStepPercent = () => {
                try {
                    const frame = self.$refs.scormFrame;
                    const doc = frame?.contentDocument || frame?.contentWindow?.document;
                    const text = doc?.body?.innerText || '';
                    const match = text.match(/\b(?:step|slide|page|section)\s+(\d+)\s+of\s+(\d+)\b/i);
                    if (match) {
                        const cur = parseInt(match[1], 10);
                        const tot = parseInt(match[2], 10);
                        if (tot > 0 && cur > 0) {
                            return Math.min(99, Math.round((cur / tot) * 100));
                        }
                    }
                } catch (_) {}
                return 0;
            };

            const emitProgressEvent = (progressPercent, completed) => {
                window.dispatchEvent(new CustomEvent('scorm-progress-updated', {
                    detail: {
                        lessonId: @js($lessonId),
                        progressPercent: completed ? 100 : Math.max(0, Math.min(99, Number(progressPercent || 0))),
                        status: self.status,
                        scoreRaw: self.scoreRaw,
                        completed: Boolean(completed),
                    },
                }));
            };

            const commitToServer = () => {
                if (!self.commitUrl) return 'false';
                const payloadCmi = Object.keys(self.dirtyCmi).length > 0 ? { ...self.dirtyCmi } : { ...self.cmiStore };
                self.dirtyCmi = {};
                self.saving = true;

                // Optimistically update the top progress ring immediately from iframe step indicator if available
                const localStepPct = detectIframeStepPercent();
                if (localStepPct > 0 && self.status !== 'passed' && self.status !== 'completed') {
                    emitProgressEvent(localStepPct, false);
                }

                fetch(self.commitUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': self.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ cmi: payloadCmi }),
                })
                .then(r => {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    return r.json();
                })
                .then(data => {
                    if (data.lesson_status) self.status = data.lesson_status;
                    if (data.score_raw !== undefined && data.score_raw !== null) self.scoreRaw = data.score_raw;

                    const serverPct = typeof data.progress_percent === 'number' ? data.progress_percent : 0;
                    const bestPct = data.completed ? 100 : Math.max(serverPct, detectIframeStepPercent());
                    emitProgressEvent(bestPct, Boolean(data.completed));

                    if (data.completed) {
                        window.dispatchEvent(new CustomEvent('scorm-completed'));
                        if (window.Livewire && typeof window.Livewire.dispatch === 'function') {
                            window.Livewire.dispatch('scormCompleted');
                        }
                    }
                })
                .catch(() => {
                    if (window.ThinkerOffline && @js($attempt?->id)) {
                        window.ThinkerOffline.queueAction('scorm_commit', {
                            attempt_id: @js($attempt?->id),
                            cmi: payloadCmi,
                        }).catch(() => {});
                    }
                })
                .finally(() => { self.saving = false; });
                return 'true';
            };

            // SCORM 1.2 Runtime API
            window.API = {
                LMSInitialize: () => 'true',
                LMSFinish: () => commitToServer(),
                LMSGetValue: (el) => self.cmiStore[el] ?? '',
                LMSSetValue: (el, val) => {
                    const str = String(val ?? '');
                    self.cmiStore[el] = str;
                    self.dirtyCmi[el] = str;
                    if (el === 'cmi.core.lesson_status') {
                        self.status = str;
                        self.cmiStore['cmi.completion_status'] = str;
                    }
                    if (el === 'cmi.core.score.raw') {
                        self.scoreRaw = str;
                        self.cmiStore['cmi.score.raw'] = str;
                    }
                    if (el === 'cmi.core.lesson_location') {
                        self.location = str;
                        self.cmiStore['cmi.location'] = str;
                    }
                    return 'true';
                },
                LMSCommit: () => commitToServer(),
                LMSGetLastError: () => '0',
                LMSGetErrorString: () => 'No error',
                LMSGetDiagnostic: () => '',
            };

            // SCORM 2004 Runtime API
            window.API_1484_11 = {
                Initialize: () => 'true',
                Terminate: () => commitToServer(),
                GetValue: (el) => self.cmiStore[el] ?? '',
                SetValue: (el, val) => {
                    const str = String(val ?? '');
                    self.cmiStore[el] = str;
                    self.dirtyCmi[el] = str;
                    if (el === 'cmi.completion_status' || el === 'cmi.success_status') {
                        self.status = str;
                        self.cmiStore['cmi.core.lesson_status'] = str;
                    }
                    if (el === 'cmi.score.raw') {
                        self.scoreRaw = str;
                        self.cmiStore['cmi.core.score.raw'] = str;
                    }
                    if (el === 'cmi.location') {
                        self.location = str;
                        self.cmiStore['cmi.core.lesson_location'] = str;
                    }
                    return 'true';
                },
                Commit: () => commitToServer(),
                GetLastError: () => '0',
                GetErrorString: () => 'No error',
                GetDiagnostic: () => '',
            };

            // xAPI Statement Emitter
            window.thinkerXapi = {
                sendStatement: (statement) => {
                    if (!self.xapiUrl) return Promise.resolve(null);
                    return fetch(self.xapiUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': self.csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify(statement),
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.lesson_status) self.status = data.lesson_status;
                        if (data.score_raw !== undefined && data.score_raw !== null) self.scoreRaw = data.score_raw;
                        if (data.completed && window.Livewire && typeof window.Livewire.dispatch === 'function') {
                            window.Livewire.dispatch('scormCompleted');
                        }
                        return data;
                    });
                },
            };

            this.ready = true;
        },
        toggleFullscreen() {
            const el = this.$refs.scormStage;
            if (!el) return;
            if (!document.fullscreenElement) {
                el.requestFullscreen?.().catch(() => {});
            } else {
                document.exitFullscreen?.().catch(() => {});
            }
        }
    }"
    x-ref="scormStage"
    class="flex w-full flex-col bg-[#0b1c22]"
>
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 bg-[#0b1c22] px-4 py-2 text-xs text-slate-300">
        <div class="flex items-center gap-2 min-w-0">
            <span class="rounded bg-teal-900/70 px-2 py-0.5 font-semibold uppercase tracking-wider text-teal-300 shrink-0">
                {{ strtoupper(str_replace('_', ' ', $package->standard)) }}
            </span>
            <span class="font-medium text-white truncate">{{ $package->title }}</span>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <span>Status: <strong class="text-emerald-400" x-text="status"></strong></span>
            <template x-if="scoreRaw !== null && scoreRaw !== ''">
                <span>Score: <strong class="text-amber-300" x-text="scoreRaw"></strong></span>
            </template>
            <span x-show="saving" class="text-slate-400">Syncing...</span>
            <button
                type="button"
                @click="toggleFullscreen()"
                title="Toggle Fullscreen"
                class="inline-flex items-center gap-1 rounded border border-slate-700 bg-slate-800/80 px-2 py-1 text-[11px] font-medium text-slate-200 hover:bg-slate-700 hover:text-white transition"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                <span class="hidden sm:inline">Fullscreen</span>
            </button>
        </div>
    </div>

    <div class="relative w-full h-[calc(100dvh-9.5rem)] min-h-[540px] bg-[#0f172a]">
        <iframe
            x-ref="scormFrame"
            :src="ready ? launchUrl : 'about:blank'"
            title="{{ $package->title }}"
            class="h-full w-full border-0 block"
            allow="autoplay; fullscreen"
            allowfullscreen
        ></iframe>
    </div>
</div>
