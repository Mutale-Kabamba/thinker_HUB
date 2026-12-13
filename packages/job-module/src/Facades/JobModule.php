<?php

namespace Thinker\JobModule\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Thinker\JobModule\JobModule resolveAdminUsing(\Closure $callback)
 * @method static \Thinker\JobModule\JobModule canPostUsing(\Closure $callback)
 * @method static \Thinker\JobModule\JobModule adminsUsing(\Closure $callback)
 * @method static \Thinker\JobModule\JobModule listingUrlUsing(\Closure $callback)
 * @method static \Thinker\JobModule\JobModule inboxUrlUsing(\Closure $callback)
 * @method static \Thinker\JobModule\JobModule trackingUrlUsing(\Closure $callback)
 * @method static bool isAdmin(mixed $user)
 * @method static bool canPost(mixed $user)
 * @method static \Illuminate\Support\Collection admins()
 * @method static string|null listingUrl(\Thinker\JobModule\Models\JobListing $listing)
 * @method static string|null inboxUrl(\Thinker\JobModule\Models\JobListing $listing)
 * @method static string|null trackingUrl(string $referenceCode)
 * @method static string|null adminUrl(\Thinker\JobModule\Models\JobListing $listing)
 * @method static \Thinker\JobModule\JobModule adminUrlUsing(\Closure $callback)
 *
 * @see \Thinker\JobModule\JobModule
 */
class JobModule extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Thinker\JobModule\JobModule::class;
    }
}
