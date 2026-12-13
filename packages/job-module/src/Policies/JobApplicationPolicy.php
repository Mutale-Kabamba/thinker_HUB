<?php

namespace Thinker\JobModule\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Models\JobApplication;

/** Only admins and the owner of the application's listing can see or act on it. */
class JobApplicationPolicy
{
    public function view(Authenticatable $user, JobApplication $application): bool
    {
        return $this->manage($user, $application);
    }

    public function update(Authenticatable $user, JobApplication $application): bool
    {
        return $this->manage($user, $application);
    }

    public function delete(Authenticatable $user, JobApplication $application): bool
    {
        return $this->manage($user, $application);
    }

    public function downloadDocuments(Authenticatable $user, JobApplication $application): bool
    {
        return $this->manage($user, $application);
    }

    protected function manage(Authenticatable $user, JobApplication $application): bool
    {
        return JobModule::isAdmin($user) || (bool) $application->listing?->isOwnedBy($user);
    }
}
