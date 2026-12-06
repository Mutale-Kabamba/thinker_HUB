<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class HubOpportunityApplication extends Model
{
    use HasFactory;

    public const STATUSES = [
        'submitted' => 'Submitted',
        'under_review' => 'Under Review',
        'shortlisted' => 'Shortlisted',
        'interview' => 'Interview',
        'accepted' => 'Accepted',
        'rejected' => 'Rejected',
    ];

    public const INTERVIEW_FORMATS = [
        'physical' => 'Physical',
        'online' => 'Online',
    ];

    public const INTERVIEW_TYPES = [
        'standard_oral' => 'Standard Oral',
        'practical' => 'Practical',
        'presentation' => 'Presentation',
        'live_demonstration' => 'Live Demonstration',
        'standard_test_written' => 'Standard Test (Written)',
    ];

    public const ONLINE_PLATFORMS = [
        'google_meet' => 'Google Meet',
        'zoom' => 'Zoom',
        'microsoft_teams' => 'Microsoft Teams',
        'webex' => 'Cisco Webex',
        'skype' => 'Skype',
        'other' => 'Other Platform',
    ];

    public const INTERVIEW_TIMEZONES = [
        'CAT' => 'CAT (Central Africa Time · UTC+2)',
        'SAST' => 'SAST (South Africa Standard Time · UTC+2)',
        'EAT' => 'EAT (East Africa Time · UTC+3)',
        'WAT' => 'WAT (West Africa Time · UTC+1)',
        'GMT' => 'GMT (Greenwich Mean Time · UTC+0)',
        'UTC' => 'UTC (Coordinated Universal Time · UTC+0)',
        'BST' => 'BST (British Summer Time · UTC+1)',
        'CET' => 'CET (Central European Time · UTC+1)',
        'EST' => 'EST (US Eastern · UTC-5)',
        'EDT' => 'EDT (US Eastern Daylight · UTC-4)',
        'CST' => 'CST (US Central · UTC-6)',
        'PST' => 'PST (US Pacific · UTC-8)',
        'IST' => 'IST (India Standard Time · UTC+5:30)',
        'GST' => 'GST (Gulf Standard Time · UTC+4)',
    ];

    /**
     * Build selectable 15-minute interview time slots (plus preserve an existing custom time value when editing).
     *
     * @return array<string, string>
     */
    public static function interviewTimeOptions(?string $preserve = null): array
    {
        $options = [];
        $cursor = \Illuminate\Support\Carbon::createFromTime(6, 0);
        $end = \Illuminate\Support\Carbon::createFromTime(21, 45);

        while ($cursor->lessThanOrEqualTo($end)) {
            $label = $cursor->format('h:i A');
            $options[$label] = $label;
            $cursor->addMinutes(15);
        }

        $cleanPreserve = filled($preserve) ? trim((string) $preserve) : null;
        if ($cleanPreserve !== null && ! array_key_exists($cleanPreserve, $options)) {
            $options = [$cleanPreserve => $cleanPreserve] + $options;
        }

        return $options;
    }

    protected $fillable = [
        'hub_post_id',
        'user_id',
        'reference_code',
        'applicant_name',
        'applicant_email',
        'applicant_phone',
        'answers',
        'documents',
        'status',
        'reviewer_notes',
        'interview_details',
        'reviewed_at',
    ];

    protected $casts = [
        'answers' => 'array',
        'documents' => 'array',
        'interview_details' => 'array',
        'reviewed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $application): void {
            if (empty($application->reference_code)) {
                $application->reference_code = static::generateReferenceCode();
            }
        });
    }

    public static function generateReferenceCode(): string
    {
        do {
            $code = 'TH-' . now()->format('Y') . '-' . Str::upper(Str::random(6));
        } while (static::where('reference_code', $code)->exists());

        return $code;
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(HubPost::class, 'hub_post_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Normalize answers from either structured rows ([{key, label, type, value}]) or flat key => value maps.
     *
     * @return array<int, array{key: string, label: string, type: string, display: string, is_boolean: bool, bool_value: bool, is_url: bool, is_long: bool}>
     */
    public function normalizedAnswers(): array
    {
        $rawAnswers = is_array($this->answers) ? $this->answers : [];
        if ($rawAnswers === []) {
            return [];
        }

        $fieldMeta = [];
        if ($this->post) {
            foreach ($this->post->normalizedFormFields() as $field) {
                $fieldMeta[$field['key']] = [
                    'label' => $field['label'],
                    'type' => $field['type'] ?? 'text',
                ];
            }
        }

        $normalized = [];
        foreach ($rawAnswers as $key => $entry) {
            if (is_array($entry) && (array_key_exists('value', $entry) || array_key_exists('label', $entry) || array_key_exists('key', $entry))) {
                $entryKey = (string) ($entry['key'] ?? $key);
                $entryType = strtolower((string) ($entry['type'] ?? ($fieldMeta[$entryKey]['type'] ?? 'text')));
                $entryLabel = trim((string) ($entry['label'] ?? ($fieldMeta[$entryKey]['label'] ?? Str::headline($entryKey))));
                $rawVal = $entry['value'] ?? '';
            } else {
                $entryKey = (string) $key;
                $entryType = strtolower((string) ($fieldMeta[$entryKey]['type'] ?? 'text'));
                $entryLabel = trim((string) ($fieldMeta[$entryKey]['label'] ?? Str::headline($entryKey)));
                $rawVal = $entry;
            }

            $isBoolean = $entryType === 'checkbox' || is_bool($rawVal);
            $boolVal = false;

            if (is_array($rawVal)) {
                $flat = array_values(array_filter(array_map(
                    fn ($v): string => is_scalar($v) ? trim((string) $v) : '',
                    $rawVal
                ), fn (string $v): bool => $v !== ''));
                $display = implode(', ', $flat);
            } elseif ($isBoolean) {
                $boolVal = is_bool($rawVal)
                    ? $rawVal
                    : in_array(strtolower(trim((string) $rawVal)), ['1', 'true', 'yes', 'on'], true);
                $display = $boolVal ? 'Yes' : 'No';
            } else {
                $display = trim((string) ($rawVal ?? ''));
            }

            $isUrl = $display !== '' && filter_var($display, FILTER_VALIDATE_URL) !== false;
            $isLong = $entryType === 'textarea' || str_contains($display, "\n") || mb_strlen($display) > 75;

            $normalized[] = [
                'key' => $entryKey,
                'label' => $entryLabel !== '' ? $entryLabel : Str::headline($entryKey),
                'type' => $entryType,
                'display' => $display,
                'is_boolean' => $isBoolean,
                'bool_value' => $boolVal,
                'is_url' => $isUrl,
                'is_long' => $isLong,
            ];
        }

        return $normalized;
    }

    /**
     * Normalize full interview schedule across one or multiple rounds (supporting both multi-round and legacy single-round payloads).
     *
     * @return array{rounds_count: int, rounds: array<int, array<string, mixed>>}|null
     */
    public function formattedInterviewSchedule(): ?array
    {
        $raw = is_array($this->interview_details) ? $this->interview_details : [];
        if ($raw === []) {
            return null;
        }

        $rawRounds = [];
        if (isset($raw['rounds']) && is_array($raw['rounds']) && count($raw['rounds']) > 0) {
            $rawRounds = array_values(array_filter($raw['rounds'], fn ($item): bool => is_array($item)));
        } elseif (isset($raw['date']) || isset($raw['time']) || isset($raw['format']) || isset($raw['location_or_link']) || isset($raw['location']) || isset($raw['meeting_link'])) {
            $rawRounds = [$raw];
        }

        if ($rawRounds === []) {
            return null;
        }

        $normalized = [];
        foreach ($rawRounds as $index => $roundRaw) {
            $item = $this->normalizeInterviewRound($roundRaw, $index + 1);
            if ($item !== null) {
                $normalized[] = $item;
            }
        }

        if ($normalized === []) {
            return null;
        }

        $totalRounds = max((int) ($raw['rounds_count'] ?? 0), count($normalized));

        foreach ($normalized as $i => $round) {
            $normalized[$i]['total_rounds'] = $totalRounds;
            $normalized[$i]['google_calendar_url'] = $this->buildGoogleCalendarUrlForRound($round, $totalRounds);
        }

        return [
            'rounds_count' => $totalRounds,
            'rounds' => $normalized,
        ];
    }

    /**
     * Backward-compatible accessor returning the first interview round summary when present.
     */
    public function formattedInterviewDetails(): ?array
    {
        $schedule = $this->formattedInterviewSchedule();

        return $schedule['rounds'][0] ?? null;
    }

    /**
     * Build a pre-filled Google Calendar event creation URL for a specific round (1-based).
     */
    public function googleCalendarUrl(int $roundNumber = 1): ?string
    {
        $schedule = $this->formattedInterviewSchedule();
        if (! $schedule) {
            return null;
        }

        foreach ($schedule['rounds'] as $round) {
            if ((int) ($round['round_number'] ?? 1) === $roundNumber) {
                return $round['google_calendar_url'] ?? null;
            }
        }

        return $schedule['rounds'][0]['google_calendar_url'] ?? null;
    }

    /**
     * Normalize a single round payload from current or legacy field shapes.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>|null
     */
    protected function normalizeInterviewRound(array $raw, int $roundNumber): ?array
    {
        $dateRaw = filled($raw['date'] ?? null) ? trim((string) $raw['date']) : null;
        $rawTimeSlot = filled($raw['time_slot'] ?? null) ? trim((string) $raw['time_slot']) : null;
        $rawTimezone = filled($raw['timezone'] ?? null) ? strtoupper(trim((string) $raw['timezone'])) : null;
        $time = filled($raw['time'] ?? null) ? trim((string) $raw['time']) : null;

        if ($time === null && ($rawTimeSlot !== null || $rawTimezone !== null)) {
            $time = trim(implode(', ', array_filter([$rawTimeSlot, $rawTimezone])));
        }

        if ($rawTimeSlot === null && $time !== null) {
            $tzMatch = null;
            if (preg_match('/\b(CAT|SAST|EAT|WAT|GMT|UTC|BST|CET|EST|EDT|CST|PST|IST|GST)\b/i', $time, $m)) {
                $rawTimezone ??= strtoupper($m[1]);
                $tzMatch = $m[1];
            }

            $stripped = $tzMatch !== null
                ? trim((string) preg_replace('/[,\s\-]*\b' . preg_quote($tzMatch, '/') . '\b[,\s]*/i', ' ', $time), " \t\n\r\0\x0B,")
                : $time;

            if ($stripped !== '') {
                try {
                    $rawTimeSlot = \Illuminate\Support\Carbon::parse($stripped)->format('h:i A');
                } catch (\Throwable) {
                    $rawTimeSlot = $stripped;
                }
            }
        }

        $timezone = ($rawTimezone !== null && array_key_exists($rawTimezone, self::INTERVIEW_TIMEZONES))
            ? $rawTimezone
            : 'CAT';
        $title = filled($raw['title'] ?? null) ? trim((string) $raw['title']) : null;
        $interviewTypeKey = filled($raw['interview_type'] ?? null) ? trim((string) $raw['interview_type']) : null;
        $rawFormat = filled($raw['format'] ?? null) ? trim((string) $raw['format']) : null;

        $formatKey = match ($rawFormat) {
            'physical', 'in_person' => 'physical',
            'online', 'video_call', 'phone_call', 'technical_panel' => 'online',
            default => $rawFormat !== null ? (array_key_exists($rawFormat, self::INTERVIEW_FORMATS) ? $rawFormat : null) : null,
        };

        $legacyLocationOrLink = filled($raw['location_or_link'] ?? null) ? trim((string) $raw['location_or_link']) : null;
        $legacyIsUrl = $legacyLocationOrLink !== null && filter_var($legacyLocationOrLink, FILTER_VALIDATE_URL) !== false;

        if ($formatKey === null) {
            if (filled($raw['meeting_link'] ?? null) || filled($raw['platform'] ?? null) || $legacyIsUrl) {
                $formatKey = 'online';
            } elseif (filled($raw['location'] ?? null) || filled($raw['map_url'] ?? null) || $legacyLocationOrLink !== null) {
                $formatKey = 'physical';
            }
        }

        $location = filled($raw['location'] ?? null)
            ? trim((string) $raw['location'])
            : ($formatKey === 'physical' ? $legacyLocationOrLink : null);

        $mapUrlRaw = filled($raw['map_url'] ?? null) ? trim((string) $raw['map_url']) : null;
        $mapUrl = ($mapUrlRaw !== null && filter_var($mapUrlRaw, FILTER_VALIDATE_URL) !== false) ? $mapUrlRaw : null;

        $meetingLinkRaw = filled($raw['meeting_link'] ?? null)
            ? trim((string) $raw['meeting_link'])
            : ($formatKey === 'online' ? $legacyLocationOrLink : null);
        $isMeetingUrl = $meetingLinkRaw !== null && filter_var($meetingLinkRaw, FILTER_VALIDATE_URL) !== false;

        $platformKey = filled($raw['platform'] ?? null) ? trim((string) $raw['platform']) : null;
        if ($formatKey === 'online' && $platformKey === null && $meetingLinkRaw !== null) {
            $lowerLink = strtolower($meetingLinkRaw);
            if (str_contains($lowerLink, 'meet.google.')) {
                $platformKey = 'google_meet';
            } elseif (str_contains($lowerLink, 'zoom.us')) {
                $platformKey = 'zoom';
            } elseif (str_contains($lowerLink, 'teams.microsoft.') || str_contains($lowerLink, 'teams.live.')) {
                $platformKey = 'microsoft_teams';
            } elseif (str_contains($lowerLink, 'webex.')) {
                $platformKey = 'webex';
            } elseif (str_contains($lowerLink, 'skype.')) {
                $platformKey = 'skype';
            }
        }

        $contact = filled($raw['contact'] ?? null) ? trim((string) $raw['contact']) : null;
        $contactDetails = filled($raw['contact_details'] ?? null) ? trim((string) $raw['contact_details']) : null;
        $instructions = filled($raw['instructions'] ?? null) ? trim((string) $raw['instructions']) : null;

        if (! $dateRaw && ! $time && ! $interviewTypeKey && ! $formatKey && ! $location && ! $mapUrl && ! $meetingLinkRaw && ! $contact && ! $contactDetails && ! $instructions) {
            return null;
        }

        $dateFormatted = $dateRaw;
        if ($dateRaw !== null) {
            try {
                $dateFormatted = \Illuminate\Support\Carbon::parse($dateRaw)->format('D, M j, Y');
            } catch (\Throwable) {
                $dateFormatted = $dateRaw;
            }
        }

        return [
            'round_number' => $roundNumber,
            'title' => $title,
            'interview_type_key' => $interviewTypeKey,
            'interview_type_label' => $interviewTypeKey !== null
                ? (self::INTERVIEW_TYPES[$interviewTypeKey] ?? Str::headline($interviewTypeKey))
                : null,
            'format_key' => $formatKey,
            'format_label' => $formatKey !== null
                ? (self::INTERVIEW_FORMATS[$formatKey] ?? Str::headline($formatKey))
                : null,
            'platform_key' => $platformKey,
            'platform_label' => $platformKey !== null
                ? (self::ONLINE_PLATFORMS[$platformKey] ?? Str::headline($platformKey))
                : null,
            'date_raw' => $dateRaw,
            'date_formatted' => $dateFormatted,
            'time' => $time,
            'time_slot' => $rawTimeSlot,
            'timezone' => $timezone,
            'location' => $location,
            'map_url' => $mapUrl,
            'meeting_link' => $meetingLinkRaw,
            'is_meeting_url' => $isMeetingUrl,
            'location_or_link' => $formatKey === 'online' ? ($meetingLinkRaw ?? $location) : ($location ?? $meetingLinkRaw),
            'is_link' => $formatKey === 'online' ? $isMeetingUrl : ($location !== null && filter_var($location, FILTER_VALIDATE_URL) !== false),
            'contact' => $contact,
            'contact_details' => $contactDetails,
            'instructions' => $instructions,
        ];
    }

    /**
     * Build a pre-filled Google Calendar event URL for a normalized interview round.
     *
     * @param  array<string, mixed>  $round
     */
    protected function buildGoogleCalendarUrlForRound(array $round, int $totalRounds = 1): ?string
    {
        $dateRaw = $round['date_raw'] ?? null;
        if (! $dateRaw) {
            return null;
        }

        $ianaTz = 'Africa/Lusaka';
        $timeRaw = trim((string) ($round['time'] ?? ''));

        $tzMap = [
            'CAT' => 'Africa/Lusaka',
            'SAST' => 'Africa/Johannesburg',
            'EAT' => 'Africa/Nairobi',
            'WAT' => 'Africa/Lagos',
            'GMT' => 'UTC',
            'UTC' => 'UTC',
            'BST' => 'Europe/London',
            'CET' => 'Europe/Berlin',
            'EST' => 'America/New_York',
            'EDT' => 'America/New_York',
            'CST' => 'America/Chicago',
            'PST' => 'America/Los_Angeles',
            'IST' => 'Asia/Kolkata',
            'GST' => 'Asia/Dubai',
        ];

        $timeWithoutTz = $timeRaw;
        if ($timeRaw !== '' && preg_match('/\b(CAT|SAST|EAT|WAT|GMT|UTC|BST|CET|EST|EDT|CST|PST|IST|GST)\b/i', $timeRaw, $tzMatch)) {
            $ianaTz = $tzMap[strtoupper($tzMatch[1])] ?? $ianaTz;
            $timeWithoutTz = trim((string) preg_replace('/[,\s\-]*\b' . preg_quote($tzMatch[1], '/') . '\b[,\s]*/i', ' ', $timeRaw));
        } elseif ($timeRaw !== '' && preg_match('~\b([A-Za-z]+/[A-Za-z_]+)\b~', $timeRaw, $ianaMatch)) {
            if (in_array($ianaMatch[1], timezone_identifiers_list(), true)) {
                $ianaTz = $ianaMatch[1];
                $timeWithoutTz = trim(str_replace($ianaMatch[1], '', $timeRaw));
            }
        }

        try {
            $baseDate = \Illuminate\Support\Carbon::parse($dateRaw, $ianaTz)->startOfDay();
        } catch (\Throwable) {
            return null;
        }

        $dateYmd = $baseDate->format('Y-m-d');
        $datesParam = $baseDate->format('Ymd') . '/' . $baseDate->copy()->addDay()->format('Ymd');

        if ($timeWithoutTz !== '') {
            $parts = preg_split('/\s*(?:-|to|–|—)\s*/i', trim($timeWithoutTz, " \t\n\r\0\x0B,")) ?: [];
            $startRaw = trim((string) ($parts[0] ?? ''));
            $endRaw = trim((string) ($parts[1] ?? ''));

            if ($startRaw !== '') {
                try {
                    $startAt = \Illuminate\Support\Carbon::parse($dateYmd . ' ' . $startRaw, $ianaTz);
                    $endAt = $startAt->copy()->addHour();

                    if ($endRaw !== '') {
                        try {
                            $parsedEnd = \Illuminate\Support\Carbon::parse($dateYmd . ' ' . $endRaw, $ianaTz);
                            if ($parsedEnd->greaterThan($startAt)) {
                                $endAt = $parsedEnd;
                            }
                        } catch (\Throwable) {
                            // Fall back to default 1-hour duration
                        }
                    }

                    $datesParam = $startAt->copy()->utc()->format('Ymd\THis\Z') . '/' . $endAt->copy()->utc()->format('Ymd\THis\Z');
                } catch (\Throwable) {
                    // Keep all-day date range fallback when free-text time cannot be parsed
                }
            }
        }

        $jobTitle = trim((string) ($this->post?->title ?? 'Job Interview'));
        $provider = trim((string) ($this->post?->extra['provider'] ?? ''));
        $roundNumber = (int) ($round['round_number'] ?? 1);
        $roundPrefix = $totalRounds > 1 ? "Interview (Round {$roundNumber} of {$totalRounds})" : 'Interview';
        if (! empty($round['interview_type_label'])) {
            $roundPrefix .= ' · ' . $round['interview_type_label'];
        }
        $eventTitle = $provider !== '' ? "{$roundPrefix}: {$jobTitle} ({$provider})" : "{$roundPrefix}: {$jobTitle}";

        $locationForCalendar = match ($round['format_key'] ?? null) {
            'online' => $round['meeting_link'] ?: ($round['platform_label'] ?: null),
            'physical' => $round['location'] ?: ($round['map_url'] ?: null),
            default => $round['location_or_link'] ?? ($round['map_url'] ?? null),
        };

        $detailLines = array_filter([
            'Reference: ' . $this->reference_code,
            'Role: ' . $jobTitle,
            $provider !== '' ? 'Employer: ' . $provider : null,
            $totalRounds > 1 ? "Round: {$roundNumber} of {$totalRounds}" . (! empty($round['title']) ? ' (' . $round['title'] . ')' : '') : (! empty($round['title']) ? 'Stage: ' . $round['title'] : null),
            ! empty($round['interview_type_label']) ? 'Interview Type: ' . $round['interview_type_label'] : null,
            ! empty($round['format_label']) ? 'Format: ' . $round['format_label'] . (! empty($round['platform_label']) ? ' (' . $round['platform_label'] . ')' : '') : null,
            $timeRaw !== '' ? 'Scheduled Time: ' . $timeRaw : null,
            ! empty($round['location']) ? 'Venue Address: ' . $round['location'] : null,
            ! empty($round['map_url']) ? 'Google Maps Directions: ' . $round['map_url'] : null,
            ! empty($round['meeting_link']) ? 'Meeting Link: ' . $round['meeting_link'] : null,
            ! empty($round['contact']) ? 'Interviewer / Contact Person: ' . $round['contact'] : null,
            ! empty($round['contact_details']) ? 'Contact Details: ' . $round['contact_details'] : null,
            ! empty($round['instructions']) ? "\nPreparation & Instructions:\n" . $round['instructions'] : null,
            "\nTrack Application: " . url('/hub?track=' . $this->reference_code),
        ]);

        $params = array_filter([
            'action' => 'TEMPLATE',
            'text' => $eventTitle,
            'dates' => $datesParam,
            'ctz' => $ianaTz,
            'location' => $locationForCalendar,
            'details' => implode("\n", $detailLines),
        ], fn ($value): bool => $value !== null && $value !== '');

        return 'https://calendar.google.com/calendar/render?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }
}
