<x-filament-panels::page>
    @php
        $matMeta = collect($materials)->map(static fn (array $m): array => [
            'id' => (int) $m['id'],
            'q' => strtolower(trim(($m['title'] ?? '') . ' ' . ($m['course'] ?? '') . ' ' . ($m['category'] ?? '') . ' ' . ($m['scope'] ?? ''))),
            'saved' => (bool) ($m['bookmarked'] ?? false),
        ])->values()->all();
    @endphp
    <div x-data="{
        ...window.documentViewer(),
        expanded: null,
        search: '',
        savedOnly: false,
        toggle(id) {
            this.expanded = this.expanded === id ? null : id;
        },
        matches(searchStr, isSaved) {
            const q = this.search.trim().toLowerCase();
            if (q && !(searchStr || '').includes(q)) return false;
            if (this.savedOnly && !isSaved) return false;
            return true;
        }
    }">
    <div class="hub-shell">
        <section class="hub-card" style="padding:0.75rem 1rem;">
            <p class="hub-eyebrow">Resource Library</p>
            <h2 class="hub-title" style="font-size:1.05rem;">Materials</h2>
            <p class="hub-copy" style="margin-top:0.2rem;">Browse materials visible to your role, course, and level. View, download, or open resources.</p>
        </section>

        {{-- ======================== MINIMAL COMPACT SEARCH & FILTERS ======================== --}}
        <div class="hub-toolbar !flex-col lg:!flex-row !items-stretch lg:!items-center">
            <div class="flex items-center gap-1.5 w-full lg:flex-1 min-w-0">
                <div class="hub-search-wrap !min-w-0 flex-1">
                    <x-heroicon-o-magnifying-glass class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" />
                    <input type="text" x-model="search" placeholder="Search materials..." class="hub-search-input">
                    <button type="button" x-show="search.length > 0" x-cloak @click="search = ''" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 inline-flex items-center justify-center w-5 h-5 rounded-full text-slate-400 hover:text-slate-700 hover:bg-purple-100 transition cursor-pointer">
                        <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
                    </button>
                </div>

                <button type="button" @click="savedOnly = !savedOnly" :class="savedOnly ? 'is-active' : ''" class="hub-filter-chip shrink-0">
                    <x-heroicon-o-star class="w-3.5 h-3.5" />
                    <span>Saved</span>
                </button>

                <button type="button" x-show="search !== '' || savedOnly" x-cloak @click="search = ''; savedOnly = false" class="hub-filter-chip shrink-0 !px-2" title="Clear quick filters">
                    <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
                </button>
            </div>

            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                <select wire:model.live="filterCategory" aria-label="Category" class="hub-toolbar-select shrink-0 rounded-full border border-[#ddd6fe] dark:border-[#2a2447] bg-[#f9f8fe] dark:bg-[#1f1938] px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-200 focus:border-[#7c3aed] focus:outline-none">
                    <option value="">All Categories</option>
                    @foreach (\App\Models\LearningMaterial::categoryOptions() as $catKey => $catLabel)
                        <option value="{{ $catKey }}">{{ $catLabel }}</option>
                    @endforeach
                </select>
                <select wire:model.live="filterType" aria-label="Type" class="hub-toolbar-select shrink-0 rounded-full border border-[#ddd6fe] dark:border-[#2a2447] bg-[#f9f8fe] dark:bg-[#1f1938] px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-200 focus:border-[#7c3aed] focus:outline-none">
                    <option value="">All Types</option>
                    <option value="Document">Document</option>
                    <option value="Image">Image</option>
                    <option value="Video">Video</option>
                    <option value="Link">Link</option>
                </select>
                <select wire:model.live="filterCourse" aria-label="Course" class="hub-toolbar-select shrink-0 rounded-full border border-[#ddd6fe] dark:border-[#2a2447] bg-[#f9f8fe] dark:bg-[#1f1938] px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-200 focus:border-[#7c3aed] focus:outline-none">
                    <option value="">All Courses</option>
                    @foreach ($availableCourses as $course)
                        <option value="{{ $course['id'] }}">{{ $course['title'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- ======================== DESKTOP TABLE ======================== --}}
        <div class="hub-card hub-desktop-only" style="padding:0;overflow:hidden;">
            <table class="hub-table" style="width:100%;border-collapse:collapse;font-size:0.8rem;">
                <thead>
                    <tr style="background:var(--hub-surface);border-bottom:2px solid var(--hub-border);">
                        <th style="padding:0.5rem 0.75rem;text-align:left;">Material</th>
                        <th style="padding:0.5rem 0.5rem;text-align:left;">Category</th>
                        <th style="padding:0.5rem 0.5rem;text-align:center;">Type</th>
                        <th style="padding:0.5rem 0.5rem;text-align:center;">Scope</th>
                        <th style="padding:0.5rem 0.5rem;text-align:left;">Date</th>
                        <th style="padding:0.5rem 0.75rem;text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($materials as $material)
                        @php
                            $matSearch = strtolower(trim(($material['title'] ?? '') . ' ' . ($material['course'] ?? '') . ' ' . ($material['category'] ?? '') . ' ' . ($material['scope'] ?? '')));
                            $matSaved = ! empty($material['bookmarked']);
                            $catChip = match ($material['category']) {
                                'Curriculum' => 'hub-chip-primary',
                                'Study Material' => 'hub-chip-green',
                                'Quiz Preps' => 'hub-chip-amber',
                                'Answer Kits' => 'hub-chip-blue',
                                'Project Guides' => 'hub-chip-primary',
                                'Cheat Sheets' => 'hub-chip-blue',
                                'Practice Exercises' => 'hub-chip-green',
                                'Past Papers' => 'hub-chip-amber',
                                'Rules' => 'hub-chip-red',
                                'General Notices' => 'hub-chip-gray',
                                'Supplementary Resources' => 'hub-chip-blue',
                                default => 'hub-chip-gray',
                            };
                        @endphp
                        {{-- Table Row --}}
                        <tr x-show="matches(@js($matSearch), {{ $matSaved ? 'true' : 'false' }})" style="border-bottom:1px solid var(--hub-border);">
                            <td style="padding:0.55rem 0.75rem;">
                                <p style="margin:0;font-weight:600;color:var(--hub-ink);">{{ $material['title'] }}</p>
                                <p style="margin:0.15rem 0 0;font-size:0.74rem;color:var(--hub-muted);">{{ $material['course'] }}</p>
                            </td>
                            <td style="padding:0.55rem 0.5rem;">
                                <span class="hub-chip {{ $catChip }}" style="font-size:0.7rem;">{{ $material['category'] }}</span>
                            </td>
                            <td style="padding:0.55rem 0.5rem;text-align:center;">
                                <span class="hub-chip hub-chip-blue" style="font-size:0.7rem;">{{ $material['type'] }}</span>
                            </td>
                            <td style="padding:0.55rem 0.5rem;text-align:center;">
                                <span style="font-size:0.78rem;color:var(--hub-muted);">{{ $material['scope'] }}</span>
                            </td>
                            <td style="padding:0.55rem 0.5rem;color:var(--hub-muted);white-space:nowrap;font-size:0.78rem;">{{ $material['created_at'] }}</td>
                            <td style="padding:0.55rem 0.75rem;text-align:right;">
                                <div style="display:flex;gap:0.35rem;justify-content:flex-end;flex-wrap:wrap;">
                                    <button type="button" wire:click="toggleBookmark({{ $material['id'] }})" style="background:none;border:1px solid {{ $material['bookmarked'] ? '#f59e0b' : 'var(--hub-border)' }};border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:{{ $material['bookmarked'] ? '#b45309' : '#475569' }};font-weight:600;display:inline-flex;align-items:center;gap:0.2rem;transition:background 0.15s;" onmouseover="this.style.background='#fffbeb'" onmouseout="this.style.background='none'" title="{{ $material['bookmarked'] ? 'Remove from saved' : 'Save for later' }}">
                                        @if ($material['bookmarked'])
                                            <x-heroicon-s-star style="width:0.85rem;height:0.85rem;color:#f59e0b;" />
                                            <span>Saved</span>
                                        @else
                                            <x-heroicon-o-star style="width:0.85rem;height:0.85rem;" />
                                            <span>Save</span>
                                        @endif
                                    </button>
                                    @if (!empty($material['file_path']))
                                        <button type="button" @click="openViewer(@js(route('file.view', ['type' => 'material', 'id' => $material['id']])), @js(rtrim($material['title'], '.') . '.' . pathinfo($material['file_path'], PATHINFO_EXTENSION))); $wire.recordView({{ $material['id'] }});" style="background:none;border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:#0e7490;font-weight:600;transition:background 0.15s;" onmouseover="this.style.background='#ecfeff'" onmouseout="this.style.background='none'" title="View file">View</button>
                                        <button type="button" wire:click="downloadFile({{ $material['id'] }})" style="background:none;border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:#6d28d9;font-weight:600;transition:background 0.15s;" onmouseover="this.style.background='#f5f3ff'" onmouseout="this.style.background='none'" title="Download file">Download</button>
                                    @endif
                                    @if (!empty($material['link_url']))
                                        <a href="{{ $material['link_url'] }}" target="_blank" rel="noopener" wire:click="recordView({{ $material['id'] }})" style="background:none;border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:#7c3aed;font-weight:600;text-decoration:none;transition:background 0.15s;" onmouseover="this.style.background='#f5f3ff'" onmouseout="this.style.background='none'" title="Open link">Open Link</a>
                                    @endif
                                    @if (!empty($material['video_url']))
                                        <a href="{{ route('materials.watch', $material['id']) }}" style="background:none;border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:#7c3aed;font-weight:600;text-decoration:none;transition:background 0.15s;" onmouseover="this.style.background='#f5f3ff'" onmouseout="this.style.background='none'" title="Watch video and earn points">Watch &amp; Earn</a>
                                    @endif
                                    @if (!empty($material['description']))
                                        <button type="button" @click="toggle({{ $material['id'] }})" :style="expanded === {{ $material['id'] }} ? 'background:#475569;color:#fff;border-color:#475569;' : ''" style="background:none;border:1px solid var(--hub-border);border-radius:6px;padding:0.25rem 0.5rem;font-size:0.72rem;cursor:pointer;color:#475569;font-weight:600;transition:all 0.15s;" title="View details">Details</button>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        {{-- Expandable Details Panel --}}
                        @if (!empty($material['description']))
                        <tr x-show="expanded === {{ $material['id'] }} && matches(@js($matSearch), {{ $matSaved ? 'true' : 'false' }})" x-cloak x-collapse>
                            <td colspan="6" style="padding:0;">
                                <div style="padding:0.85rem 1rem;background:var(--hub-surface);border-bottom:2px solid var(--hub-border);">
                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.5rem;">
                                        <h4 style="margin:0;font-size:0.88rem;font-weight:700;color:var(--hub-ink);">{{ $material['title'] }}</h4>
                                        <button @click="expanded = null;" style="background:none;border:none;cursor:pointer;color:var(--hub-muted);font-size:1.1rem;line-height:1;" title="Close">&times;</button>
                                    </div>
                                    <div style="padding:0.55rem 0.75rem;background:#fff;border:1px solid var(--hub-border);border-radius:8px;">
                                        <p style="margin:0;font-size:0.76rem;font-weight:600;color:var(--hub-ink);text-transform:uppercase;letter-spacing:0.03em;">Description</p>
                                        <p style="margin:0.25rem 0 0;font-size:0.82rem;color:var(--hub-muted);white-space:pre-line;">{{ $material['description'] }}</p>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="6" style="padding:1.5rem;text-align:center;">
                                <p class="hub-copy">No materials available.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- ======================== MOBILE CARDS ======================== --}}
        <div class="hub-mobile-only">
            @forelse ($materials as $material)
                @php
                    $mobMatSearch = strtolower(trim(($material['title'] ?? '') . ' ' . ($material['course'] ?? '') . ' ' . ($material['category'] ?? '') . ' ' . ($material['scope'] ?? '')));
                    $mobMatSaved = ! empty($material['bookmarked']);
                @endphp
                <div x-show="matches(@js($mobMatSearch), {{ $mobMatSaved ? 'true' : 'false' }})" class="hub-card" style="padding:0.75rem 1rem;margin-bottom:0.65rem;">
                    {{-- Header: title + type chip --}}
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.5rem;">
                        <div style="min-width:0;flex:1;">
                            <p style="margin:0;font-weight:600;color:var(--hub-ink);font-size:0.88rem;">{{ $material['title'] }}</p>
                            <p style="margin:0.15rem 0 0;font-size:0.74rem;color:var(--hub-muted);">{{ $material['course'] }}</p>
                        </div>
                        <span class="hub-chip hub-chip-blue" style="font-size:0.7rem;flex-shrink:0;">{{ $material['type'] }}</span>
                    </div>

                    @php
                        $mobileCatChip = match ($material['category']) {
                            'Curriculum' => 'hub-chip-primary',
                            'Study Material' => 'hub-chip-green',
                            'Quiz Preps' => 'hub-chip-amber',
                            'Answer Kits' => 'hub-chip-blue',
                            'Project Guides' => 'hub-chip-primary',
                            'Cheat Sheets' => 'hub-chip-blue',
                            'Practice Exercises' => 'hub-chip-green',
                            'Past Papers' => 'hub-chip-amber',
                            'Rules' => 'hub-chip-red',
                            'General Notices' => 'hub-chip-gray',
                            'Supplementary Resources' => 'hub-chip-blue',
                            default => 'hub-chip-gray',
                        };
                    @endphp
                    {{-- Meta: category + scope + date --}}
                    <div style="display:flex;gap:0.5rem;margin-top:0.45rem;font-size:0.74rem;flex-wrap:wrap;align-items:center;">
                        <span class="hub-chip {{ $mobileCatChip }}" style="font-size:0.68rem;">{{ $material['category'] }}</span>
                        <span style="color:var(--hub-muted);">{{ $material['scope'] }}</span>
                        <span style="color:var(--hub-muted);">{{ $material['created_at'] }}</span>
                    </div>

                    {{-- Action buttons --}}
                    <div style="display:flex;gap:0.5rem;margin-top:0.65rem;flex-wrap:wrap;">
                        <button type="button" wire:click="toggleBookmark({{ $material['id'] }})" style="background:none;border:1px solid {{ $material['bookmarked'] ? '#f59e0b' : 'var(--hub-border)' }};border-radius:10px;min-height:44px;padding:0.5rem 0.85rem;font-size:0.8rem;cursor:pointer;color:{{ $material['bookmarked'] ? '#b45309' : '#475569' }};font-weight:600;display:inline-flex;align-items:center;gap:0.3rem;">
                            @if ($material['bookmarked'])
                                <x-heroicon-s-star style="width:0.9rem;height:0.9rem;color:#f59e0b;" />
                                <span>Saved</span>
                            @else
                                <x-heroicon-o-star style="width:0.9rem;height:0.9rem;" />
                                <span>Save</span>
                            @endif
                        </button>
                        @if (!empty($material['file_path']))
                            <button type="button" @click="openViewer(@js(route('file.view', ['type' => 'material', 'id' => $material['id']])), @js(rtrim($material['title'], '.') . '.' . pathinfo($material['file_path'], PATHINFO_EXTENSION))); $wire.recordView({{ $material['id'] }});" style="background:none;border:1px solid var(--hub-border);border-radius:10px;min-height:44px;padding:0.5rem 0.85rem;font-size:0.8rem;cursor:pointer;color:#0e7490;font-weight:600;">View</button>
                            <button type="button" wire:click="downloadFile({{ $material['id'] }})" style="background:none;border:1px solid var(--hub-border);border-radius:10px;min-height:44px;padding:0.5rem 0.85rem;font-size:0.8rem;cursor:pointer;color:#6d28d9;font-weight:600;">Download</button>
                        @endif
                        @if (!empty($material['link_url']))
                            <a href="{{ $material['link_url'] }}" target="_blank" rel="noopener" wire:click="recordView({{ $material['id'] }})" style="background:none;border:1px solid var(--hub-border);border-radius:10px;min-height:44px;padding:0.5rem 0.85rem;font-size:0.8rem;cursor:pointer;color:#7c3aed;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;">Open Link</a>
                        @endif
                        @if (!empty($material['video_url']))
                            <a href="{{ route('materials.watch', $material['id']) }}" style="background:none;border:1px solid var(--hub-border);border-radius:10px;min-height:44px;padding:0.5rem 0.85rem;font-size:0.8rem;cursor:pointer;color:#7c3aed;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;" title="Watch video and earn points">Watch &amp; Earn</a>
                        @endif
                        @if (!empty($material['description']))
                            <button type="button" @click="toggle({{ $material['id'] }})" :style="expanded === {{ $material['id'] }} ? 'background:#475569;color:#fff;border-color:#475569;' : ''" style="background:none;border:1px solid var(--hub-border);border-radius:10px;min-height:44px;padding:0.5rem 0.85rem;font-size:0.8rem;cursor:pointer;color:#475569;font-weight:600;">Details</button>
                        @endif
                    </div>

                    {{-- Expandable Details --}}
                    @if (!empty($material['description']))
                    <div x-show="expanded === {{ $material['id'] }}" x-cloak x-collapse>
                        <div style="margin-top:0.6rem;padding:0.75rem;background:var(--hub-surface);border-radius:8px;border:1px solid var(--hub-border);">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.5rem;">
                                <h4 style="margin:0;font-size:0.85rem;font-weight:700;color:var(--hub-ink);">Details</h4>
                                <button @click="expanded = null;" style="background:none;border:none;cursor:pointer;color:var(--hub-muted);font-size:1.1rem;line-height:1;" title="Close">&times;</button>
                            </div>
                            <div style="padding:0.5rem 0.65rem;background:#fff;border:1px solid var(--hub-border);border-radius:8px;">
                                <p style="margin:0;font-size:0.74rem;font-weight:600;color:var(--hub-ink);text-transform:uppercase;">Description</p>
                                <p style="margin:0.2rem 0 0;font-size:0.8rem;color:var(--hub-muted);white-space:pre-line;">{{ $material['description'] }}</p>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            @empty
                <div class="hub-card" style="padding:1.5rem;text-align:center;">
                    <p class="hub-copy">No materials available.</p>
                </div>
            @endforelse
        </div>
    </div>

    @include("filament.student.partials.document-viewer")
    </div>
</x-filament-panels::page>
