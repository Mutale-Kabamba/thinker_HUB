@php
    $extra = is_array($post->extra) ? $post->extra : [];
    $organization = (string) ($extra['provider'] ?? ($post->author?->company ?: ($post->author?->name ?? 'Thinker HUB')));
@endphp
think.er HUB - Application Confirmation

Hi {{ $application->applicant_name }},

Your application for {{ $post->title }} ({{ $organization }}) has been received.

REFERENCE CODE: {{ $application->reference_code }}
Applicant: {{ $application->applicant_name }}
Email: {{ $application->applicant_email }}
@if ($application->applicant_phone)
Phone: {{ $application->applicant_phone }}
@endif
Submitted: {{ $application->created_at->format('D, M j, Y \a\t g:i A') }}
@if (! empty($application->answers))

YOUR RESPONSES:
@foreach ($application->answers as $ans)
- {{ $ans['label'] ?? '' }}: {{ is_bool($ans['value'] ?? null) ? ($ans['value'] ? 'Yes' : 'No') : ((string) ($ans['value'] ?? '-')) }}
@endforeach
@endif
@if (! empty($application->documents))

UPLOADED DOCUMENTS:
@foreach ($application->documents as $doc)
- {{ $doc['label'] ?? 'Document' }}: {{ $doc['original_name'] ?? basename((string) ($doc['path'] ?? '')) }}
@endforeach
@endif

View Listing: {{ route('hub.show', $post->slug) }}

Keep your reference code ({{ $application->reference_code }}) for your records.
think.er HUB
