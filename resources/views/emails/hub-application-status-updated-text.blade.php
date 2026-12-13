@php
    $extra = is_array($post->extra) ? $post->extra : [];
    $organization = (string) ($extra['provider'] ?? ($post->author?->company ?: ($post->author?->name ?? 'think.er HUB')));
    $firstName = \Illuminate\Support\Str::before(trim((string) $application->applicant_name) ?: 'there', ' ');
    $status = (string) $application->status;
    $intro = match (true) {
        $isScheduleUpdate => 'The interview schedule for your application has been updated. Please review the latest details below.',
        $status === 'under_review' => 'Your application is now being reviewed by the employer.',
        $status === 'shortlisted' => 'Congratulations! You have been shortlisted. The employer will be in touch with the next steps.',
        $status === 'interview' => 'Great news: you have been invited to interview. Your interview details are below.',
        $status === 'accepted' => 'Congratulations! Your application has been successful. The employer will contact you directly with the next steps.',
        $status === 'rejected' => 'Thank you for applying. After careful consideration, the employer has decided not to move forward with your application at this time. Keep exploring other opportunities on the Hub.',
        default => 'There is an update on your application.',
    };
@endphp
think.er HUB - Application Update

Hi {{ $firstName }},

{{ $intro }}

Opportunity: {{ $post->title }} ({{ $organization }})
Reference: {{ $application->reference_code }}
Current status: {{ $statusLabel }}
@if (! empty($schedule['rounds']))
@foreach ($schedule['rounds'] as $round)

{{ $schedule['rounds_count'] > 1 ? 'ROUND ' . $round['round_number'] . ' OF ' . $schedule['rounds_count'] : 'INTERVIEW' }}{{ ! empty($round['title']) ? ' - ' . $round['title'] : '' }}
@if (! empty($round['interview_type_label']))Type: {{ $round['interview_type_label'] }}
@endif
@if (! empty($round['date_formatted']))Date: {{ $round['date_formatted'] }}
@endif
@if (! empty($round['time']))Time: {{ $round['time'] }}
@endif
@if (! empty($round['format_label']))Format: {{ $round['format_label'] }}{{ ! empty($round['platform_label']) ? ' (' . $round['platform_label'] . ')' : '' }}
@endif
@if (($round['format_key'] ?? null) === 'physical' && ! empty($round['location']))Venue: {{ $round['location'] }}
@endif
@if (($round['format_key'] ?? null) === 'physical' && ! empty($round['map_url']))Directions: {{ $round['map_url'] }}
@endif
@if (($round['format_key'] ?? null) !== 'physical' && ! empty($round['meeting_link']))Meeting link: {{ $round['meeting_link'] }}
@endif
@if (! empty($round['contact']))Contact: {{ $round['contact'] }}{{ ! empty($round['contact_details']) ? ' - ' . $round['contact_details'] : '' }}
@endif
@if (! empty($round['instructions']))How to prepare: {{ $round['instructions'] }}
@endif
@if (! empty($round['google_calendar_url']))Add to Google Calendar: {{ $round['google_calendar_url'] }}
@endif
@endforeach
@endif

Track your application: {{ $trackUrl }}

Questions? Reply to this email to reach {{ $organization }}.
think.er HUB
