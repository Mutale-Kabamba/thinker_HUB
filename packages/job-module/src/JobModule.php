<?php

namespace Thinker\JobModule;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Thinker\JobModule\Models\JobListing;

/**
 * Extension hooks the host app sets, usually in a service provider's boot():
 *
 *   JobModule::resolveAdminUsing(fn ($user) => $user->hasRole('admin'));
 *   JobModule::canPostUsing(fn ($user) => $user->is_employer);
 *   JobModule::adminsUsing(fn () => User::role('admin')->get());
 */
class JobModule
{
    protected ?Closure $adminResolver = null;

    protected ?Closure $canPostResolver = null;

    protected ?Closure $adminsResolver = null;

    protected ?Closure $listingUrlResolver = null;

    protected ?Closure $inboxUrlResolver = null;

    protected ?Closure $trackingUrlResolver = null;

    protected ?Closure $adminUrlResolver = null;

    public function resolveAdminUsing(Closure $callback): static
    {
        $this->adminResolver = $callback;

        return $this;
    }

    public function canPostUsing(Closure $callback): static
    {
        $this->canPostResolver = $callback;

        return $this;
    }

    public function adminsUsing(Closure $callback): static
    {
        $this->adminsResolver = $callback;

        return $this;
    }

    public function listingUrlUsing(Closure $callback): static
    {
        $this->listingUrlResolver = $callback;

        return $this;
    }

    public function inboxUrlUsing(Closure $callback): static
    {
        $this->inboxUrlResolver = $callback;

        return $this;
    }

    public function adminUrlUsing(Closure $callback): static
    {
        $this->adminUrlResolver = $callback;

        return $this;
    }

    /** Where an admin reviews and approves a listing. */
    public function adminUrl(JobListing $listing): ?string
    {
        if ($this->adminUrlResolver) {
            return ($this->adminUrlResolver)($listing);
        }

        $pattern = config('job-module.admin_url');

        return $pattern ? str_replace('{id}', (string) $listing->getKey(), $pattern) : null;
    }

    public function trackingUrlUsing(Closure $callback): static
    {
        $this->trackingUrlResolver = $callback;

        return $this;
    }

    /**
     * Default: a `job-module.admin` gate if defined, else an `is_admin` attribute, else a `role` of "admin".
     */
    public function isAdmin(mixed $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->adminResolver) {
            return (bool) ($this->adminResolver)($user);
        }

        if ($user instanceof Authenticatable && Gate::has('job-module.admin')) {
            return Gate::forUser($user)->allows('job-module.admin');
        }

        if (isset($user->is_admin)) {
            return (bool) $user->is_admin;
        }

        return ($user->role ?? null) === 'admin';
    }

    /** Default: any signed-in user can post. */
    public function canPost(mixed $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->canPostResolver ? (bool) ($this->canPostResolver)($user) : true;
    }

    /**
     * Users who receive approval alerts. Default: users whose is_admin (or role = admin) is set.
     *
     * @return Collection<int, mixed>
     */
    public function admins(): Collection
    {
        if ($this->adminsResolver) {
            return collect(($this->adminsResolver)());
        }

        $model = config('job-module.user_model');
        if (! is_string($model) || ! class_exists($model)) {
            return collect();
        }

        try {
            $instance = new $model;
            $table = $instance->getTable();
            $schema = $instance->getConnection()->getSchemaBuilder();

            if ($schema->hasColumn($table, 'is_admin')) {
                return $model::query()->where('is_admin', true)->get();
            }

            if ($schema->hasColumn($table, 'role')) {
                return $model::query()->where('role', 'admin')->get();
            }
        } catch (\Throwable) {
            // fall through
        }

        return collect();
    }

    public function listingUrl(JobListing $listing): ?string
    {
        if ($this->listingUrlResolver) {
            return ($this->listingUrlResolver)($listing);
        }

        $pattern = config('job-module.listing_url');

        return $pattern ? str_replace('{slug}', $listing->slug, $pattern) : null;
    }

    public function inboxUrl(JobListing $listing): ?string
    {
        if ($this->inboxUrlResolver) {
            return ($this->inboxUrlResolver)($listing);
        }

        $pattern = config('job-module.inbox_url');

        return $pattern ? str_replace('{id}', (string) $listing->getKey(), $pattern) : null;
    }

    public function trackingUrl(string $referenceCode): ?string
    {
        if ($this->trackingUrlResolver) {
            return ($this->trackingUrlResolver)($referenceCode);
        }

        $pattern = config('job-module.tracking.url');

        return $pattern ? str_replace('{code}', rawurlencode($referenceCode), $pattern) : null;
    }

    /** @return class-string */
    public function model(string $key): string
    {
        return config("job-module.models.{$key}");
    }
}
