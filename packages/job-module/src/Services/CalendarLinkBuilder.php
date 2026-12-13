<?php

namespace Thinker\JobModule\Services;

use Illuminate\Support\Carbon;
use Thinker\JobModule\Enums\InterviewFormat;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Models\InterviewRound;

/** Builds a Google Calendar "create event" link for an interview round. */
class CalendarLinkBuilder
{
    public const BASE_URL = 'https://calendar.google.com/calendar/render';

    public function ianaTimezone(?string $abbreviation): string
    {
        $map = (array) config('job-module.timezones', []);
        $default = (string) config('job-module.default_timezone', 'CAT');
        $abbr = strtoupper((string) ($abbreviation ?: $default));

        return $map[$abbr] ?? ($map[$default] ?? 'UTC');
    }

    /** Returns null when the round has no date. */
    public function forRound(InterviewRound $round): ?string
    {
        if (! $round->date) {
            return null;
        }

        $tz = $this->ianaTimezone($round->timezone);
        $day = Carbon::parse($round->date->format('Y-m-d'), $tz)->startOfDay();
        $dates = $day->format('Ymd').'/'.$day->copy()->addDay()->format('Ymd');

        if ($round->time_slot) {
            try {
                $start = Carbon::parse($day->format('Y-m-d').' '.$round->time_slot, $tz);
                $end = $start->copy()->addHour();

                if ($round->end_time_slot) {
                    $parsedEnd = Carbon::parse($day->format('Y-m-d').' '.$round->end_time_slot, $tz);
                    if ($parsedEnd->greaterThan($start)) {
                        $end = $parsedEnd;
                    }
                }

                $dates = $start->copy()->utc()->format('Ymd\THis\Z').'/'.$end->copy()->utc()->format('Ymd\THis\Z');
            } catch (\Throwable) {
                // Unparseable time: keep the all-day event.
            }
        }

        $application = $round->application;
        $listing = $application?->listing;

        $prefix = $round->rounds_total > 1 ? "Interview (Round {$round->round_number} of {$round->rounds_total})" : 'Interview';
        if ($round->interview_type) {
            $prefix .= ' · '.$round->interview_type->label();
        }
        $jobTitle = trim((string) ($listing?->title ?? 'Job Interview'));
        $organization = trim((string) ($listing?->organization ?? ''));
        $title = $organization !== '' ? "{$prefix}: {$jobTitle} ({$organization})" : "{$prefix}: {$jobTitle}";

        $location = match ($round->format) {
            InterviewFormat::Online => $round->meeting_link ?: $round->platform?->label(),
            InterviewFormat::Physical => $round->location ?: $round->map_url,
            default => $round->location ?: $round->meeting_link,
        };

        $trackingUrl = $application ? JobModule::trackingUrl($application->reference_code) : null;
        $details = array_filter([
            $application ? 'Reference: '.$application->reference_code : null,
            'Role: '.$jobTitle,
            $round->rounds_total > 1 ? "Round {$round->round_number} of {$round->rounds_total}" : null,
            $round->format === InterviewFormat::Physical && $round->map_url ? 'Map: '.$round->map_url : null,
            $round->contact ? 'Contact: '.$round->contact.($round->contact_details ? ' ('.$round->contact_details.')' : '') : null,
            $round->instructions ? 'Instructions: '.$round->instructions : null,
            $trackingUrl ? 'Track your application: '.$trackingUrl : null,
        ]);

        return self::BASE_URL.'?'.http_build_query(array_filter([
            'action' => 'TEMPLATE',
            'text' => $title,
            'dates' => $dates,
            'ctz' => $tz,
            'details' => implode("\n", $details),
            'location' => $location,
        ], fn ($v) => $v !== null && $v !== ''), '', '&', PHP_QUERY_RFC3986);
    }
}
