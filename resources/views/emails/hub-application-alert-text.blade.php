think.er HUB - New Opportunity Applicant

You received a new application for {{ $post->title }}.

Reference: {{ $application->reference_code }}
Candidate: {{ $application->applicant_name }}
Email: {{ $application->applicant_email }}
@if ($application->applicant_phone)
Phone: {{ $application->applicant_phone }}
@endif
@if (! empty($application->answers))

APPLICANT RESPONSES:
@foreach ($application->answers as $ans)
- {{ $ans['label'] ?? '' }}: {{ is_bool($ans['value'] ?? null) ? ($ans['value'] ? 'Yes' : 'No') : ((string) ($ans['value'] ?? '-')) }}
@endforeach
@endif
@if (! empty($application->documents))

UPLOADED DOCUMENTS ({{ count($application->documents) }}):
@foreach ($application->documents as $doc)
- {{ $doc['label'] ?? 'Document' }}: {{ $doc['original_name'] ?? basename((string) ($doc['path'] ?? '')) }}
@endforeach
@endif

Review Applicant & Download Documents: {{ $inboxUrl }}
