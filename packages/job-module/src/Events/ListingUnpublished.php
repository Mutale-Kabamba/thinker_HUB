<?php

namespace Thinker\JobModule\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Thinker\JobModule\Models\JobListing;

class ListingUnpublished
{
    use Dispatchable;

    public function __construct(public readonly JobListing $listing, public readonly mixed $actor = null) {}
}
