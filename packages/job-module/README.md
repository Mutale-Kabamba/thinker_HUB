# Laravel Job Module

A reusable opportunities and job board for Laravel. It implements the [Job Module Blueprint](../../docs/job-module/BLUEPRINT.md):

- Employers post listings, and an admin approves them before they go public. Editing a live listing sends it back for approval.
- Applicants apply through a custom form with document uploads, by email, or on an external site.
- Employers work an applicant inbox: they change statuses, schedule 1 to 5 interview rounds with Google Calendar links, and export a ZIP or CSV.
- Applicants track their application with a reference code and their email.
- Email and in-app notifications go out at every step and never block a save.

The core (models, actions, events, notifications, REST API) works on any Laravel 11 or 12 app. Livewire components and a Filament plugin are optional.

## Install

```bash
composer require thinker/laravel-job-module
php artisan vendor:publish --tag=job-module-config     # optional
php artisan migrate
```

Until the package has its own repository, install it from a path:

```json
"repositories": [{ "type": "path", "url": "packages/job-module" }],
"require": { "thinker/laravel-job-module": "*" }
```

This creates `job_listings`, `job_applications`, `job_application_documents`, `job_interview_rounds` and `job_application_status_events`. Table names are configurable.

## Tell it who is who

By default, a user is an admin if a `job-module.admin` gate allows it, an `is_admin` attribute is true, or `role` is `admin`. Any signed-in user can post. Override any of this in a service provider:

```php
use Thinker\JobModule\Facades\JobModule;

JobModule::resolveAdminUsing(fn ($user) => $user->hasRole('admin'));
JobModule::canPostUsing(fn ($user) => $user->is_employer);
JobModule::adminsUsing(fn () => User::role('admin')->get());   // who gets approval alerts

// Links used in emails
JobModule::listingUrlUsing(fn ($listing) => route('jobs.show', $listing->slug));
JobModule::inboxUrlUsing(fn ($listing) => route('employer.applications', $listing));
JobModule::adminUrlUsing(fn ($listing) => route('admin.listings.edit', $listing));
JobModule::trackingUrlUsing(fn ($code) => route('jobs.track', ['code' => $code]));
```

You can also set the links as patterns in `config/job-module.php` (`listing_url`, `inbox_url`, `admin_url`, `edit_url`, `tracking.url`).

## Configuration highlights

| Key | Default | Meaning |
|---|---|---|
| `require_approval` | `true` | Non-admin listings wait in `pending_review` |
| `approval_alert_throttle_minutes` | `30` | Repeat alerts for the same listing |
| `admin_email` | `null` | Fallback inbox when no admin user exists |
| `applications.duplicates` | `block` | `allow`, `warn` or `block` the same email twice |
| `applications.rate_limit` | 5 per 10 min | Per listing per IP |
| `reference_prefix` | `JM` | Codes look like `JM-2026-K7Q2ZP` |
| `tracking.require_email` | `true` | Tracking needs code and email |
| `documents.disk` / `path` | `local` / `job-module/applications` | Private storage only |
| `documents.delete_with_application` | `true` | Files go with the application |
| `notifications.enabled` | `true` | Default listeners on or off |
| `notifications.queue` | `false` | `false` sends immediately |
| `notifications.failover_mailers` | `[]` | Mailers retried in order when sending fails |
| `opportunity_types`, `timezones` | see file | Labels and timezone map |
| `api.*`, `web.*`, `livewire.enabled` | on | Turn each layer on or off |

## Using the core directly

Everything goes through actions, so any UI (Blade, Inertia, mobile) behaves the same way:

```php
use Thinker\JobModule\Actions\{SubmitListing, UpdateListing, ApproveListing, UnpublishListing,
    SubmitApplication, ChangeApplicationStatus, ScheduleInterviews};
use Thinker\JobModule\Support\Rules;

$listing = app(SubmitListing::class)->handle($user, $request->validate(Rules::listing()));
app(ApproveListing::class)->handle($listing, $admin);

$application = app(SubmitApplication::class)->handle(
    $listing, $request->except('documents'), $request->file('documents', []), $request->user(), $request->ip()
); // null if the honeypot was filled

app(ChangeApplicationStatus::class)->handle($application, 'interview', $employer, [
    'reviewer_notes' => 'Private',
    'notify_applicant' => true,
    'interview_rounds' => [
        ['interview_type' => 'standard_oral', 'format' => 'online', 'date' => '2026-12-20',
         'time_slot' => '09:30 AM', 'timezone' => 'CAT', 'meeting_link' => 'https://meet.google.com/...'],
    ],
]); // ['status_changed' => true, 'schedule_changed' => true, 'notified' => true]
```

Actions throw `ValidationException` with per-field errors. Models created directly, for example by seeders or imports, send no notifications.

## REST API

The base is `/api/job-module`. Authenticated routes use `api.auth_middleware` (default `['auth']`; set `['auth:sanctum']` for tokens).

| Method & path | Who |
|---|---|
| `GET listings`, `GET listings/{slug}` | public |
| `POST listings/{slug}/applications` (multipart) | public |
| `POST track` `{reference_code, email}` | public |
| `POST listings`, `PATCH listings/{id}`, `DELETE listings/{id}`, `GET my/listings` | poster |
| `GET listings/pending`, `POST listings/{id}/approve`, `POST listings/{id}/unpublish` | admin |
| `GET listings/{id}/applications`, `GET applications/{id}`, `PATCH applications/{id}/status`, `DELETE applications/{id}` | owner or admin |
| `GET applications/{id}/documents/{doc}`, `GET applications/{id}/documents.zip`, `GET listings/{id}/documents.zip`, `GET listings/{id}/applications.csv` | owner or admin |

The same downloads are also served under `/job-module/...` with session auth (`web.*`), for panels.

## Livewire (optional)

```blade
<livewire:job-module.apply-form :listing="$listing" />
<livewire:job-module.tracker />   {{-- reads ?code= --}}
```

The views use plain markup. Publish them to style: `php artisan vendor:publish --tag=job-module-views`.

## Filament (optional, v4 or v5)

```php
use Thinker\JobModule\Filament\JobModulePlugin;

$panel->plugin(JobModulePlugin::make()->navigationGroup('Jobs'));
```

The plugin adds:

- **Job listings**: a form builder for questions and documents, and the apply-mode settings. Admins get Approve & publish and Unpublish actions and a menu badge counting listings that wait for approval.
- **Applications**: the inbox, with filters by listing and status, a detail view, Update status (with private notes, an "email the applicant" toggle and interview rounds), a ZIP download and Delete.

Employers see only their own listings and applicants. Register the plugin in your admin panel and in your employer panel.

## Events

| Event | Default listener |
|---|---|
| `ListingSubmitted` (`reapproval`) | Admins: `ListingAwaitingApproval` (in-app + mail) |
| `ListingApproved` / `ListingUnpublished` | Owner: `ListingPublicationChanged` |
| `ApplicationSubmitted` (`duplicate`) | Employer: `ApplicationReceived`; applicant: `ApplicationConfirmation` |
| `ApplicationStatusChanged` | Applicant: `ApplicationStatusUpdated` (mail + in-app if they have an account) |
| `InterviewScheduled` | none |

To send your own notifications, set `notifications.enabled` to `false` and listen to these events. To change the wording, publish the views.

## Security notes

- Uploads are stored privately as `{path}/{listing_id}/{uuid}.{ext}` and every download is authorised.
- CSV cells starting with `= + - @`, a tab or a carriage return are prefixed with `'`.
- Reviewer notes never reach applicant emails, the tracker or public API responses.
- A honeypot field and a rate limit protect the apply endpoint.

## Testing

```bash
cd packages/job-module
composer install
vendor/bin/phpunit
```
