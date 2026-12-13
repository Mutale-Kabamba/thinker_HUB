@php
    $extra = is_array($post->extra) ? $post->extra : [];
    $organization = (string) ($extra['provider'] ?? ($post->author?->company ?: ($post->author?->name ?? 'think.er HUB')));
    $firstName = \Illuminate\Support\Str::before(trim((string) $application->applicant_name) ?: 'there', ' ');
    $status = (string) $application->status;

    [$eyebrowColor, $heading, $intro] = match (true) {
        $isScheduleUpdate => ['#60A5FA', 'Interview Schedule Updated', 'the interview schedule for your application has been updated. Please review the latest details below.'],
        $status === 'under_review' => ['#5EEAD4', 'Application Under Review', 'your application is now being reviewed by the employer. We\'ll let you know as soon as there is an update.'],
        $status === 'shortlisted' => ['#34D399', 'You\'ve Been Shortlisted', 'congratulations! You have been shortlisted. The employer will be in touch with the next steps.'],
        $status === 'interview' => ['#60A5FA', 'Interview Invitation', 'great news: you have been invited to interview. Your interview details are below.'],
        $status === 'accepted' => ['#34D399', 'Congratulations!', 'your application has been successful. The employer will contact you directly with the next steps.'],
        $status === 'rejected' => ['#FBBF24', 'Application Update', 'thank you for your interest and the time you put into your application. After careful consideration, the employer has decided not to move forward with your application at this time. We encourage you to keep exploring and applying for other opportunities on the Hub.'],
        default => ['#5EEAD4', 'Application Update', 'there is an update on your application.'],
    };
@endphp

@extends('emails.layouts.thinker', [
    'title' => 'Application Update: ' . $post->title . ' — think.er HUB',
    'preheader' => $post->title . ' (' . $application->reference_code . '): ' . ($isScheduleUpdate ? 'interview schedule updated' : $statusLabel),
    'eyebrow' => 'Status: ' . $statusLabel,
    'eyebrowColor' => $eyebrowColor,
    'heading' => $heading,
    'subtitle' => $post->title . ' — ' . $organization,
    'ctaUrl' => $trackUrl,
    'ctaLabel' => 'Track Your Application',
    'footerNote' => 'Reference ' . $application->reference_code . '. You applied for this opportunity on think.er HUB.',
])

@section('content')
  <p style="margin: 0 0 18px 0; font-size: 15px; line-height: 24px; color: #334155;">
    Hi <strong style="color: #0F172A;">{{ $firstName }}</strong>, {{ $intro }}
  </p>

  <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; margin: 0 0 20px 0;">
    <tr>
      <td style="padding: 18px 22px;">
        <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%">
          <tr>
            <td width="34%" style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600;">Opportunity</td>
            <td style="padding: 6px 0; font-size: 14px; color: #0F172A; font-weight: 700;">{{ $post->title }}</td>
          </tr>
          <tr>
            <td style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600; border-top: 1px solid #E2E8F0;">Reference Code</td>
            <td style="padding: 6px 0; font-size: 14px; color: #6D28D9; font-weight: 800; border-top: 1px solid #E2E8F0;">{{ $application->reference_code }}</td>
          </tr>
          <tr>
            <td style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600; border-top: 1px solid #E2E8F0;">Current Status</td>
            <td style="padding: 6px 0; font-size: 14px; color: #0F172A; font-weight: 700; border-top: 1px solid #E2E8F0;">{{ $statusLabel }}</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  @if (! empty($schedule['rounds']))
    <p style="margin: 0 0 8px 0; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #64748B;">
      Interview {{ $schedule['rounds_count'] > 1 ? 'Rounds' : 'Details' }}
    </p>
    @foreach ($schedule['rounds'] as $round)
      <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #FFFFFF; border: 1px solid #E2E8F0; border-left: 3px solid #6D28D9; border-radius: 6px; margin: 0 0 14px 0;">
        <tr>
          <td style="padding: 14px 18px; font-size: 14px; line-height: 22px; color: #334155;">
            <div style="font-size: 14px; font-weight: 800; color: #0F172A; margin-bottom: 6px;">
              @if ($schedule['rounds_count'] > 1)Round {{ $round['round_number'] }} of {{ $schedule['rounds_count'] }}@else Interview @endif
              @if (! empty($round['title'])) · {{ $round['title'] }}@endif
            </div>
            @if (! empty($round['interview_type_label']))<div><strong>Type:</strong> {{ $round['interview_type_label'] }}</div>@endif
            @if (! empty($round['date_formatted']))<div><strong>Date:</strong> {{ $round['date_formatted'] }}</div>@endif
            @if (! empty($round['time']))<div><strong>Time:</strong> {{ $round['time'] }}</div>@endif
            @if (! empty($round['format_label']))<div><strong>Format:</strong> {{ $round['format_label'] }}@if (! empty($round['platform_label'])) ({{ $round['platform_label'] }})@endif</div>@endif
            @if (($round['format_key'] ?? null) === 'physical')
              @if (! empty($round['location']))<div><strong>Venue:</strong> {{ $round['location'] }}</div>@endif
              @if (! empty($round['map_url']))<div><a href="{{ $round['map_url'] }}" style="color: #6D28D9; font-weight: 600;">Get directions</a></div>@endif
            @else
              @if (! empty($round['meeting_link']))
                <div><strong>Meeting link:</strong>
                  @if (! empty($round['is_meeting_url']))<a href="{{ $round['meeting_link'] }}" style="color: #6D28D9; font-weight: 600; word-break: break-all;">{{ $round['meeting_link'] }}</a>@else {{ $round['meeting_link'] }}@endif
                </div>
              @endif
            @endif
            @if (! empty($round['contact']))<div><strong>Contact:</strong> {{ $round['contact'] }}@if (! empty($round['contact_details'])) · {{ $round['contact_details'] }}@endif</div>@endif
            @if (! empty($round['instructions']))
              <div style="margin-top: 8px; padding: 10px 12px; background-color: #F8FAFC; border-radius: 4px; white-space: pre-line;"><strong>How to prepare:</strong><br>{{ $round['instructions'] }}</div>
            @endif
            @if (! empty($round['google_calendar_url']))
              <div style="margin-top: 10px;">
                <a href="{{ $round['google_calendar_url'] }}" target="_blank" style="display: inline-block; background-color: #EDE9FE; color: #5B21B6; font-size: 12px; font-weight: 700; text-decoration: none; padding: 8px 14px; border-radius: 4px;">+ Add to Google Calendar</a>
              </div>
            @endif
          </td>
        </tr>
      </table>
    @endforeach
  @endif

  <p style="margin: 6px 0 0 0; font-size: 13px; line-height: 20px; color: #64748B;">
    Questions? Just reply to this email to reach {{ $organization }}.
  </p>
@endsection
