<?php

namespace Thinker\JobModule;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Thinker\JobModule\Listeners\SendJobModuleNotifications;
use Thinker\JobModule\Policies\JobApplicationPolicy;
use Thinker\JobModule\Policies\JobListingPolicy;

class JobModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/job-module.php', 'job-module');

        $this->app->singleton(JobModule::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'job-module');

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/job-module.php' => config_path('job-module.php')], 'job-module-config');
            $this->publishes([__DIR__.'/../database/migrations' => database_path('migrations')], 'job-module-migrations');
            $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/job-module')], 'job-module-views');
        }

        Gate::policy(config('job-module.models.listing'), JobListingPolicy::class);
        Gate::policy(config('job-module.models.application'), JobApplicationPolicy::class);

        if (config('job-module.notifications.enabled', true)) {
            Event::subscribe(SendJobModuleNotifications::class);
        }

        if (config('job-module.api.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        }

        if (config('job-module.web.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        $this->registerLivewireComponents();
    }

    protected function registerLivewireComponents(): void
    {
        if (! config('job-module.livewire.enabled', true)
            || ! class_exists(\Livewire\LivewireServiceProvider::class)
            || ! $this->app->getProvider(\Livewire\LivewireServiceProvider::class)) {
            return;
        }

        \Livewire\Livewire::component('job-module.apply-form', Livewire\ApplyForm::class);
        \Livewire\Livewire::component('job-module.tracker', Livewire\ApplicationTracker::class);
    }
}
