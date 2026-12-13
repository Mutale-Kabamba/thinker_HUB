<?php

namespace Thinker\JobModule\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Models\JobListing;

class JobListingPolicy
{
    /** Panels list only the user's own listings (admins see all). */
    public function viewAny(Authenticatable $user): bool
    {
        return JobModule::isAdmin($user) || JobModule::canPost($user);
    }

    public function view(?Authenticatable $user, JobListing $listing): bool
    {
        return $listing->isPubliclyVisible() || $this->manage($user, $listing);
    }

    public function create(Authenticatable $user): bool
    {
        return JobModule::isAdmin($user) || JobModule::canPost($user);
    }

    public function update(Authenticatable $user, JobListing $listing): bool
    {
        return $this->manage($user, $listing);
    }

    public function delete(Authenticatable $user, JobListing $listing): bool
    {
        return $this->manage($user, $listing);
    }

    public function approve(Authenticatable $user, JobListing $listing): bool
    {
        return JobModule::isAdmin($user);
    }

    public function unpublish(Authenticatable $user, JobListing $listing): bool
    {
        return JobModule::isAdmin($user);
    }

    public function viewApplications(Authenticatable $user, JobListing $listing): bool
    {
        return $this->manage($user, $listing);
    }

    protected function manage(?Authenticatable $user, JobListing $listing): bool
    {
        return $user !== null && (JobModule::isAdmin($user) || $listing->isOwnedBy($user));
    }
}
