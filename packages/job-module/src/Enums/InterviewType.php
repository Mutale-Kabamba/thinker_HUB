<?php

namespace Thinker\JobModule\Enums;

enum InterviewType: string
{
    case StandardOral = 'standard_oral';
    case Practical = 'practical';
    case Presentation = 'presentation';
    case LiveDemonstration = 'live_demonstration';
    case WrittenTest = 'standard_test_written';

    public function label(): string
    {
        return match ($this) {
            self::StandardOral => 'Standard Oral',
            self::Practical => 'Practical',
            self::Presentation => 'Presentation',
            self::LiveDemonstration => 'Live Demonstration',
            self::WrittenTest => 'Standard Test (Written)',
        };
    }
}
