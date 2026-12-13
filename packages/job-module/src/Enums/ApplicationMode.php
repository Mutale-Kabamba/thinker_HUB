<?php

namespace Thinker\JobModule\Enums;

enum ApplicationMode: string
{
    case PlatformForm = 'platform_form';
    case Email = 'email';
    case ExternalLink = 'external_link';

    public function label(): string
    {
        return match ($this) {
            self::PlatformForm => 'Apply on the platform',
            self::Email => 'Apply by email',
            self::ExternalLink => 'Apply on an external website',
        };
    }
}
