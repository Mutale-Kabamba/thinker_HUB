<?php

namespace Thinker\JobModule\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Thinker\JobModule\Models\JobApplication;

/** $duplicate = the same email already applied to this listing (only when duplicates are "warn"). */
class ApplicationSubmitted
{
    use Dispatchable;

    public function __construct(public readonly JobApplication $application, public readonly bool $duplicate = false) {}
}
