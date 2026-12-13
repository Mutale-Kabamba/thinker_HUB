<?php

namespace Thinker\JobModule\Enums;

enum MeetingPlatform: string
{
    case GoogleMeet = 'google_meet';
    case Zoom = 'zoom';
    case MicrosoftTeams = 'microsoft_teams';
    case Webex = 'webex';
    case Skype = 'skype';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::GoogleMeet => 'Google Meet',
            self::Zoom => 'Zoom',
            self::MicrosoftTeams => 'Microsoft Teams',
            self::Webex => 'Cisco Webex',
            self::Skype => 'Skype',
            self::Other => 'Other platform',
        };
    }

    public static function guessFromLink(?string $link): ?self
    {
        $l = strtolower((string) $link);

        return match (true) {
            $l === '' => null,
            str_contains($l, 'meet.google.') => self::GoogleMeet,
            str_contains($l, 'zoom.us') => self::Zoom,
            str_contains($l, 'teams.microsoft.'), str_contains($l, 'teams.live.') => self::MicrosoftTeams,
            str_contains($l, 'webex.') => self::Webex,
            str_contains($l, 'skype.') => self::Skype,
            default => null,
        };
    }
}
