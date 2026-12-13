<?php

namespace Thinker\JobModule\Actions;

use Illuminate\Support\Facades\Cache;
use Thinker\JobModule\Models\JobListing;

/** Repeat alerts for the same listing go out at most once per throttle window. */
final class ApprovalAlerts
{
    public static function key(JobListing $listing): string
    {
        return 'job-module:approval-alert:'.$listing->getKey();
    }

    protected static function ttl(): \DateTimeInterface
    {
        return now()->addMinutes(max(1, (int) config('job-module.approval_alert_throttle_minutes', 30)));
    }

    public static function markSent(JobListing $listing): void
    {
        Cache::put(self::key($listing), true, self::ttl());
    }

    /** True (and marks it) when no alert went out inside the window. */
    public static function attempt(JobListing $listing): bool
    {
        return Cache::add(self::key($listing), true, self::ttl());
    }
}
