<div
    x-data="{
        lessonId: @js($lessonId),
        lessonCompleted: @js((bool) ($lessonCompleted ?? false)),
        wasCompletedOnLoad: @js((bool) ($lessonCompleted ?? false)),
        hasDispatchedCompletion: false,
        status: @js(($lessonCompleted ?? false) && !in_array($attempt?->lesson_status, ['completed', 'passed'], true) ? 'completed' : ($attempt?->lesson_status ?? 'not attempted')),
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
        isTerminalStatus(val) {
            const s = String(val || '').toLowerCase();
            return s === 'completed' || s === 'passed';
        },
        handleCompletedResult(data) {
            if (!data || !data.completed) return;
            this.lessonCompleted = true;
            if (!this.isTerminalStatus(this.status)) {
                this.status = 'completed';
            }
            this.cmiStore['cmi.core.lesson_status'] = this.status;
            this.cmiStore['cmi.completion_status'] = this.status;
            this.syncReviewUiInsideFrame();

            if (!this.wasCompletedOnLoad && !this.hasDispatchedCompletion) {
                this.hasDispatchedCompletion = true;
                if (document.fullscreenElement) {
                    document.exitFullscreen?.().catch(() => {});
                }
                window.dispatchEvent(new CustomEvent('scorm-completed'));
                if (window.Livewire && typeof window.Livewire.dispatch === 'function') {
                    window.Livewire.dispatch('scormCompleted', { lessonId: this.lessonId });
                }
            }
        },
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
                        lessonId: self.lessonId,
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
                if (localStepPct > 0 && !self.lessonCompleted && !self.isTerminalStatus(self.status)) {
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
                    if (data.lesson_status) {
                        if (self.lessonCompleted && !self.isTerminalStatus(data.lesson_status)) {
                            self.status = self.isTerminalStatus(self.status) ? self.status : 'completed';
                        } else {
                            self.status = data.lesson_status;
                        }
                    }
                    if (data.score_raw !== undefined && data.score_raw !== null) self.scoreRaw = data.score_raw;

                    const isCompletedNow = Boolean(data.completed || self.lessonCompleted || self.isTerminalStatus(self.status));
                    const serverPct = typeof data.progress_percent === 'number' ? data.progress_percent : 0;
                    const bestPct = isCompletedNow ? 100 : Math.max(serverPct, detectIframeStepPercent());
                    emitProgressEvent(bestPct, isCompletedNow);

                    self.handleCompletedResult({ ...data, completed: isCompletedNow });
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

            const safeSetStatus = (rawStr) => {
                const lower = rawStr.toLowerCase();
                if ((self.lessonCompleted || self.isTerminalStatus(self.status)) && !self.isTerminalStatus(lower)) {
                    const preserved = self.isTerminalStatus(self.status) ? self.status : 'completed';
                    self.status = preserved;
                    self.cmiStore['cmi.core.lesson_status'] = preserved;
                    self.cmiStore['cmi.completion_status'] = preserved;
                    self.dirtyCmi['cmi.core.lesson_status'] = preserved;
                    self.dirtyCmi['cmi.completion_status'] = preserved;
                    return preserved;
                }
                self.status = rawStr;
                self.cmiStore['cmi.core.lesson_status'] = rawStr;
                self.cmiStore['cmi.completion_status'] = rawStr;
                if (self.isTerminalStatus(lower)) {
                    self.lessonCompleted = true;
                }
                return rawStr;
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
                        safeSetStatus(str);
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
                        safeSetStatus(str);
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
                        if (data.lesson_status) {
                            if (self.lessonCompleted && !self.isTerminalStatus(data.lesson_status)) {
                                self.status = self.isTerminalStatus(self.status) ? self.status : 'completed';
                            } else {
                                self.status = data.lesson_status;
                            }
                        }
                        if (data.score_raw !== undefined && data.score_raw !== null) self.scoreRaw = data.score_raw;
                        self.handleCompletedResult(data);
                        return data;
                    });
                },
            };

            this.ready = true;
        },
        resetFromServer(detail) {
            if (!detail) return;
            this.status = 'not attempted';
            this.wasCompletedOnLoad = false;
            this.hasDispatchedCompletion = false;
            this.scoreRaw = null;
            this.location = '';
            this.suspendData = '';
            this.commitUrl = detail.commitUrl || this.commitUrl;
            this.xapiUrl = detail.xapiUrl || this.xapiUrl;
            this.dirtyCmi = {};
            this.cmiStore = {
                'cmi.core.lesson_status': 'not attempted',
                'cmi.completion_status': 'not attempted',
                'cmi.core.lesson_location': '',
                'cmi.location': '',
                'cmi.suspend_data': '',
                'cmi.core.score.raw': '',
                'cmi.score.raw': '',
                'cmi.core.student_name': @js(auth()->user()?->name ?? 'Learner'),
                'cmi.core.student_id': @js((string) (auth()->id() ?? '0')),
            };
            const frame = this.$refs.scormFrame;
            if (frame && this.launchUrl) {
                const sep = this.launchUrl.includes('?') ? '&' : '?';
                frame.src = this.launchUrl + sep + '_retake=' + Date.now();
            }
        },
        syncReviewUiInsideFrame() {
            try {
                const frame = this.$refs.scormFrame;
                const doc = frame?.contentDocument || frame?.contentWindow?.document;
                if (!doc) return;
                const btn = doc.getElementById('btn-complete-lesson');
                if (btn && this.lessonCompleted) {
                    btn.textContent = 'Completed · Next Lesson →';
                    btn.style.background = '#15803d';
                    btn.style.color = '#ffffff';
                    if (this.wasCompletedOnLoad && !btn.dataset.reviewBound) {
                        btn.dataset.reviewBound = '1';
                        btn.removeAttribute('onclick');
                        btn.addEventListener('click', (e) => {
                            e.preventDefault();
                            if (window.Livewire && typeof window.Livewire.dispatch === 'function') {
                                window.Livewire.dispatch('scormNextLesson', { lessonId: this.lessonId });
                            }
                        });
                    }
                }
            } catch (_) {}
        },
        setupFrameExperience() {
            try {
                const frame = this.$refs.scormFrame;
                if (!frame || frame.getAttribute('src') === 'about:blank') return;
                const doc = frame?.contentDocument || frame?.contentWindow?.document;
                if (!doc || !doc.head) return;

                if (!doc.getElementById('thinker-scorm-fullwidth')) {
                    const style = doc.createElement('style');
                    style.id = 'thinker-scorm-fullwidth';
                    style.textContent = `
                        html, body {
                            width: 100% !important;
                            max-width: 100% !important;
                            min-height: 100% !important;
                            margin: 0 !important;
                            box-sizing: border-box !important;
                        }
                        body > main,
                        body > section,
                        body > article,
                        body > div:not([class*='modal']):not([class*='toast']):not([class*='overlay']),
                        .container, .wrapper, .shell, .page, .course, .card-shell, #app, #root {
                            max-width: 100% !important;
                            width: 100% !important;
                            margin-left: 0 !important;
                            margin-right: 0 !important;
                            border-radius: 0 !important;
                        }
                        .video-theater {
                            width: 100% !important;
                            background: #000000 !important;
                        }
                        .video-theater video,
                        .video-theater iframe {
                            width: 100% !important;
                            max-height: 76vh !important;
                            display: block !important;
                            margin: 0 auto !important;
                            border: 0 !important;
                        }
                        video:fullscreen {
                            width: 100vw !important;
                            height: 100vh !important;
                            max-width: 100vw !important;
                            max-height: 100vh !important;
                            background: #000000 !important;
                            object-fit: contain !important;
                        }
                    `;
                    doc.head.appendChild(style);
                }

                // Separate video theater above details even for previously generated Studio SCO cards
                const scoCard = doc.querySelector('.sco-card');
                const mediaFrame = scoCard?.querySelector(':scope > .media-frame');
                if (scoCard && mediaFrame && !doc.querySelector('.video-theater')) {
                    const theater = doc.createElement('div');
                    theater.className = 'video-theater';
                    mediaFrame.style.borderRadius = '0';
                    mediaFrame.style.marginBottom = '0';
                    mediaFrame.style.maxHeight = '76vh';
                    theater.appendChild(mediaFrame);
                    const shell = doc.querySelector('.sco-shell');
                    if (shell && shell.parentNode) {
                        shell.parentNode.insertBefore(theater, shell);
                    }
                }

                // Auto-complete & dynamically autoload next lesson when a SCORM video ends
                const video = doc.querySelector('video');
                if (video && !video.dataset.thinkerCompletionBound) {
                    video.dataset.thinkerCompletionBound = '1';
                    video.addEventListener('ended', () => {
                        if (!this.lessonCompleted && !this.isTerminalStatus(this.status)) {
                            window.API?.LMSSetValue('cmi.core.lesson_status', 'completed');
                            window.API?.LMSSetValue('cmi.core.score.raw', '100');
                            window.API?.LMSCommit('');
                        }
                    });
                }

                this.syncReviewUiInsideFrame();
            } catch (_) {}
        },
        toggleFullscreen() {
            if (document.fullscreenElement) {
                document.exitFullscreen?.().catch(() => {});
                return;
            }

            try {
                const frame = this.$refs.scormFrame;
                const doc = frame?.contentDocument || frame?.contentWindow?.document;
                const video = doc?.querySelector('video');
                if (video) {
                    if (typeof video.requestFullscreen === 'function') {
                        video.requestFullscreen().catch(() => {});
                        return;
                    }
                    if (typeof video.webkitRequestFullscreen === 'function') {
                        video.webkitRequestFullscreen();
                        return;
                    }
                    if (typeof video.webkitEnterFullscreen === 'function') {
                        video.webkitEnterFullscreen();
                        return;
                    }
                }

                const embedFrame = doc?.querySelector('.media-frame iframe');
                if (embedFrame && typeof embedFrame.requestFullscreen === 'function') {
                    embedFrame.requestFullscreen().catch(() => {});
                    return;
                }

                if (frame && typeof frame.requestFullscreen === 'function') {
                    frame.requestFullscreen().catch(() => {});
                    return;
                }
            } catch (_) {}

            const fallback = this.$refs.scormFrame || this.$refs.scormStage;
            fallback?.requestFullscreen?.().catch(() => {});
        }
    }"
    x-ref="scormStage"
    @scorm-attempt-reset.window="resetFromServer($event.detail[0] || $event.detail)"
    class="flex w-full flex-col bg-[#0b1c22]"
>
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 bg-[#0b1c22] px-4 py-2 text-xs text-slate-300">
        <div class="flex items-center gap-2 min-w-0">
            <span class="rounded bg-purple-900/70 px-2 py-0.5 font-semibold uppercase tracking-wider text-purple-300 shrink-0">
                {{ strtoupper(str_replace('_', ' ', $package->standard)) }}
            </span>
            <span class="font-medium text-white truncate">{{ $package->title }}</span>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <template x-if="lessonCompleted">
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 px-2 py-0.5 text-[11px] font-bold text-emerald-300">
                    &#10003; Completed
                </span>
            </template>
            <span>Status: <strong :class="status === 'failed' ? 'text-rose-400' : 'text-emerald-400'" x-text="status"></strong></span>
            <template x-if="scoreRaw !== null && scoreRaw !== ''">
                <span>Score: <strong class="text-amber-300" x-text="scoreRaw"></strong></span>
            </template>
            <span x-show="saving" class="text-slate-400">Syncing...</span>
            <template x-if="status === 'failed' || status === 'completed' || status === 'passed'">
                <button
                    type="button"
                    wire:click="retakeAttempt"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1 rounded px-2.5 py-1 text-[11px] font-bold transition"
                    :class="status === 'failed' ? 'bg-amber-500 hover:bg-amber-400 text-slate-950' : 'border border-slate-700 bg-slate-800/80 hover:bg-slate-700 text-slate-200'"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span x-text="status === 'failed' ? 'Retake' : 'Restart'"></span>
                </button>
            </template>
            <button
                type="button"
                @click="toggleFullscreen()"
                title="Fullscreen Video / Content"
                class="inline-flex items-center gap-1 rounded border border-slate-700 bg-slate-800/80 px-2 py-1 text-[11px] font-medium text-slate-200 hover:bg-slate-700 hover:text-white transition"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                <span class="hidden sm:inline">Fullscreen</span>
            </button>
        </div>
    </div>

    <div class="relative w-full h-[calc(100dvh-9.5rem)] min-h-[540px] bg-white">
        <iframe
            x-ref="scormFrame"
            @load="setupFrameExperience()"
            :src="ready ? launchUrl : 'about:blank'"
            title="{{ $package->title }}"
            class="h-full w-full border-0 block"
            allow="autoplay; fullscreen"
            allowfullscreen
        ></iframe>
    </div>
</div>
