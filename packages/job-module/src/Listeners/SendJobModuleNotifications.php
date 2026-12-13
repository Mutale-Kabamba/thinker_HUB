<?php

namespace Thinker\JobModule\Listeners;

use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Notification;
use Thinker\JobModule\Events\ApplicationStatusChanged;
use Thinker\JobModule\Events\ApplicationSubmitted;
use Thinker\JobModule\Events\ListingApproved;
use Thinker\JobModule\Events\ListingSubmitted;
use Thinker\JobModule\Events\ListingUnpublished;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Models\JobListing;
use Thinker\JobModule\Notifications\ApplicationConfirmation;
use Thinker\JobModule\Notifications\ApplicationReceived;
use Thinker\JobModule\Notifications\ApplicationStatusUpdated;
use Thinker\JobModule\Notifications\ListingAwaitingApproval;
use Thinker\JobModule\Notifications\ListingPublicationChanged;
use Thinker\JobModule\Services\FailoverMailer;

/**
 * Default notifications. Turn off with config('job-module.notifications.enabled') = false
 * and listen to the events yourself.
 */
class SendJobModuleNotifications
{
    public function __construct(protected FailoverMailer $mailer) {}

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(ListingSubmitted::class, [self::class, 'onListingSubmitted']);
        $events->listen(ListingApproved::class, [self::class, 'onListingApproved']);
        $events->listen(ListingUnpublished::class, [self::class, 'onListingUnpublished']);
        $events->listen(ApplicationSubmitted::class, [self::class, 'onApplicationSubmitted']);
        $events->listen(ApplicationStatusChanged::class, [self::class, 'onApplicationStatusChanged']);
    }

    public function onListingSubmitted(ListingSubmitted $event): void
    {
        $notification = new ListingAwaitingApproval($event->listing, $event->reapproval);
        $admins = JobModule::admins()->reject(fn ($admin) => $event->actor instanceof \Illuminate\Database\Eloquent\Model && $admin instanceof \Illuminate\Database\Eloquent\Model && $admin->is($event->actor));

        if ($admins->isNotEmpty()) {
            $this->mailer->notify($admins, $notification);

            return;
        }

        if ($fallback = config('job-module.admin_email')) {
            $this->mailer->notify(Notification::route('mail', $fallback), $notification);
        }
    }

    public function onListingApproved(ListingApproved $event): void
    {
        $this->notifyOwner($event->listing, true);
    }

    public function onListingUnpublished(ListingUnpublished $event): void
    {
        $this->notifyOwner($event->listing, false);
    }

    protected function notifyOwner(JobListing $listing, bool $live): void
    {
        $owner = $listing->owner;
        if (! $owner || JobModule::isAdmin($owner) || ! method_exists($owner, 'notify')) {
            return;
        }

        $this->mailer->notify($owner, new ListingPublicationChanged($listing, $live));
    }

    public function onApplicationSubmitted(ApplicationSubmitted $event): void
    {
        $application = $event->application;

        if ($employer = $application->listing->notificationAddress()) {
            $this->mailer->notify(Notification::route('mail', $employer), new ApplicationReceived($application, $event->duplicate));
        }

        $this->mailer->notify(Notification::route('mail', $application->applicant_email), new ApplicationConfirmation($application));
    }

    public function onApplicationStatusChanged(ApplicationStatusChanged $event): void
    {
        if (! $event->notifyApplicant) {
            return;
        }

        $application = $event->application;
        $scheduleUpdate = $event->isScheduleUpdateOnly();

        $this->mailer->notify(
            Notification::route('mail', $application->applicant_email),
            new ApplicationStatusUpdated($application, $scheduleUpdate, ['mail']),
        );

        $user = $application->user;
        if ($user && method_exists($user, 'notifications') && config('job-module.notifications.database', true)) {
            $this->mailer->notify($user, new ApplicationStatusUpdated($application, $scheduleUpdate, ['database']));
        }
    }
}
