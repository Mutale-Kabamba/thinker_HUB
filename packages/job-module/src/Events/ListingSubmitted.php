<?php

namespace Thinker\JobModule\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Thinker\JobModule\Models\JobListing;

/** A listing entered (or is still in) pending review. $reapproval = it had been live or was edited. */
class ListingSubmitted
{
    use Dispatchable;

    public function __construct(
        public readonly JobListing $listing,
        public readonly bool $reapproval = false,
        public readonly mixed $actor = null,
    ) {}
}
