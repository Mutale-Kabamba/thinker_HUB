<x-mail::message>
# {{ $listing->title }}

Hi {{ $application->applicant_name }},

{{ $message }}

<x-mail::panel>
**Reference:** {{ $application->reference_code }}<br>
**Status:** {{ $application->status->label() }}
@if ($listing->organization)
<br>**Organisation:** {{ $listing->organization }}
@endif
</x-mail::panel>

@foreach ($rounds as $round)
## {{ $round->heading() }}

@if ($round->interview_type)
**Type:** {{ $round->interview_type->label() }}<br>
@endif
@if ($round->dateLabel())
**Date:** {{ $round->dateLabel() }}<br>
@endif
@if ($round->timeLabel())
**Time:** {{ $round->timeLabel() }}<br>
@endif
@if ($round->whereLabel())
**{{ $round->format?->value === 'online' ? 'Where (online)' : 'Where' }}:** {{ $round->whereLabel() }}<br>
@endif
@if ($round->format?->value === 'physical' && $round->map_url)
**Map:** {{ $round->map_url }}<br>
@endif
@if ($round->contact)
**Contact:** {{ $round->contact }}@if ($round->contact_details) ({{ $round->contact_details }})@endif<br>
@endif
@if ($round->instructions)

{{ $round->instructions }}
@endif

@if ($calendarUrl = $round->googleCalendarUrl())
<x-mail::button :url="$calendarUrl" color="primary">
Add to Google Calendar
</x-mail::button>
@endif
@endforeach

@if ($trackingUrl)
<x-mail::button :url="$trackingUrl" color="success">
Track your application
</x-mail::button>
@endif

You can reply to this email to contact the employer.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
