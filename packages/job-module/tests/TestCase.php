<?php

namespace Thinker\JobModule\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use Thinker\JobModule\Enums\ListingStatus;
use Thinker\JobModule\JobModuleServiceProvider;
use Thinker\JobModule\Models\JobListing;
use Thinker\JobModule\Tests\Fixtures\User;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [JobModuleServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('job-module.user_model', User::class);
        $app['config']->set('job-module.tracking.url', 'https://example.test/track?code={code}');
        $app['config']->set('job-module.listing_url', 'https://example.test/jobs/{slug}');
        $app['config']->set('job-module.inbox_url', 'https://example.test/employer/listings/{id}/applications');
        $app['config']->set('job-module.admin_url', 'https://example.test/admin/listings/{id}');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->default('');
            $table->boolean('is_admin')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    protected function admin(array $attributes = []): User
    {
        static $n = 0;
        $n++;

        return User::create($attributes + ['name' => "Admin {$n}", 'email' => "admin{$n}@example.test", 'is_admin' => true]);
    }

    protected function employer(array $attributes = []): User
    {
        static $n = 0;
        $n++;

        return User::create($attributes + ['name' => "Employer {$n}", 'email' => "employer{$n}@example.test"]);
    }

    /** A published platform-form listing with one question and one required CV. */
    protected function publishedListing(?User $owner = null, array $attributes = []): JobListing
    {
        $owner ??= $this->employer();

        $listing = new JobListing($attributes + [
            'title' => 'Junior Developer',
            'organization' => 'Acme',
            'opportunity_type' => 'job',
            'form_fields' => [
                ['label' => 'Why do you want this role?', 'type' => 'textarea', 'required' => true],
                ['label' => 'Portfolio', 'type' => 'url'],
            ],
            'document_requests' => [
                ['label' => 'CV', 'accepted_types' => 'pdf', 'max_size_mb' => 2, 'required' => true],
            ],
        ]);
        $listing->owner()->associate($owner);
        $listing->status = $attributes['status'] ?? ListingStatus::Published;
        $listing->save();

        return $listing;
    }
}
