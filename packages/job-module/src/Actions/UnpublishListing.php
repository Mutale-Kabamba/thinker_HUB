<?php

namespace Thinker\JobModule\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Thinker\JobModule\Enums\ListingStatus;
use Thinker\JobModule\Events\ListingUnpublished;
use Thinker\JobModule\Models\JobListing;

class UnpublishListing
{
    public function handle(JobListing $listing, ?Authenticatable $admin): JobListing
    {
        if ($listing->status !== ListingStatus::Published) {
            return $listing;
        }

        $listing->status = ListingStatus::Unpublished;
        $listing->save();

        ListingUnpublished::dispatch($listing, $admin);

        return $listing;
    }
}
