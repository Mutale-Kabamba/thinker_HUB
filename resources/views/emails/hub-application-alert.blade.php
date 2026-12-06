@php
    $replyHref = 'mailto:' . $application->applicant_email . '?subject=' . rawurlencode('Re: ' . $post->title . ' (' . $application->reference_code . ')');
@endphp

@extends('emails.layouts.thinker', [
    'title' => 'New Candidate Application: ' . $application->applicant_name . ' — think.er HUB',
    'preheader' => $application->applicant_name . ' applied for ' . $post->title . ' (' . $application->reference_code . ').',
    'eyebrow' => 'New Opportunity Applicant',
    'eyebrowColor' => '#FCD34D',
    'heading' => $post->title,
    'subtitle' => 'Application ' . $application->reference_code . ' from ' . $application->applicant_name,
    'ctaUrl' => $inboxUrl,
    'ctaLabel' => 'Open Applicant Inbox',
    'footerNote' => 'Reply-To is set to ' . $application->applicant_email . '. Review full details and download attachments from your Employer Portal.',
])

@section('content')
  <p style="margin: 0 0 18px 0; font-size: 15px; line-height: 24px; color: #334155;">
    You received a new application for <strong style="color: #0F172A;">{{ $post->title }}</strong> on think.er HUB.
  </p>

  <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; margin: 0 0 20px 0;">
    <tr>
      <td style="padding: 18px 22px;">
        <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%">
          <tr>
            <td width="32%" style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600;">Reference</td>
            <td style="padding: 6px 0; font-size: 14px; color: #6D28D9; font-weight: 800;">{{ $application->reference_code }}</td>
          </tr>
          <tr>
            <td style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600; border-top: 1px solid #E2E8F0;">Candidate</td>
            <td style="padding: 6px 0; font-size: 14px; color: #0F172A; font-weight: 700; border-top: 1px solid #E2E8F0;">{{ $application->applicant_name }}</td>
          </tr>
          <tr>
            <td style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600; border-top: 1px solid #E2E8F0;">Email</td>
            <td style="padding: 6px 0; font-size: 14px; font-weight: 600; border-top: 1px solid #E2E8F0;">
              <a href="{{ $replyHref }}" style="color: #006A67; text-decoration: underline;">{{ $application->applicant_email }}</a>
            </td>
          </tr>
          @if ($application->applicant_phone)
            <tr>
              <td style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600; border-top: 1px solid #E2E8F0;">Phone</td>
              <td style="padding: 6px 0; font-size: 14px; color: #0F172A; border-top: 1px solid #E2E8F0;">{{ $application->applicant_phone }}</td>
            </tr>
          @endif
        </table>
      </td>
    </tr>
  </table>

  @if (! empty($application->answers))
    <p style="margin: 0 0 8px 0; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #64748B;">
      Applicant Answers
    </p>
    <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; border-left: 4px solid #6D28D9; border-radius: 4px; margin: 0 0 18px 0;">
      <tr>
        <td style="padding: 16px 20px;">
          @foreach ($application->answers as $ans)
            <div style="margin-bottom: 12px;">
              <div style="font-size: 12px; font-weight: 700; color: #475569;">{{ $ans['label'] ?? '' }}</div>
              <div style="font-size: 14px; color: #0F172A; margin-top: 2px; word-break: break-word;">
                {!! nl2br(e(is_bool($ans['value'] ?? null) ? ($ans['value'] ? 'Yes' : 'No') : ((string) ($ans['value'] ?? '—')))) !!}
              </div>
            </div>
          @endforeach
        </td>
      </tr>
    </table>
  @endif

  @if (! empty($application->documents))
    <p style="margin: 0 0 8px 0; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #64748B;">
      Uploaded Documents ({{ count($application->documents) }})
    </p>
    <ul style="margin: 0 0 8px 18px; padding: 0; font-size: 13px; color: #334155;">
      @foreach ($application->documents as $doc)
        <li style="margin-bottom: 4px;">
          <strong>{{ $doc['label'] ?? 'Document' }}:</strong> {{ $doc['original_name'] ?? basename((string) ($doc['path'] ?? '')) }}
        </li>
      @endforeach
    </ul>
  @endif
@endsection
