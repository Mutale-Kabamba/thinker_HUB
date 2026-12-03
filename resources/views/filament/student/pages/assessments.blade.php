<x-filament-panels::page>
    @php
        $assessMeta = collect($assessments)->map(static fn (array $a): array => [
            'id' => (int) $a['id'],
            'q' => strtolower(trim(($a['name'] ?? '') . ' ' . ($a['course'] ?? ''))),
            'course' => (string) ($a['course'] ?? ''),
            'status' => in_array($a['submission_status'], ['Graded', 'Checked'], true) ? 'graded' : ($a['submission_status'] === 'Submitted' ? 'submitted' : 'pending'),
        ])->values()->all();
        $assessCourses = collect($assessments)->pluck('course')->filter()->unique()->sort()->values()->all();
    @endphp
    <div x-data="{
        ...window.documentViewer(),
        expanded: null,
        panel: null,
        search: '',
        statusFilter: 'all',
        courseFilter: '',
        meta: @js($assessMeta),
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
            <p class="hub-eyebrow">Assessment Workspace</p>
            <h2 class="hub-title" style="font-size:1.05rem;">Assessments</h2>
            <p class="hub-copy" style="margin-top:0.2rem;">View details, download files, submit responses, and review grades.</p>
        </section>

        {{-- Minimal Segmented Search & Status Filter Bar --}}
        <div class="hub-toolbar !flex-col lg:!flex-row !items-stretch lg:!items-center">
            <div class="flex items-center gap-1.5 w-full lg:flex-1 min-w-0">
                <div class="hub-search-wrap !min-w-0 flex-1">
                    <x-heroicon-o-magnifying-glass class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" />
                    <input type="text" x-model="search" placeholder="Search assessments..." class="hub-search-input">
                    <button type="button" x-show="search.length > 0" x-cloak @click="search = ''" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 inline-flex items-center justify-center w-5 h-5 rounded-full text-slate-400 hover:text-slate-700 hover:bg-purple-100 transition cursor-pointer">
                        <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
                    </button>
                </div>

                @if (count($assessCourses) > 1)
                    <select x-model="courseFilter" aria-label="Filter by course" class="hub-toolbar-select shrink-0 rounded-full border border-[#ddd6fe] dark:border-[#2a2447] bg-[#f9f8fe] dark:bg-[#1f1938] px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-200 focus:border-[#7c3aed] focus:outline-none">
                        <option value="">All Courses</option>
                        @foreach ($assessCourses as $cName)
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

        {{-- ======================== DESKTOP TABLE ======================== --}}
        <div class="hub-card hub-desktop-only" style="padding:0;overflow:hidden;">
            <table class="hub-table" style="width:100%;border-collapse:collapse;font-size:0.8rem;">
                <thead>
                    <tr style="background:var(--hub-surface);border-bottom:2px solid var(--hub-border);">
                        <th style="padding:0.5rem 0.75rem;text-align:left;">Assessment</th>
                        <th style="padding:0.5rem 0.5rem;text-align:left;">Due</th>
                        <th style="padding:0.5rem 0.5rem;text-align:center;">Status</th>
                        <th style="padding:0.5rem 0.5rem;text-align:center;">Score</th>
                        <th style="padding:0.5rem 0.75rem;text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assessments as $assessment)
                        <tr x-show="matchesId({{ (int) $assessment['id'] }})" style="border-bottom:1px solid var(--hub-border);">
                            <td style="padding:0.55rem 0.75rem;">
                                <p style="margin:0;font-weight:600;color:var(--hub-ink);">{{ $assessment['name'] }}</p>
                                <p style="margin:0.15rem 0 0;font-size:0.74rem;color:var(--hub-muted);">{{ $assessment['course'] }}</p>
                            </td>
                            <td style="padding:0.55rem 0.5rem;color:var(--hub-muted);white-space:nowrap;">{{ $assessment['due_date'] }}</td>
                            <td style="padding:0.55rem 0.5rem;text-align:center;">
                                <span class="hub-chip {{ in_array($assessment['submission_status'], ['Graded','Checked']) ? 'hub-chip-green' : ($assessment['submission_status'] === 'Submitted' ? 'hub-chip-primary' : 'hub-chip-amber') }}" style="font-size:0.7rem;">{{ $assessment['submission_status'] }}</span>
                            </td>
                            <td style="padding:0.55rem 0.5rem;text-align:center;font-weight:700;color:{{ ($assessment['score'] !== null && $assessment['score'] !== '-') ? '#15803d' : 'var(--hub-muted)' }};">{{ ($assessment['score'] !== null && $assessment['score'] !== '-') ? $assessment['score'] . '%' : '-' }}</td>
                            <td style="padding:0.55rem 0.75rem;text-align:right;">
                                <div style="display:flex;gap:0.35rem;justify-content:flex-end;flex-wrap:wrap;">

                                    @if (!empty($assessment['file_paths']))
                                        @if (count($assessment['file_paths']) === 1)
                                            <button type="button" @click="openViewer(@js(route('file.view', ['type' => 'assessment', 'id' => $assessment['id'], 'index' => 0])), @js($assessment['name'] . '.' . pathinfo($assessment['file_paths'][0], PATHINFO_EXTENSION)))" style="background:none;border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:#0e7490;font-weight:600;transition:background 0.15s;" onmouseover="this.style.background='#ecfeff'" onmouseout="this.style.background='none'" title="View file">View</button>
                                            <button type="button" wire:click="downloadFile({{ $assessment['id'] }}, 0)" style="background:none;border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:#6d28d9;font-weight:600;transition:background 0.15s;" onmouseover="this.style.background='#f5f3ff'" onmouseout="this.style.background='none'" title="Download file">Download</button>
                                        @else
                                            <button type="button" @click="toggle({{ $assessment['id'] }}, 'details')" style="background:none;border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:#0e7490;font-weight:600;transition:background 0.15s;" onmouseover="this.style.background='#ecfeff'" onmouseout="this.style.background='none'" title="View attached files">{{ count($assessment['file_paths']) }} Files</button>
                                        @endif
                                    @endif
                                    @if (!empty($assessment['is_graded']))
                                        <button type="button" disabled style="background:var(--hub-surface-soft, rgba(148,163,184,0.12));border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:not-allowed;color:var(--hub-muted);opacity:0.55;font-weight:600;" title="Assessment is graded — submissions locked">Submit</button>
                                    @else
                                        <button type="button" @click="toggle({{ $assessment['id'] }}, 'submit')" :style="expanded === {{ $assessment['id'] }} && panel === 'submit' ? 'background:#7c3aed;color:#fff;border-color:#7c3aed;' : ''" style="background:none;border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:#7c3aed;font-weight:600;transition:all 0.15s;" title="Submit work">Submit</button>
                                    @endif
                                    <button type="button" @click="toggle({{ $assessment['id'] }}, 'details')" :style="expanded === {{ $assessment['id'] }} && panel === 'details' ? 'background:#475569;color:#fff;border-color:#475569;' : ''" style="background:none;border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:#475569;font-weight:600;transition:all 0.15s;" title="View details">Details</button>
                                </div>
                            </td>
                        </tr>

                        {{-- Expandable Details Panel --}}
                        <tr x-show="expanded === {{ $assessment['id'] }} && panel === 'details' && matchesId({{ (int) $assessment['id'] }})" x-cloak x-collapse>
                            <td colspan="5" style="padding:0;">
                                @include('filament.student.pages.partials.assess-details', ['assessment' => $assessment])
                            </td>
                        </tr>

                        {{-- Expandable Submit Panel --}}
                        <tr x-show="expanded === {{ $assessment['id'] }} && panel === 'submit' && matchesId({{ (int) $assessment['id'] }})" x-cloak x-collapse>
                            <td colspan="5" style="padding:0;">
                                @include('filament.student.pages.partials.assess-submit', ['assessment' => $assessment])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:1.5rem;text-align:center;">
                                <p class="hub-copy">No assessments available.</p>
                            </td>
                        </tr>
                    @endforelse
                    @if (! empty($assessments))
                        <tr x-show="filteredCount === 0" x-cloak>
                            <td colspan="5" style="padding:1.5rem;text-align:center;">
                                <p class="hub-copy" style="margin-bottom:0.5rem;">No assessments match your current filter.</p>
                                <button type="button" @click="resetFilters()" class="hub-filter-chip is-active">Reset filters</button>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- ======================== MOBILE CARDS ======================== --}}
        <div class="hub-mobile-only">
            @forelse ($assessments as $assessment)
                <div x-show="matchesId({{ (int) $assessment['id'] }})" class="hub-mobile-card">
                    {{-- Header: Name + Status --}}
                    <div class="hub-mobile-card-row">
                        <div style="flex:1;min-width:0;">
                            <p style="margin:0;font-weight:700;color:var(--hub-ink);font-size:0.88rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $assessment['name'] }}</p>
                            <p style="margin:0.1rem 0 0;font-size:0.74rem;color:var(--hub-muted);">{{ $assessment['course'] }}</p>
                        </div>
                        <span class="hub-chip {{ in_array($assessment['submission_status'], ['Graded','Checked']) ? 'hub-chip-green' : ($assessment['submission_status'] === 'Submitted' ? 'hub-chip-primary' : 'hub-chip-amber') }}" style="font-size:0.68rem;flex-shrink:0;">{{ $assessment['submission_status'] }}</span>
                    </div>

                    {{-- Meta row --}}
                    <div class="hub-mobile-card-meta">
                        <span style="color:var(--hub-muted);"><strong>Due:</strong> {{ $assessment['due_date'] }}</span>
                        <span style="font-weight:700;color:{{ ($assessment['score'] !== null && $assessment['score'] !== '-') ? '#15803d' : 'var(--hub-muted)' }};"><strong>Score:</strong> {{ ($assessment['score'] !== null && $assessment['score'] !== '-') ? $assessment['score'] . '%' : '-' }}</span>
                    </div>

                    {{-- Action buttons --}}
                    <div class="hub-mobile-card-actions flex flex-wrap gap-2 mt-2.5">

                        @if (!empty($assessment['file_paths']))
                            @if (count($assessment['file_paths']) === 1)
                                <button type="button" @click="openViewer(@js(route('file.view', ['type' => 'assessment', 'id' => $assessment['id'], 'index' => 0])), @js($assessment['name'] . '.' . pathinfo($assessment['file_paths'][0], PATHINFO_EXTENSION)))" class="hub-action-btn" style="color:#0e7490;">View</button>
                                <button type="button" wire:click="downloadFile({{ $assessment['id'] }}, 0)" class="hub-action-btn" style="color:#6d28d9;">Download</button>
                            @else
                                <button type="button" @click="toggle({{ $assessment['id'] }}, 'details')" class="hub-action-btn" style="color:#0e7490;">{{ count($assessment['file_paths']) }} Files</button>
                            @endif
                        @endif
                        @if (!empty($assessment['is_graded']))
                            <button type="button" disabled class="hub-action-btn" style="background:var(--hub-surface-soft, rgba(148,163,184,0.12));color:var(--hub-muted);cursor:not-allowed;opacity:0.55;" title="Assessment is graded — submissions locked">Submit</button>
                        @else
                            <button type="button" @click="toggle({{ $assessment['id'] }}, 'submit')" class="hub-action-btn" :style="expanded === {{ $assessment['id'] }} && panel === 'submit' ? 'background:#7c3aed;color:#fff;border-color:#7c3aed;' : ''" style="color:#7c3aed;">Submit</button>
                        @endif
                        <button type="button" @click="toggle({{ $assessment['id'] }}, 'details')" class="hub-action-btn" :style="expanded === {{ $assessment['id'] }} && panel === 'details' ? 'background:#475569;color:#fff;border-color:#475569;' : ''" style="color:#475569;">Details</button>
                    </div>

                    {{-- Expandable Details --}}
                    <div x-show="expanded === {{ $assessment['id'] }} && panel === 'details'" x-cloak x-collapse style="margin-top:0.5rem;">
                        @include('filament.student.pages.partials.assess-details', ['assessment' => $assessment])
                    </div>

                    {{-- Expandable Submit --}}
                    <div x-show="expanded === {{ $assessment['id'] }} && panel === 'submit'" x-cloak x-collapse style="margin-top:0.5rem;">
                        @include('filament.student.pages.partials.assess-submit', ['assessment' => $assessment])
                    </div>
                </div>
            @empty
                <div class="hub-mobile-card">
                    <p class="hub-copy" style="text-align:center;">No assessments available.</p>
                </div>
            @endforelse
        </div>
    </div>

    @include("filament.student.partials.document-viewer")
</div>
</x-filament-panels::page>
