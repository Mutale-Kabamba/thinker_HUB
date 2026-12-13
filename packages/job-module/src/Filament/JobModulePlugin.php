<?php

namespace Thinker\JobModule\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Thinker\JobModule\Filament\Resources\JobApplications\JobApplicationResource;
use Thinker\JobModule\Filament\Resources\JobListings\JobListingResource;

/**
 * ->plugin(JobModulePlugin::make())                       // admins and employers alike: scoping follows JobModule::isAdmin()
 * ->plugin(JobModulePlugin::make()->navigationGroup('Jobs'))
 */
class JobModulePlugin implements Plugin
{
    protected ?string $navigationGroup = 'Jobs';

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): ?static
    {
        try {
            /** @var static */
            return filament(app(static::class)->getId());
        } catch (\Throwable) {
            return null;
        }
    }

    public function getId(): string
    {
        return 'job-module';
    }

    public function navigationGroup(?string $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function getNavigationGroup(): ?string
    {
        return $this->navigationGroup;
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            JobListingResource::class,
            JobApplicationResource::class,
        ]);
    }

    public function boot(Panel $panel): void {}
}
