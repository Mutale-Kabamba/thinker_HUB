@php
    $extra = is_array($post->extra) ? $post->extra : [];
    $organization = (string) ($extra['provider'] ?? ($post->author?->company ?: ($post->author?->name ?? 'Thinker HUB')));
    $listingUrl = route('hub.show', $post->slug);
@endphp

@extends('emails.layouts.thinker', [
    'title' => 'Application Confirmed: ' . $post->title . ' — think.er HUB',
    'preheader' => 'Your application (' . $application->reference_code . ') for ' . $post->title . ' has been received.',
    'eyebrow' => 'Application Confirmation',
    'eyebrowColor' => '#34D399',
    'heading' => 'Application Received',
    'subtitle' => $post->title . ' — ' . $organization,
    'ctaUrl' => $listingUrl,
    'ctaLabel' => 'View Opportunity',
    'footerNote' => 'Keep reference ' . $application->reference_code . ' for your records. You submitted this application on think.er HUB.',
])

@section('content')
  <p style="margin: 0 0 18px 0; font-size: 15px; line-height: 24px; color: #334155;">
    Hi <strong style="color: #0F172A;">{{ $application->applicant_name }}</strong>, your application for
    <strong style="color: #0F172A;">{{ $post->title }}</strong> ({{ $organization }}) has been submitted and forwarded to the employer.
  </p>

  <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; margin: 0 0 20px 0;">
    <tr>
      <td style="padding: 18px 22px;">
        <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%">
          <tr>
            <td width="34%" style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600;">Reference Code</td>
            <td style="padding: 6px 0; font-size: 14px; color: #6D28D9; font-weight: 800;">{{ $application->reference_code }}</td>
          </tr>
          <tr>
            <td style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600; border-top: 1px solid #E2E8F0;">Applicant</td>
            <td style="padding: 6px 0; font-size: 14px; color: #0F172A; font-weight: 700; border-top: 1px solid #E2E8F0;">{{ $application->applicant_name }}</td>
          </tr>
          <tr>
            <td style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600; border-top: 1px solid #E2E8F0;">Email</td>
            <td style="padding: 6px 0; font-size: 14px; color: #0F172A; border-top: 1px solid #E2E8F0;">{{ $application->applicant_email }}</td>
          </tr>
          @if ($application->applicant_phone)
            <tr>
              <td style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600; border-top: 1px solid #E2E8F0;">Phone</td>
              <td style="padding: 6px 0; font-size: 14px; color: #0F172A; border-top: 1px solid #E2E8F0;">{{ $application->applicant_phone }}</td>
            </tr>
          @endif
          <tr>
            <td style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600; border-top: 1px solid #E2E8F0;">Submitted At</td>
            <td style="padding: 6px 0; font-size: 13px; color: #475569; border-top: 1px solid #E2E8F0;">{{ $application->created_at->format('D, M j, Y \a\t g:i A') }}</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  @if (! empty($application->answers))
    <p style="margin: 0 0 8px 0; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #64748B;">
      Your Submitted Responses
    </p>
    <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 6px; margin: 0 0 18px 0;">
      <tr>
        <td style="padding: 14px 18px;">
          @foreach ($application->answers as $ans)
            <div style="margin-bottom: 10px;">
              <div style="font-size: 12px; font-weight: 700; color: #475569;">{{ $ans['label'] ?? '' }}</div>
              <div style="font-size: 14px; color: #0F172A; margin-top: 2px;">{{ is_bool($ans['value'] ?? null) ? ($ans['value'] ? 'Yes' : 'No') : ((string) ($ans['value'] ?? '—')) }}</div>
            </div>
          @endforeach
        </td>
      </tr>
    </table>
  @endif

  @if (! empty($application->documents))
    <p style="margin: 0 0 8px 0; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #64748B;">
      Uploaded Documents
    </p>
    <ul style="margin: 0 0 8px 18px; padding: 0; font-size: 13px; color: #334155;">
      @foreach ($application->documents as $doc)
        <li style="margin-bottom: 4px;"><strong>{{ $doc['label'] ?? 'Document' }}:</strong> {{ $doc['original_name'] ?? basename((string) ($doc['path'] ?? '')) }}</li>
      @endforeach
    </ul>
  @endif
@endsection
