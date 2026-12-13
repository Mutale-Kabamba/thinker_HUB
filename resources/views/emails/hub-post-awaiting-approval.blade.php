@php
    $extra = is_array($post->extra) ? $post->extra : [];
    $author = $post->author;
    $authorLine = trim(($author?->name ?? 'Unknown contributor') . ($author?->company ? ' · ' . $author->company : ''));
@endphp

@extends('emails.layouts.thinker', [
    'title' => ($isReapproval ? 'Re-approval needed: ' : 'Awaiting approval: ') . $post->title . ' — think.er HUB',
    'preheader' => $authorLine . ' submitted a ' . strtolower($typeLabel) . ' for review: ' . $post->title,
    'eyebrow' => $isReapproval ? 'Re-approval Needed' : 'Awaiting Approval',
    'eyebrowColor' => '#FBBF24',
    'heading' => $post->title,
    'subtitle' => $typeLabel . ' by ' . $authorLine,
    'ctaUrl' => $reviewUrl,
    'ctaLabel' => 'Review & Approve',
    'footerNote' => 'You are receiving this because you are a think.er HUB administrator. Contributor posts stay hidden until an admin approves them.',
])

@section('content')
  <p style="margin: 0 0 18px 0; font-size: 15px; line-height: 24px; color: #334155;">
    Hi {{ \Illuminate\Support\Str::before($recipientName, ' ') }},
  </p>
  <p style="margin: 0 0 20px 0; font-size: 15px; line-height: 24px; color: #475569;">
    @if ($isReapproval)
      <strong style="color: #0F172A;">{{ $authorLine }}</strong> edited a listing that was live. It has been hidden from the public Hub until you review and approve the changes.
    @else
      <strong style="color: #0F172A;">{{ $authorLine }}</strong> submitted a new {{ strtolower($typeLabel) }}. It stays hidden from the public Hub until you approve it.
    @endif
  </p>

  <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; margin: 0 0 20px 0;">
    <tr>
      <td style="padding: 18px 22px;">
        <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%">
          <tr>
            <td width="34%" style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600;">Type</td>
            <td style="padding: 6px 0; font-size: 14px; color: #0F172A; font-weight: 700;">{{ $typeLabel }}@if (! empty($extra['opportunity_type'])) · {{ $extra['opportunity_type'] }}@endif</td>
          </tr>
          @if (! empty($extra['provider']))
            <tr>
              <td style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600; border-top: 1px solid #E2E8F0;">Employer</td>
              <td style="padding: 6px 0; font-size: 14px; color: #0F172A; border-top: 1px solid #E2E8F0;">{{ $extra['provider'] }}</td>
            </tr>
          @endif
          @if ($post->opportunity_deadline)
            <tr>
              <td style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600; border-top: 1px solid #E2E8F0;">Deadline</td>
              <td style="padding: 6px 0; font-size: 14px; color: #0F172A; border-top: 1px solid #E2E8F0;">{{ $post->opportunity_deadline->format('D, M j, Y') }}</td>
            </tr>
          @endif
          <tr>
            <td style="padding: 6px 0; font-size: 13px; color: #64748B; font-weight: 600; border-top: 1px solid #E2E8F0;">Submitted by</td>
            <td style="padding: 6px 0; font-size: 14px; color: #0F172A; border-top: 1px solid #E2E8F0;">{{ $authorLine }}@if ($author?->email) <span style="color: #64748B;">({{ $author->email }})</span>@endif</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
@endsection
