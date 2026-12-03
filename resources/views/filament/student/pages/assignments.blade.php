<x-filament-panels::page>
    @php
        $assignMeta = collect($assignments)->map(static fn (array $a): array => [
            'id' => (int) $a['id'],
            'q' => strtolower(trim(($a['name'] ?? '') . ' ' . ($a['course'] ?? '') . ' ' . ($a['scope'] ?? ''))),
            'course' => (string) ($a['course'] ?? ''),
            'status' => in_array($a['status'], ['Graded', 'Checked'], true) ? 'graded' : ($a['status'] === 'Submitted' ? 'submitted' : 'pending'),
        ])->values()->all();
        $assignCourses = collect($assignments)->pluck('course')->filter()->unique()->sort()->values()->all();
    @endphp
    <div x-data="{
        ...window.documentViewer(),
        expanded: null,
        panel: null,
        search: '',
        statusFilter: 'all',
        courseFilter: '',
        meta: @js($assignMeta),
        toggle(id, p) {
            if (this.expanded === id && this.panel === p) { this.expanded = null; this.panel = null; }
            else { this.expanded = id; this.panel = p; }
        },
        matches(item) {
            const q = this.search.trim().toLowerCase();
            if (q && !item.q.includes(q)) return false;
            if (this.statusFilter !== 'all' && item.status !== this.statusFilter) return false;
            if (this.courseFilter && item.course !== this.courseFilter) return false;
            return true;
        },
        matchesId(id) {
            const item = this.meta.find(m => m.id === id);
            return item ? this.matches(item) : true;
        },
        get filteredCount() {
            return this.meta.filter(m => this.matches(m)).length;
        },
        resetFilters() {
            this.search = '';
            this.statusFilter = 'all';
            this.courseFilter = '';
        }
    }">
    <div class="hub-shell">
        <section class="hub-card" style="padding:0.75rem 1rem;">
            <p class="hub-eyebrow">Assignment Workspace</p>
            <h2 class="hub-title" style="font-size:1.05rem;">Assignments</h2>
            <p class="hub-copy" style="margin-top:0.2rem;">View details, download files, submit work, and check grades.</p>
        </section>

        {{-- Minimal Segmented Search & Status Filter Bar --}}
        <div class="hub-toolbar !flex-col lg:!flex-row !items-stretch lg:!items-center">
            <div class="flex items-center gap-1.5 w-full lg:flex-1 min-w-0">
                <div class="hub-search-wrap !min-w-0 flex-1">
                    <x-heroicon-o-magnifying-glass class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" />
                    <input type="text" x-model="search" placeholder="Search assignments..." class="hub-search-input">
                    <button type="button" x-show="search.length > 0" x-cloak @click="search = ''" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 inline-flex items-center justify-center w-5 h-5 rounded-full text-slate-400 hover:text-slate-700 hover:bg-purple-100 transition cursor-pointer">
                        <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
                    </button>
                </div>

                @if (count($assignCourses) > 1)
                    <select x-model="courseFilter" aria-label="Filter by course" class="hub-toolbar-select shrink-0 rounded-full border border-[#ddd6fe] dark:border-[#2a2447] bg-[#f9f8fe] dark:bg-[#1f1938] px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-200 focus:border-[#7c3aed] focus:outline-none">
                        <option value="">All Courses</option>
                        @foreach ($assignCourses as $cName)
                            <option value="{{ $cName }}">{{ $cName }}</option>
                        @endforeach
                    </select>
                @endif

                <span class="hidden sm:inline shrink-0 text-[11px] font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap tabular-nums px-1">
                    <span x-text="filteredCount"></span>/<span x-text="meta.length"></span>
                </span>

                <button type="button" x-show="search !== '' || statusFilter !== 'all' || courseFilter !== ''" x-cloak @click="resetFilters()" class="shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-full border border-[#ddd6fe] bg-white text-slate-500 hover:text-slate-800 cursor-pointer" title="Reset filters">
                    <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
                </button>
            </div>

            <div class="grid grid-cols-4 lg:flex items-center gap-0.5 lg:gap-1.5 bg-[#f2effb] dark:bg-[#1f1938] lg:bg-transparent p-1 lg:p-0 rounded-xl lg:rounded-none">
                <button type="button" @click="statusFilter = 'all'" :class="statusFilter === 'all' ? 'is-active' : ''" class="hub-filter-chip">
                    <span>All</span>
                    <span class="opacity-65 font-semibold tabular-nums" x-text="meta.length"></span>
                </button>
                <button type="button" @click="statusFilter = 'pending'" :class="statusFilter === 'pending' ? 'is-active' : ''" class="hub-filter-chip">
                    <span>Pending</span>
                    <span class="opacity-65 font-semibold tabular-nums" x-text="meta.filter(m => m.status === 'pending').length"></span>
                </button>
                <button type="button" @click="statusFilter = 'submitted'" :class="statusFilter === 'submitted' ? 'is-active' : ''" class="hub-filter-chip">
                    <span>Sent</span>
                    <span class="opacity-65 font-semibold tabular-nums" x-text="meta.filter(m => m.status === 'submitted').length"></span>
                </button>
                <button type="button" @click="statusFilter = 'graded'" :class="statusFilter === 'graded' ? 'is-active' : ''" class="hub-filter-chip">
                    <span>Graded</span>
                    <span class="opacity-65 font-semibold tabular-nums" x-text="meta.filter(m => m.status === 'graded').length"></span>
                </button>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- DESKTOP TABLE (hidden on mobile) --}}
        {{-- ============================================================ --}}
        <div class="hub-card hub-desktop-only" style="padding:0;overflow:hidden;">
            <table class="hub-table" style="width:100%;border-collapse:collapse;font-size:0.8rem;">
                <thead>
                    <tr style="background:var(--hub-surface);border-bottom:2px solid var(--hub-border);">
                        <th style="padding:0.5rem 0.75rem;text-align:left;">Assignment</th>
                        <th style="padding:0.5rem 0.5rem;text-align:left;">Due</th>
                        <th style="padding:0.5rem 0.5rem;text-align:center;">Status</th>
                        <th style="padding:0.5rem 0.5rem;text-align:center;">Grade</th>
                        <th style="padding:0.5rem 0.75rem;text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assignments as $assignment)
                        {{-- Table Row --}}
                        <tr x-show="matchesId({{ (int) $assignment['id'] }})" style="border-bottom:1px solid var(--hub-border);">
                            <td style="padding:0.55rem 0.75rem;">
                                <p style="margin:0;font-weight:600;color:var(--hub-ink);">{{ $assignment['name'] }}</p>
                                <p style="margin:0.15rem 0 0;font-size:0.74rem;color:var(--hub-muted);">{{ $assignment['course'] }} &middot; {{ $assignment['scope'] }}</p>
                            </td>
                            <td style="padding:0.55rem 0.5rem;color:var(--hub-muted);white-space:nowrap;">{{ $assignment['due'] }}</td>
                            <td style="padding:0.55rem 0.5rem;text-align:center;">
                                <span class="hub-chip {{ in_array($assignment['status'], ['Graded','Checked']) ? 'hub-chip-green' : ($assignment['status'] === 'Submitted' ? 'hub-chip-blue' : 'hub-chip-amber') }}" style="font-size:0.7rem;">{{ $assignment['status'] }}</span>
                            </td>
                            <td style="padding:0.55rem 0.5rem;text-align:center;font-weight:700;color:{{ $assignment['grade'] !== null ? '#15803d' : 'var(--hub-muted)' }};">{{ $assignment['grade'] !== null ? $assignment['grade'] . '%' : '-' }}</td>
                            <td style="padding:0.55rem 0.75rem;text-align:right;">
                                <div style="display:flex;gap:0.35rem;justify-content:flex-end;flex-wrap:wrap;">
                                    @if (!empty($assignment['file_paths']))
                                        @if (count($assignment['file_paths']) === 1)
                                            <button type="button" @click="openViewer(@js(route('file.view', ['type' => 'assignment', 'id' => $assignment['id'], 'index' => 0])), @js($assignment['name'] . '.' . pathinfo($assignment['file_paths'][0], PATHINFO_EXTENSION)))" style="background:none;border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:#0e7490;font-weight:600;transition:background 0.15s;" onmouseover="this.style.background='#ecfeff'" onmouseout="this.style.background='none'" title="View file">View</button>
                                            <button type="button" wire:click="downloadFile({{ $assignment['id'] }}, 0)" style="background:none;border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:#6d28d9;font-weight:600;transition:background 0.15s;" onmouseover="this.style.background='#f5f3ff'" onmouseout="this.style.background='none'" title="Download file">Download</button>
                                        @else
                                            <button type="button" @click="toggle({{ $assignment['id'] }}, 'details')" style="background:none;border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:#0e7490;font-weight:600;transition:background 0.15s;" onmouseover="this.style.background='#ecfeff'" onmouseout="this.style.background='none'" title="View attached files">{{ count($assignment['file_paths']) }} Files</button>
                                        @endif
                                    @endif
                                    @if (!empty($assignment['is_graded']))
                                        <button type="button" disabled style="background:var(--hub-surface-soft, rgba(148,163,184,0.12));border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:not-allowed;color:var(--hub-muted);opacity:0.55;font-weight:600;" title="Assignment is graded — submissions locked">Submit</button>
                                    @else
                                        <button type="button" @click="toggle({{ $assignment['id'] }}, 'submit')" :style="expanded === {{ $assignment['id'] }} && panel === 'submit' ? 'background:#7c3aed;color:#fff;border-color:#7c3aed;' : ''" style="background:none;border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:#7c3aed;font-weight:600;transition:all 0.15s;" title="Submit work">Submit</button>
                                    @endif
                                    <button type="button" @click="toggle({{ $assignment['id'] }}, 'details')" :style="expanded === {{ $assignment['id'] }} && panel === 'details' ? 'background:#475569;color:#fff;border-color:#475569;' : ''" style="background:none;border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:#475569;font-weight:600;transition:all 0.15s;" title="View details">Details</button>
                                </div>
                            </td>
                        </tr>

                        {{-- Expandable Details Panel --}}
                        <tr x-show="expanded === {{ $assignment['id'] }} && panel === 'details' && matchesId({{ (int) $assignment['id'] }})" x-cloak x-collapse>
                            <td colspan="5" style="padding:0;">
                                <div style="padding:0.85rem 1rem;background:var(--hub-surface);border-bottom:2px solid var(--hub-border);">
                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.5rem;">
                                        <h4 style="margin:0;font-size:0.88rem;font-weight:700;color:var(--hub-ink);">{{ $assignment['name'] }}</h4>
                                        <button @click="expanded = null; panel = null;" style="background:none;border:none;cursor:pointer;color:var(--hub-muted);font-size:1.1rem;line-height:1;" title="Close">&times;</button>
                                    </div>

                                    @if (!empty($assignment['description']))
                                        <div style="padding:0.55rem 0.75rem;background:#fff;border:1px solid var(--hub-border);border-radius:8px;margin-bottom:0.5rem;">
                                            <p style="margin:0;font-size:0.76rem;font-weight:600;color:var(--hub-ink);text-transform:uppercase;letter-spacing:0.03em;">Description</p>
                                            <p style="margin:0.25rem 0 0;font-size:0.82rem;color:var(--hub-muted);white-space:pre-line;">{{ $assignment['description'] }}</p>
                                        </div>
                                    @endif

                                    {{-- Assignment Prompt Files --}}
                                    @if (!empty($assignment['file_paths']))
                                        <div style="padding:0.55rem 0.75rem;background:#fff;border:1px solid var(--hub-border);border-radius:8px;margin-bottom:0.5rem;">
                                            <p style="margin:0 0 0.35rem;font-size:0.76rem;font-weight:600;color:var(--hub-ink);text-transform:uppercase;letter-spacing:0.03em;">Assignment Document(s)</p>
                                            <div style="display:flex;flex-direction:column;gap:0.35rem;">
                                                @foreach ($assignment['file_paths'] as $fIdx => $fPath)
                                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;padding:0.25rem 0.4rem;border-radius:6px;background:var(--hub-surface);">
                                                        <span style="font-size:0.8rem;color:var(--hub-ink);display:flex;align-items:center;gap:0.35rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                                            <x-heroicon-o-document-text style="width:0.95rem;height:0.95rem;color:#0e7490;flex-shrink:0;" />
                                                            {{ basename($fPath) }}
                                                        </span>
                                                        <div style="display:flex;gap:0.3rem;flex-shrink:0;">
                                                            <button type="button" @click="openViewer(@js(route('file.view', ['type' => 'assignment', 'id' => $assignment['id'], 'index' => $fIdx])), @js(basename($fPath)))" style="background:none;border:1px solid var(--hub-border);border-radius:4px;padding:0.15rem 0.4rem;font-size:0.7rem;cursor:pointer;color:#0e7490;font-weight:600;">View</button>
                                                            <button type="button" wire:click="downloadFile({{ $assignment['id'] }}, {{ $fIdx }})" style="background:none;border:1px solid var(--hub-border);border-radius:4px;padding:0.15rem 0.4rem;font-size:0.7rem;cursor:pointer;color:#6d28d9;font-weight:600;">Download</button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Grade & Status --}}
                                    @if (in_array($assignment['status'], ['Graded', 'Checked']))
                                        <div style="padding:0.55rem 0.75rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;margin-bottom:0.5rem;">
                                            <div style="display:flex;gap:1.2rem;align-items:center;flex-wrap:wrap;">
                                                @if ($assignment['grade'] !== null)
                                                    <div>
                                                        <p style="margin:0;font-size:0.7rem;font-weight:600;color:#166534;text-transform:uppercase;">Grade</p>
                                                        <p style="margin:0;font-size:1.15rem;font-weight:800;color:#15803d;">{{ $assignment['grade'] }}%</p>
                                                    </div>
                                                @endif
                                                <div>
                                                    <p style="margin:0;font-size:0.7rem;font-weight:600;color:#166534;text-transform:uppercase;">Status</p>
                                                    <p style="margin:0;font-size:0.84rem;font-weight:600;color:#15803d;">{{ $assignment['status'] }}</p>
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Submitted Attachments --}}
                                    @if ($assignment['status'] !== 'Not submitted')
                                        @php
                                            $subFiles = !empty($assignment['submission']['files']) ? $assignment['submission']['files'] : (!empty($assignment['submission']['file']) ? [$assignment['submission']['file']] : []);
                                        @endphp
                                        @if (!empty($subFiles) || !empty($assignment['submission']['link']) || !empty($assignment['submission']['video']))
                                            <div style="padding:0.55rem 0.75rem;background:#fff;border:1px solid var(--hub-border);border-radius:8px;margin-bottom:0.5rem;">
                                                <p style="margin:0 0 0.3rem;font-size:0.76rem;font-weight:600;color:var(--hub-ink);text-transform:uppercase;letter-spacing:0.03em;">Your Submission</p>
                                                @if (!empty($subFiles) && !empty($assignment['submission']['id']))
                                                    <div style="display:flex;flex-direction:column;gap:0.25rem;margin-bottom:0.35rem;">
                                                        @foreach ($subFiles as $sfIdx => $sfPath)
                                                            <p style="margin:0.1rem 0;font-size:0.8rem;display:flex;align-items:center;gap:0.35rem;">
                                                                <x-heroicon-o-document-text style="width:0.95rem;height:0.95rem;color:#0e7490;flex-shrink:0;" />
                                                                <a href="#" @click.prevent="openViewer(@js(route('file.view', ['type' => 'submission', 'id' => $assignment['submission']['id'], 'index' => $sfIdx])), @js(basename($sfPath)))" style="color:#0e7490;text-decoration:underline;cursor:pointer;">
                                                                    {{ basename($sfPath) }}
                                                                </a>
                                                                <button type="button" wire:click="downloadSubmissionFile({{ $assignment['id'] }}, {{ $sfIdx }})" style="background:none;border:none;color:#6d28d9;cursor:pointer;font-size:0.72rem;padding:0 0.2rem;text-decoration:underline;">(Download)</button>
                                                            </p>
                                                        @endforeach
                                                    </div>
                                                @endif
                                                @if (!empty($assignment['submission']['link']))
                                                    <p style="margin:0.15rem 0;font-size:0.8rem;display:flex;align-items:center;gap:0.35rem;">
                                                        <x-heroicon-o-link style="width:0.95rem;height:0.95rem;color:#0e7490;" />
                                                        <a href="{{ $assignment['submission']['link'] }}" target="_blank" rel="noopener" style="color:#0e7490;text-decoration:underline;">{{ Str::limit($assignment['submission']['link'], 60) }}</a>
                                                    </p>
                                                @endif
                                                @if (!empty($assignment['submission']['video']))
                                                    <p style="margin:0.15rem 0;font-size:0.8rem;display:flex;align-items:center;gap:0.35rem;">
                                                        <x-heroicon-o-video-camera style="width:0.95rem;height:0.95rem;color:#0e7490;" />
                                                        <a href="{{ $assignment['submission']['video'] }}" target="_blank" rel="noopener" style="color:#0e7490;text-decoration:underline;">{{ Str::limit($assignment['submission']['video'], 60) }}</a>
                                                    </p>
                                                @endif
                                            </div>
                                        @endif
                                    @endif

                                    <p style="margin:0;font-size:0.74rem;color:var(--hub-muted);">Submitted: {{ $assignment['submitted_at'] ?: 'Not yet' }}</p>
                                </div>
                            </td>
                        </tr>

                        {{-- Expandable Submit Panel --}}
                        <tr x-show="expanded === {{ $assignment['id'] }} && panel === 'submit' && matchesId({{ (int) $assignment['id'] }})" x-cloak x-collapse>
                            <td colspan="5" style="padding:0;">
                                <div style="padding:0.85rem 1rem;background:var(--hub-surface);border-bottom:2px solid var(--hub-border);">
                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.5rem;">
                                        <h4 style="margin:0;font-size:0.88rem;font-weight:700;color:var(--hub-ink);">
                                            {{ $assignment['status'] === 'Not submitted' ? 'Submit Work' : 'Resubmit / Update' }} — {{ $assignment['name'] }}
                                        </h4>
                                        <button @click="expanded = null; panel = null;" style="background:none;border:none;cursor:pointer;color:var(--hub-muted);font-size:1.1rem;line-height:1;" title="Close">&times;</button>
                                    </div>
                                    @if (!empty($assignment['retake_allowed']))
                                        <div style="padding:0.5rem 0.75rem;background:#eff6ff;border:1px solid #bfdbfe;border-radius:6px;font-size:0.8rem;color:#1e40af;margin-bottom:0.6rem;">
                                            <strong>⭐ 2nd Chance Granted:</strong> Your instructor has granted you another chance to submit this assignment. (Recorded grade capped at passing mark).
                                        </div>
                                    @endif
                                    @if (!empty($assignment['is_graded']))
                                        <div style="padding:0.5rem 0.75rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:6px;font-size:0.8rem;color:#166534;margin-bottom:0.6rem;">
                                            <strong>Graded:</strong> This assignment has already been graded{{ $assignment['grade'] !== null ? ' (' . $assignment['grade'] . '%)' : '' }}. Further submissions and changes are locked.
                                        </div>
                                        <div style="display:flex;gap:0.45rem;flex-wrap:wrap;">
                                            <button type="button" disabled class="hub-btn" style="font-size:0.8rem;padding:0.35rem 1rem;background:var(--hub-surface-soft, rgba(148,163,184,0.15));color:var(--hub-muted);opacity:0.55;cursor:not-allowed;border:1px solid var(--hub-border);">Submit</button>
                                            <button type="button" @click="expanded = null; panel = null;" class="hub-btn hub-btn-secondary" style="font-size:0.8rem;padding:0.35rem 1rem;">Close</button>
                                        </div>
                                    @else
                                        <div style="display:flex;flex-direction:column;gap:0.45rem;">
                                            <textarea wire:model.defer="submissionDrafts.{{ $assignment['id'] }}.text" class="hub-textarea" placeholder="Write your response here..." style="min-height:80px;font-size:0.82rem;"></textarea>
                                            <input type="url" wire:model.defer="submissionDrafts.{{ $assignment['id'] }}.link" class="hub-input" placeholder="Paste a link (optional)" style="font-size:0.82rem;" />
                                            <input type="url" wire:model.defer="submissionDrafts.{{ $assignment['id'] }}.video" class="hub-input" placeholder="Paste a video URL — YouTube, Vimeo, etc. (optional)" style="font-size:0.82rem;" />
                                            <div>
                                                <label style="font-size:0.75rem;font-weight:600;color:var(--hub-muted);margin-bottom:0.2rem;display:block;">Attach file(s) (Select 1 or multiple):</label>
                                                <input type="file" wire:model="submissionDrafts.{{ $assignment['id'] }}.files" multiple class="hub-input" style="font-size:0.82rem;" accept=".pdf,.doc,.docx,.txt,.csv,.mp4,.avi,.mov,.wmv,.jpg,.jpeg,.png,.gif,.pptx,.xlsx,.zip" />
                                            </div>
                                        </div>
                                        <div style="margin-top:0.6rem;display:flex;gap:0.45rem;flex-wrap:wrap;">
                                            <button type="button" wire:click="submit({{ $assignment['id'] }})" class="hub-btn hub-btn-primary" style="font-size:0.8rem;padding:0.35rem 1rem;">
                                                {{ $assignment['status'] === 'Not submitted' ? 'Submit' : 'Resubmit' }}
                                            </button>
                                            @if ($assignment['status'] !== 'Not submitted')
                                                <button type="button" wire:click="removeSubmission({{ $assignment['id'] }})" class="hub-btn hub-btn-danger" style="font-size:0.8rem;padding:0.35rem 1rem;">Delete Submission</button>
                                            @endif
                                            <button type="button" @click="expanded = null; panel = null;" class="hub-btn hub-btn-secondary" style="font-size:0.8rem;padding:0.35rem 1rem;">Cancel</button>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:1.5rem;text-align:center;">
                                <p class="hub-copy">No assignments available.</p>
                            </td>
                        </tr>
                    @endforelse
                    @if (! empty($assignments))
                        <tr x-show="filteredCount === 0" x-cloak>
                            <td colspan="5" style="padding:1.5rem;text-align:center;">
                                <p class="hub-copy" style="margin-bottom:0.5rem;">No assignments match your current filter.</p>
                                <button type="button" @click="resetFilters()" class="hub-filter-chip is-active">Reset filters</button>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- ============================================================ --}}
        {{-- MOBILE CARDS (hidden on desktop) --}}
        {{-- ============================================================ --}}
        <div class="hub-mobile-only">
            @forelse ($assignments as $assignment)
                <div x-show="matchesId({{ (int) $assignment['id'] }})" class="hub-card" style="padding:0.75rem 1rem;margin-bottom:0.65rem;">
                    {{-- Header: name + status chip --}}
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.5rem;">
                        <div style="min-width:0;flex:1;">
                            <p style="margin:0;font-weight:600;color:var(--hub-ink);font-size:0.88rem;">{{ $assignment['name'] }}</p>
                            <p style="margin:0.15rem 0 0;font-size:0.74rem;color:var(--hub-muted);">{{ $assignment['course'] }} &middot; {{ $assignment['scope'] }}</p>
                        </div>
                        <span class="hub-chip {{ in_array($assignment['status'], ['Graded','Checked']) ? 'hub-chip-green' : ($assignment['status'] === 'Submitted' ? 'hub-chip-blue' : 'hub-chip-amber') }}" style="font-size:0.7rem;flex-shrink:0;">{{ $assignment['status'] }}</span>
                    </div>

                    {{-- Meta: due date + grade --}}
                    <div style="display:flex;gap:1rem;margin-top:0.45rem;font-size:0.78rem;">
                        <span style="color:var(--hub-muted);">Due: {{ $assignment['due'] }}</span>
                        <span style="font-weight:700;color:{{ $assignment['grade'] !== null ? '#15803d' : 'var(--hub-muted)' }};">
                            Grade: {{ $assignment['grade'] !== null ? $assignment['grade'] . '%' : '-' }}
                        </span>
                    </div>

                    {{-- Action buttons --}}
                    <div style="display:flex;gap:0.5rem;margin-top:0.65rem;flex-wrap:wrap;">
                        @if (!empty($assignment['file_path']))
                            <button type="button" @click="openViewer(@js(route('file.view', ['type' => 'assignment', 'id' => $assignment['id']])), @js($assignment['name'] . '.' . pathinfo($assignment['file_path'], PATHINFO_EXTENSION)))" style="background:none;border:1px solid var(--hub-border);border-radius:10px;min-height:44px;padding:0.5rem 0.9rem;font-size:0.8rem;cursor:pointer;color:#0e7490;font-weight:600;">View</button>
                            <button type="button" wire:click="downloadFile({{ $assignment['id'] }})" style="background:none;border:1px solid var(--hub-border);border-radius:10px;min-height:44px;padding:0.5rem 0.9rem;font-size:0.8rem;cursor:pointer;color:#6d28d9;font-weight:600;">Download</button>
                        @endif
                        @if (!empty($assignment['is_graded']))
                            <button type="button" disabled style="background:var(--hub-surface-soft, rgba(148,163,184,0.12));border:1px solid var(--hub-border);border-radius:10px;min-height:44px;padding:0.5rem 0.9rem;font-size:0.8rem;cursor:not-allowed;color:var(--hub-muted);opacity:0.55;font-weight:600;" title="Assignment is graded — submissions locked">Submit</button>
                        @else
                            <button type="button" @click="toggle({{ $assignment['id'] }}, 'submit')" :style="expanded === {{ $assignment['id'] }} && panel === 'submit' ? 'background:#7c3aed;color:#fff;border-color:#7c3aed;' : ''" style="background:none;border:1px solid var(--hub-border);border-radius:10px;min-height:44px;padding:0.5rem 0.9rem;font-size:0.8rem;cursor:pointer;color:#7c3aed;font-weight:600;">Submit</button>
                        @endif
                        <button type="button" @click="toggle({{ $assignment['id'] }}, 'details')" :style="expanded === {{ $assignment['id'] }} && panel === 'details' ? 'background:#475569;color:#fff;border-color:#475569;' : ''" style="background:none;border:1px solid var(--hub-border);border-radius:10px;min-height:44px;padding:0.5rem 0.9rem;font-size:0.8rem;cursor:pointer;color:#475569;font-weight:600;">Details</button>
                    </div>

                    {{-- Expandable Details --}}
                    <div x-show="expanded === {{ $assignment['id'] }} && panel === 'details'" x-cloak x-collapse>
                        <div style="margin-top:0.6rem;padding:0.75rem;background:var(--hub-surface);border-radius:8px;border:1px solid var(--hub-border);">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.5rem;">
                                <h4 style="margin:0;font-size:0.85rem;font-weight:700;color:var(--hub-ink);">Details</h4>
                                <button @click="expanded = null; panel = null;" style="background:none;border:none;cursor:pointer;color:var(--hub-muted);font-size:1.1rem;line-height:1;" title="Close">&times;</button>
                            </div>

                            @if (!empty($assignment['description']))
                                <div style="padding:0.5rem 0.65rem;background:#fff;border:1px solid var(--hub-border);border-radius:8px;margin-bottom:0.5rem;">
                                    <p style="margin:0;font-size:0.74rem;font-weight:600;color:var(--hub-ink);text-transform:uppercase;">Description</p>
                                    <p style="margin:0.2rem 0 0;font-size:0.8rem;color:var(--hub-muted);white-space:pre-line;">{{ $assignment['description'] }}</p>
                                </div>
                            @endif

                            @if (in_array($assignment['status'], ['Graded', 'Checked']))
                                <div style="padding:0.5rem 0.65rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;margin-bottom:0.5rem;">
                                    <div style="display:flex;gap:1rem;align-items:center;flex-wrap:wrap;">
                                        @if ($assignment['grade'] !== null)
                                            <div>
                                                <p style="margin:0;font-size:0.68rem;font-weight:600;color:#166534;text-transform:uppercase;">Grade</p>
                                                <p style="margin:0;font-size:1.1rem;font-weight:800;color:#15803d;">{{ $assignment['grade'] }}%</p>
                                            </div>
                                        @endif
                                        <div>
                                            <p style="margin:0;font-size:0.68rem;font-weight:600;color:#166534;text-transform:uppercase;">Status</p>
                                            <p style="margin:0;font-size:0.82rem;font-weight:600;color:#15803d;">{{ $assignment['status'] }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if ($assignment['status'] !== 'Not submitted')
                                @if (!empty($assignment['submission']['file']) || !empty($assignment['submission']['link']) || !empty($assignment['submission']['video']))
                                    <div style="padding:0.5rem 0.65rem;background:#fff;border:1px solid var(--hub-border);border-radius:8px;margin-bottom:0.5rem;">
                                        <p style="margin:0 0 0.25rem;font-size:0.74rem;font-weight:600;color:var(--hub-ink);text-transform:uppercase;">Your Submission</p>
                                        @if (!empty($assignment['submission']['file']) && !empty($assignment['submission']['id']))
                                            <p style="margin:0.1rem 0;font-size:0.78rem;display:flex;align-items:center;gap:0.3rem;">
                                                <x-heroicon-o-document-text style="width:0.9rem;height:0.9rem;color:#0e7490;" />
                                                <a href="#" @click.prevent="openViewer(@js(route('file.view', ['type' => 'submission', 'id' => $assignment['submission']['id']])), @js('Submission.' . pathinfo($assignment['submission']['file'], PATHINFO_EXTENSION)))" style="color:#0e7490;text-decoration:underline;cursor:pointer;">View uploaded file</a>
                                            </p>
                                        @endif
                                        @if (!empty($assignment['submission']['link']))
                                            <p style="margin:0.1rem 0;font-size:0.78rem;display:flex;align-items:center;gap:0.3rem;">
                                                <x-heroicon-o-link style="width:0.9rem;height:0.9rem;color:#0e7490;" />
                                                <a href="{{ $assignment['submission']['link'] }}" target="_blank" rel="noopener" style="color:#0e7490;text-decoration:underline;">{{ Str::limit($assignment['submission']['link'], 40) }}</a>
                                            </p>
                                        @endif
                                        @if (!empty($assignment['submission']['video']))
                                            <p style="margin:0.1rem 0;font-size:0.78rem;display:flex;align-items:center;gap:0.3rem;">
                                                <x-heroicon-o-video-camera style="width:0.9rem;height:0.9rem;color:#0e7490;" />
                                                <a href="{{ $assignment['submission']['video'] }}" target="_blank" rel="noopener" style="color:#0e7490;text-decoration:underline;">{{ Str::limit($assignment['submission']['video'], 40) }}</a>
                                            </p>
                                        @endif
                                    </div>
                                @endif
                            @endif

                            <p style="margin:0;font-size:0.72rem;color:var(--hub-muted);">Submitted: {{ $assignment['submitted_at'] ?: 'Not yet' }}</p>
                        </div>
                    </div>

                    {{-- Expandable Submit --}}
                    <div x-show="expanded === {{ $assignment['id'] }} && panel === 'submit'" x-cloak x-collapse>
                        <div style="margin-top:0.6rem;padding:0.75rem;background:var(--hub-surface);border-radius:8px;border:1px solid var(--hub-border);">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.5rem;">
                                <h4 style="margin:0;font-size:0.85rem;font-weight:700;color:var(--hub-ink);">
                                    {{ $assignment['status'] === 'Not submitted' ? 'Submit Work' : 'Resubmit / Update' }}
                                </h4>
                                <button @click="expanded = null; panel = null;" style="background:none;border:none;cursor:pointer;color:var(--hub-muted);font-size:1.1rem;line-height:1;" title="Close">&times;</button>
                            </div>
                            @if (!empty($assignment['retake_allowed']))
                                <div style="padding:0.5rem 0.75rem;background:#eff6ff;border:1px solid #bfdbfe;border-radius:6px;font-size:0.8rem;color:#1e40af;margin-bottom:0.6rem;">
                                    <strong>⭐ 2nd Chance Granted:</strong> Your instructor has granted you another chance to submit this assignment. (Recorded grade capped at passing mark).
                                </div>
                            @endif
                            @if (!empty($assignment['is_graded']))
                                <div style="padding:0.5rem 0.75rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:6px;font-size:0.8rem;color:#166534;margin-bottom:0.6rem;">
                                    <strong>Graded:</strong> This assignment has already been graded{{ $assignment['grade'] !== null ? ' (' . $assignment['grade'] . '%)' : '' }}. Further submissions and changes are locked.
                                </div>
                                <div style="display:flex;gap:0.4rem;flex-wrap:wrap;">
                                    <button type="button" disabled class="hub-btn" style="font-size:0.8rem;padding:0.35rem 1rem;background:var(--hub-surface-soft, rgba(148,163,184,0.15));color:var(--hub-muted);opacity:0.55;cursor:not-allowed;border:1px solid var(--hub-border);">Submit</button>
                                    <button type="button" @click="expanded = null; panel = null;" class="hub-btn hub-btn-secondary" style="font-size:0.8rem;padding:0.35rem 1rem;">Close</button>
                                </div>
                            @else
                                <div style="display:flex;flex-direction:column;gap:0.45rem;">
                                    <textarea wire:model.defer="submissionDrafts.{{ $assignment['id'] }}.text" class="hub-textarea" placeholder="Write your response here..." style="min-height:80px;font-size:0.82rem;"></textarea>
                                    <input type="url" wire:model.defer="submissionDrafts.{{ $assignment['id'] }}.link" class="hub-input" placeholder="Paste a link (optional)" style="font-size:0.82rem;" />
                                    <input type="url" wire:model.defer="submissionDrafts.{{ $assignment['id'] }}.video" class="hub-input" placeholder="Video URL (optional)" style="font-size:0.82rem;" />
                                    <input type="file" wire:model="submissionDrafts.{{ $assignment['id'] }}.file" class="hub-input" style="font-size:0.82rem;" accept=".pdf,.doc,.docx,.txt,.csv,.mp4,.avi,.mov,.wmv,.jpg,.jpeg,.png,.gif,.pptx,.xlsx" />
                                </div>
                                <div style="margin-top:0.6rem;display:flex;gap:0.4rem;flex-wrap:wrap;">
                                    <button type="button" wire:click="submit({{ $assignment['id'] }})" class="hub-btn hub-btn-primary" style="font-size:0.8rem;padding:0.35rem 1rem;">
                                        {{ $assignment['status'] === 'Not submitted' ? 'Submit' : 'Resubmit' }}
                                    </button>
                                    @if ($assignment['status'] !== 'Not submitted')
                                        <button type="button" wire:click="removeSubmission({{ $assignment['id'] }})" class="hub-btn hub-btn-danger" style="font-size:0.8rem;padding:0.35rem 1rem;">Delete</button>
                                    @endif
                                    <button type="button" @click="expanded = null; panel = null;" class="hub-btn hub-btn-secondary" style="font-size:0.8rem;padding:0.35rem 1rem;">Cancel</button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="hub-card" style="padding:1.5rem;text-align:center;">
                    <p class="hub-copy">No assignments available.</p>
                </div>
            @endforelse
        </div>
    </div>

    @include("filament.student.partials.document-viewer")
</div>
</x-filament-panels::page>
