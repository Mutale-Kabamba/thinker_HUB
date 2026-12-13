@extends('emails.layouts.thinker', [
    'title' => ($isLive ? 'Approved & live: ' : 'Unpublished: ') . $post->title . ' — think.er HUB',
    'preheader' => $isLive
        ? 'Your ' . strtolower($typeLabel) . ' "' . $post->title . '" is now live on the think.er HUB.'
        : 'Your ' . strtolower($typeLabel) . ' "' . $post->title . '" has been unpublished.',
    'eyebrow' => $isLive ? 'Approved & Live' : 'Unpublished',
    'eyebrowColor' => $isLive ? '#34D399' : '#FBBF24',
    'heading' => $post->title,
    'subtitle' => $typeLabel,
    'ctaUrl' => $isLive ? $publicUrl : $editUrl,
    'ctaLabel' => $isLive ? 'View Live Listing' : 'Edit Listing',
    'footerNote' => 'You are receiving this because you published this listing on think.er HUB.',
])

@section('content')
  <p style="margin: 0 0 18px 0; font-size: 15px; line-height: 24px; color: #334155;">
    Hi {{ \Illuminate\Support\Str::before($recipientName, ' ') }},
  </p>
  @if ($isLive)
    <p style="margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #475569;">
      Good news: an admin approved <strong style="color: #0F172A;">{{ $post->title }}</strong>. It is now visible to everyone on the public Hub.
    </p>
    <p style="margin: 0 0 16px 0; font-size: 14px; line-height: 22px; color: #475569;">
      Share it: <a href="{{ $publicUrl }}" style="color: #6D28D9; font-weight: 600;">{{ $publicUrl }}</a>
    </p>
    @if ($applicationsUrl)
      <p style="margin: 0 0 16px 0; font-size: 14px; line-height: 22px; color: #475569;">
        New applications will arrive in your <a href="{{ $applicationsUrl }}" style="color: #6D28D9; font-weight: 600;">applications inbox</a>, and you'll get an email for each one.
      </p>
    @endif
    <p style="margin: 0; font-size: 13px; line-height: 20px; color: #64748B;">
      Note: editing a live listing sends it back for approval, and it will be hidden until it's approved again.
    </p>
  @else
    <p style="margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #475569;">
      An admin unpublished <strong style="color: #0F172A;">{{ $post->title }}</strong>. It is no longer visible on the public Hub.
    </p>
    <p style="margin: 0; font-size: 14px; line-height: 22px; color: #475569;">
      If you'd like it reviewed again, update the listing and save it. It will go back to the admins for approval. Applications already received stay in your inbox.
    </p>
  @endif
@endsection
