<?php

namespace Thinker\JobModule\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Thinker\JobModule\Enums\ListingStatus;
use Thinker\JobModule\Events\ListingApproved;
use Thinker\JobModule\Models\JobListing;

class ApproveListing
{
    public function handle(JobListing $listing, ?Authenticatable $admin): JobListing
    {
        if ($listing->status === ListingStatus::Published) {
            return $listing;
        }

        $listing->status = ListingStatus::Published;
        $listing->approved_at = now();
        $listing->approved_by = $admin?->getAuthIdentifier();
        $listing->save();

        ListingApproved::dispatch($listing, $admin);

        return $listing;
    }
}
