@php
    $normalizedAnswers = $application->normalizedAnswers();
    $documents = is_array($application->documents) ? $application->documents : [];
    $interviewSchedule = $application->formattedInterviewSchedule();
    $statusKey = (string) ($application->status ?? 'submitted');
    $statusLabel = \App\Models\HubOpportunityApplication::STATUSES[$statusKey] ?? ucfirst($statusKey);

    $statusPalette = match ($statusKey) {
        'accepted' => ['bg' => '#ecfdf5', 'text' => '#047857', 'border' => '#a7f3d0'],
        'shortlisted', 'interview' => ['bg' => '#eef2ff', 'text' => '#4338ca', 'border' => '#c7d2fe'],
        'under_review' => ['bg' => '#fffbeb', 'text' => '#b45309', 'border' => '#fde68a'],
        'rejected' => ['bg' => '#fff1f2', 'text' => '#be123c', 'border' => '#fecdd3'],
        default => ['bg' => '#f5f3ff', 'text' => '#6d28d9', 'border' => '#ddd6fe'],
    };

    $nameParts = preg_split('/\s+/', trim((string) $application->applicant_name)) ?: [];
    $initials = strtoupper(
        substr((string) ($nameParts[0] ?? 'A'), 0, 1)
        . (isset($nameParts[1]) ? substr((string) $nameParts[1], 0, 1) : '')
    );

    $linkifyValue = static function (mixed $raw): string {
        if (is_bool($raw)) {
            return $raw ? 'Yes' : 'No';
        }

        $text = trim((string) ($raw ?? ''));
        if ($text === '') {
            return '—';
        }

        $parts = preg_split('~(https?://[^\s<>"\'\)]+)~i', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return nl2br(e($text));
        }

        $out = '';
        foreach ($parts as $idx => $part) {
            if ($idx % 2 === 1 && filter_var($part, FILTER_VALIDATE_URL)) {
                $safeHref = e($part);
                $out .= '<a href="' . $safeHref . '" target="_blank" rel="noopener noreferrer" class="hub-app-link">' . $safeHref . ' <span aria-hidden="true">&#8599;</span></a>';
            } else {
                $out .= nl2br(e($part));
            }
        }

        return $out;
    };

    $shortAnswers = array_values(array_filter($normalizedAnswers, fn (array $item): bool => ! $item['is_long']));
    $longAnswers = array_values(array_filter($normalizedAnswers, fn (array $item): bool => $item['is_long']));
@endphp

<style>
    .hub-app-modal {
        font-size: 13px;
        line-height: 1.45;
        color: #0f172a;
    }
    .dark .hub-app-modal {
        color: #f1f5f9;
    }
    .hub-app-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 14px;
        border-bottom: 1px solid #e2e8f0;
    }
    .dark .hub-app-header {
        border-bottom-color: #1e293b;
    }
    .hub-app-identity {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
    }
    .hub-app-avatar {
        width: 38px;
        height: 38px;
        border-radius: 9999px;
        background: linear-gradient(135deg, #6d28d9 0%, #4f46e5 100%);
        color: #ffffff;
        font-weight: 800;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        letter-spacing: 0.03em;
    }
    .hub-app-contacts {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 12px;
        font-size: 12px;
    }
    .hub-app-link {
        color: #6d28d9;
        text-decoration: none;
        font-weight: 600;
        word-break: break-all;
        border-bottom: 1px solid rgba(109, 40, 217, 0.28);
        transition: color 0.15s ease, border-color 0.15s ease;
    }
    .hub-app-link:hover {
        color: #4c1d95;
        border-bottom-color: #4c1d95;
    }
    .dark .hub-app-link {
        color: #c4b5fd;
        border-bottom-color: rgba(196, 181, 253, 0.35);
    }
    .hub-app-section-label {
        font-size: 10.5px;
        font-weight: 800;
        letter-spacing: 0.09em;
        text-transform: uppercase;
        color: #94a3b8;
        margin: 0 0 8px 0;
    }
    .hub-app-kv-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px 18px;
        padding: 10px 0;
        border-top: 1px solid #f1f5f9;
        border-bottom: 1px solid #f1f5f9;
    }
    @media (max-width: 540px) {
        .hub-app-kv-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
    .dark .hub-app-kv-grid {
        border-color: #1e293b;
    }
    .hub-app-q-label {
        font-size: 11px;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 2px;
    }
    .dark .hub-app-q-label {
        color: #94a3b8;
    }
    .hub-app-q-val {
        font-size: 13px;
        font-weight: 600;
        color: #0f172a;
        word-break: break-word;
    }
    .dark .hub-app-q-val {
        color: #f8fafc;
    }
    .hub-app-narrative {
        padding: 9px 12px;
        border-left: 2px solid #cbd5e1;
        margin-top: 8px;
        font-size: 12.5px;
        line-height: 1.55;
        color: #334155;
    }
    .dark .hub-app-narrative {
        border-left-color: #334155;
        color: #e2e8f0;
    }
    .hub-app-doc-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 0;
        border-top: 1px solid #f1f5f9;
    }
    .hub-app-doc-row:last-child {
        border-bottom: 1px solid #f1f5f9;
    }
    .dark .hub-app-doc-row,
    .dark .hub-app-doc-row:last-child {
        border-color: #1e293b;
    }
    .hub-app-file-badge {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        font-size: 10px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        letter-spacing: 0.03em;
    }
    .hub-app-btn {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 5px 10px;
        border-radius: 7px;
        font-size: 11.5px;
        font-weight: 700;
        text-decoration: none;
        border: 0;
        cursor: pointer;
        transition: opacity 0.15s ease, transform 0.12s ease;
    }
    .hub-app-btn:hover {
        opacity: 0.9;
        transform: translateY(-1px);
    }
</style>

<div class="hub-app-modal space-y-4">
    {{-- Executive Minimal Header --}}
    <div class="hub-app-header">
        <div class="hub-app-identity">
            <span class="hub-app-avatar">{{ $initials }}</span>
            <div style="min-width: 0;">
                <div style="display:flex; flex-wrap:wrap; align-items:center; gap:7px;">
                    <span style="font-size:14px; font-weight:800;">{{ $application->applicant_name }}</span>
                    <span
                        style="font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:9999px; background-color:{{ $statusPalette['bg'] }}; color:{{ $statusPalette['text'] }}; border:1px solid {{ $statusPalette['border'] }};"
                    >
                        {{ $statusLabel }}
                    </span>
                </div>

                <div class="hub-app-contacts" style="margin-top:3px;">
                    <a href="mailto:{{ $application->applicant_email }}" class="hub-app-link" style="color:#0f766e; border-bottom-color:rgba(15,118,110,0.3);">
                        {{ $application->applicant_email }}
                    </a>
                    @if ($application->applicant_phone)
                        <a href="tel:{{ preg_replace('/[^+\d]/', '', $application->applicant_phone) }}" class="hub-app-link" style="color:#475569; border-bottom-color:rgba(71,85,105,0.25);">
                            {{ $application->applicant_phone }}
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div style="text-align:right; flex-shrink:0;">
            <span style="display:inline-block; font-family:ui-monospace,monospace; font-size:11px; font-weight:700; color:#6d28d9; background:#f5f3ff; border:1px solid #ddd6fe; padding:2px 8px; border-radius:6px;">
                {{ $application->reference_code }}
            </span>
            <div style="font-size:11px; color:#94a3b8; margin-top:4px;">
                {{ $application->created_at?->format('M j, Y · H:i') }}
            </div>
        </div>
    </div>

    {{-- Interview Details Section --}}
    @if ($interviewSchedule && ! empty($interviewSchedule['rounds']))
        <div style="border:1px solid #ddd6fe; background:#faf5ff; border-radius:10px; padding:12px 14px;">
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px;">
                <p class="hub-app-section-label" style="margin:0; color:#3b0764;">Interview Schedule</p>
                <span style="display:inline-block; font-size:10.5px; font-weight:700; color:#ffffff; background:#3b0764; padding:2px 9px; border-radius:9999px;">
                    {{ $interviewSchedule['rounds_count'] }} {{ \Illuminate\Support\Str::plural('Round', $interviewSchedule['rounds_count']) }}
                </span>
            </div>

            <div style="display:flex; flex-direction:column; gap:10px;">
                @foreach ($interviewSchedule['rounds'] as $round)
                    @php
                        $roundNum = (int) ($round['round_number'] ?? ($loop->index + 1));
                        $totalRounds = (int) ($interviewSchedule['rounds_count'] ?? count($interviewSchedule['rounds']));
                        $isOnline = ($round['format_key'] ?? null) === 'online';
                    @endphp
                    <div style="border:1px solid #e9d5ff; background:#ffffff; border-radius:8px; padding:10px 12px;">
                        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:6px; margin-bottom:8px;">
                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px;">
                                <span style="display:inline-block; font-size:10.5px; font-weight:700; color:#ffffff; background:#3b0764; padding:2px 8px; border-radius:6px;">
                                    Round {{ $roundNum }} of {{ $totalRounds }}
                                </span>
                                @if (! empty($round['title']))
                                    <span style="font-size:12px; font-weight:700; color:#0f172a;">{{ $round['title'] }}</span>
                                @endif
                            </div>

                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px;">
                                @if (! empty($round['interview_type_label']))
                                    <span style="display:inline-block; font-size:10.5px; font-weight:700; color:#047857; background:#ecfdf5; border:1px solid #a7f3d0; padding:2px 8px; border-radius:9999px;">
                                        {{ $round['interview_type_label'] }}
                                    </span>
                                @endif
                                @if (! empty($round['format_label']))
                                    <span style="display:inline-block; font-size:10.5px; font-weight:700; color:#3b0764; background:#ede9fe; border:1px solid #ddd6fe; padding:2px 8px; border-radius:9999px;">
                                        {{ $round['format_label'] }}@if ($isOnline && ! empty($round['platform_label'])) &middot; {{ $round['platform_label'] }}@endif
                                    </span>
                                @endif
                                @if (! empty($round['google_calendar_url']))
                                    <a
                                        href="{{ $round['google_calendar_url'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="hub-app-btn"
                                        style="background-color:#3b0764; color:#ffffff; text-decoration:none;"
                                    >
                                        <span>Sync to Google Calendar</span>
                                        <span aria-hidden="true">&#8599;</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="hub-app-kv-grid" style="border-top-color:#f3e8ff; border-bottom-color:#f3e8ff;">
                            @if (! empty($round['date_formatted']))
                                <div>
                                    <div class="hub-app-q-label">Interview Date</div>
                                    <div class="hub-app-q-val">{{ $round['date_formatted'] }}</div>
                                </div>
                            @endif
                            @if (! empty($round['time']))
                                <div>
                                    <div class="hub-app-q-label">Time &amp; Timezone</div>
                                    <div class="hub-app-q-val">{{ $round['time'] }}</div>
                                </div>
                            @endif
                            @if ($isOnline)
                                @if (! empty($round['platform_label']))
                                    <div>
                                        <div class="hub-app-q-label">Platform</div>
                                        <div class="hub-app-q-val">{{ $round['platform_label'] }}</div>
                                    </div>
                                @endif
                                @if (! empty($round['meeting_link']))
                                    <div>
                                        <div class="hub-app-q-label">Meeting Link</div>
                                        <div class="hub-app-q-val">{!! $linkifyValue($round['meeting_link']) !!}</div>
                                    </div>
                                @endif
                            @else
                                @if (! empty($round['location']))
                                    <div>
                                        <div class="hub-app-q-label">Location Address</div>
                                        <div class="hub-app-q-val">{{ $round['location'] }}</div>
                                    </div>
                                @endif
                                @if (! empty($round['map_url']))
                                    <div>
                                        <div class="hub-app-q-label">Google Maps Location Link</div>
                                        <div class="hub-app-q-val">
                                            <a href="{{ $round['map_url'] }}" target="_blank" rel="noopener noreferrer" class="hub-app-link">
                                                Open in Google Maps <span aria-hidden="true">&#8599;</span>
                                            </a>
                                        </div>
                                    </div>
                                @endif
                            @endif
                            @if (! empty($round['contact']))
                                <div>
                                    <div class="hub-app-q-label">Interviewer / Contact Person</div>
                                    <div class="hub-app-q-val">{{ $round['contact'] }}</div>
                                </div>
                            @endif
                            @if (! empty($round['contact_details']))
                                <div>
                                    <div class="hub-app-q-label">Contact Details</div>
                                    <div class="hub-app-q-val">{{ $round['contact_details'] }}</div>
                                </div>
                            @endif
                        </div>

                        @if (! empty($round['instructions']))
                            <div class="hub-app-narrative" style="border-left-color:#3b0764; margin-top:8px;">
                                <div class="hub-app-q-label" style="margin-bottom:4px;">Preparation &amp; Instructions</div>
                                <div style="font-weight:500;">{!! $linkifyValue($round['instructions']) !!}</div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Responses Section --}}
    @if (! empty($normalizedAnswers))
        <div>
            <p class="hub-app-section-label">Applicant Responses</p>

            @if (! empty($shortAnswers))
                <div class="hub-app-kv-grid">
                    @foreach ($shortAnswers as $ans)
                        <div>
                            <div class="hub-app-q-label">{{ $ans['label'] ?? 'Field' }}</div>
                            <div class="hub-app-q-val">{!! $linkifyValue($ans['display'] ?? '') !!}</div>
                        </div>
                    @endforeach
                </div>
            @endif

            @foreach ($longAnswers as $ans)
                <div class="hub-app-narrative">
                    <div class="hub-app-q-label" style="margin-bottom:4px;">{{ $ans['label'] ?? 'Response' }}</div>
                    <div style="font-weight:500;">{!! $linkifyValue($ans['display'] ?? '') !!}</div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Documents Section --}}
    <div>
        <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:6px;">
            <p class="hub-app-section-label" style="margin:0;">
                Documents ({{ count($documents) }})
            </p>

            @if (! empty($documents))
                <a
                    href="{{ route('hub.applications.documents-zip', $application->id) }}"
                    class="hub-app-btn"
                    style="background-color:#059669; color:#ffffff;"
                >
                    <span>&#8595;</span>
                    <span>Download All (ZIP)</span>
                </a>
            @endif
        </div>

        @if (! empty($documents))
            <div>
                @foreach ($documents as $idx => $doc)
                    @php
                        $origName = (string) ($doc['original_name'] ?? basename((string) ($doc['path'] ?? '')));
                        $ext = strtolower((string) pathinfo($origName, PATHINFO_EXTENSION));
                        $isImage = in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true);
                        $isPdf = ($ext === 'pdf');
                        $isPreviewable = $isPdf || $isImage;
                        $viewUrl = route('hub.applications.document', ['application' => $application->id, 'index' => $idx, 'inline' => 1]);
                        $downloadUrl = route('hub.applications.document', ['application' => $application->id, 'index' => $idx]);
                        $badgeColors = $isPdf
                            ? ['bg' => '#fee2e2', 'text' => '#b91c1c', 'label' => 'PDF']
                            : ($isImage
                                ? ['bg' => '#ede9fe', 'text' => '#6d28d9', 'label' => strtoupper($ext ?: 'IMG')]
                                : ['bg' => '#dbeafe', 'text' => '#1d4ed8', 'label' => strtoupper($ext ?: 'DOC')]);
                    @endphp
                    <div class="hub-app-doc-row">
                        <div style="display:flex; align-items:center; gap:10px; min-width:0; flex:1;">
                            <span
                                class="hub-app-file-badge"
                                style="background-color:{{ $badgeColors['bg'] }}; color:{{ $badgeColors['text'] }};"
                            >
                                {{ $badgeColors['label'] }}
                            </span>
                            <div style="min-width:0; flex:1;">
                                <div style="font-size:12.5px; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                    {{ $doc['label'] ?? 'Document' }}
                                </div>
                                <div style="font-size:11px; color:#64748b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                    {{ $origName }}
                                    @if (! empty($doc['size']))
                                        &middot; {{ number_format(((int) $doc['size']) / 1024, 1) }} KB
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div style="display:flex; align-items:center; gap:6px; flex-shrink:0;">
                            @if ($isPreviewable)
                                <button
                                    type="button"
                                    data-hub-doc-view="1"
                                    data-doc-label="{{ $doc['label'] ?? 'Document' }}"
                                    data-doc-name="{{ $origName }}"
                                    data-doc-kind="{{ $isPdf ? 'pdf' : 'image' }}"
                                    data-doc-view-url="{{ $viewUrl }}"
                                    data-doc-download-url="{{ $downloadUrl }}"
                                    class="hub-app-btn"
                                    style="background-color:#6d28d9; color:#ffffff;"
                                >
                                    View
                                </button>
                            @else
                                <a
                                    href="{{ $viewUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="hub-app-btn"
                                    style="background-color:#6d28d9; color:#ffffff;"
                                >
                                    View
                                </a>
                            @endif

                            <a
                                href="{{ $downloadUrl }}"
                                class="hub-app-btn"
                                style="background-color:#0f172a; color:#ffffff;"
                            >
                                Download
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p style="font-size:12px; color:#94a3b8;">No documents uploaded.</p>
        @endif
    </div>

    @if (filled($application->reviewer_notes))
        <div style="padding:10px 12px; border-left:3px solid #f59e0b; background:#fffbeb; border-radius:0 8px 8px 0; font-size:12px; color:#78350f;">
            <span style="font-weight:800; text-transform:uppercase; letter-spacing:0.06em; font-size:10.5px;">Reviewer Notes:</span>
            <div style="margin-top:3px;">{!! $linkifyValue($application->reviewer_notes) !!}</div>
        </div>
    @endif
</div>
