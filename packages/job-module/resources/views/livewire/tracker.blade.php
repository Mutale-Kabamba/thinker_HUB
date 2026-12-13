<div class="job-module-tracker">
    <form wire:submit="track">
        <label>Reference code
            <input type="text" wire:model="code" placeholder="JM-2026-ABC123" autocomplete="off">
        </label>
        @error('code') <p role="alert">{{ $message }}</p> @enderror

        <label>Email used to apply
            <input type="email" wire:model="email" autocomplete="email">
        </label>
        @error('email') <p role="alert">{{ $message }}</p> @enderror

        <button type="submit">Track application</button>
    </form>

    @if ($notFound)
        <p role="alert">No application matches that reference code and email.</p>
    @endif

    @if ($result)
        <div role="status">
            <h3>{{ $result['listing']['title'] }}</h3>
            @if ($result['listing']['organization']) <p>{{ $result['listing']['organization'] }}</p> @endif
            <p>Reference <strong>{{ $result['reference_code'] }}</strong> · Status: <strong>{{ $result['status_label'] }}</strong></p>

            @foreach ($result['interview_rounds'] as $round)
                <div wire:key="round-{{ $round['round_number'] }}">
                    <h4>{{ $round['rounds_total'] > 1 ? 'Round '.$round['round_number'].' of '.$round['rounds_total'] : 'Interview' }}{{ $round['title'] ? ': '.$round['title'] : '' }}</h4>
                    <ul>
                        @if ($round['interview_type_label']) <li>Type: {{ $round['interview_type_label'] }}</li> @endif
                        @if ($round['date_label']) <li>Date: {{ $round['date_label'] }}</li> @endif
                        @if ($round['time_slot']) <li>Time: {{ $round['time_slot'] }}{{ $round['end_time_slot'] ? ' – '.$round['end_time_slot'] : '' }} {{ $round['timezone'] }}</li> @endif
                        @if ($round['format'] === 'online')
                            <li>Online{{ $round['platform_label'] ? ' · '.$round['platform_label'] : '' }}
                                @if ($round['meeting_link']) · <a href="{{ $round['meeting_link'] }}" rel="noopener" target="_blank">Join link</a> @endif</li>
                        @elseif ($round['location'])
                            <li>Venue: {{ $round['location'] }}
                                @if ($round['map_url']) · <a href="{{ $round['map_url'] }}" rel="noopener" target="_blank">Map</a> @endif</li>
                        @endif
                        @if ($round['contact']) <li>Contact: {{ $round['contact'] }} {{ $round['contact_details'] }}</li> @endif
                        @if ($round['instructions']) <li>{{ $round['instructions'] }}</li> @endif
                    </ul>
                    @if ($round['google_calendar_url'])
                        <a href="{{ $round['google_calendar_url'] }}" target="_blank" rel="noopener">Add to Google Calendar</a>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
