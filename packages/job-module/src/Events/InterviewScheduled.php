<?php

namespace Thinker\JobModule\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Support\Collection;
use Thinker\JobModule\Models\JobApplication;

class InterviewScheduled
{
    use Dispatchable;

    /** @param Collection<int, \Thinker\JobModule\Models\InterviewRound> $rounds */
    public function __construct(public readonly JobApplication $application, public readonly Collection $rounds) {}
}
