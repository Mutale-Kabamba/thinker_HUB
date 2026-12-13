<?php

namespace Thinker\JobModule\Enums;

enum InterviewFormat: string
{
    case Physical = 'physical';
    case Online = 'online';

    public function label(): string
    {
        return match ($this) {
            self::Physical => 'In person',
            self::Online => 'Online',
        };
    }
}
