<?php

namespace Thinker\JobModule\Services;

use Illuminate\Notifications\Notification as BaseNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Sends notifications without ever throwing: a failed send is retried on each
 * configured failover mailer, then logged. Saves, approvals and status changes
 * must still succeed when email is down.
 */
class FailoverMailer
{
    /**
     * @param  mixed  $notifiables  a notifiable, a collection of them, or an AnonymousNotifiable
     */
    public function notify(mixed $notifiables, BaseNotification $notification): bool
    {
        $queue = (bool) config('job-module.notifications.queue', false);
        $mailers = array_merge([null], array_values((array) config('job-module.notifications.failover_mailers', [])));

        foreach ($mailers as $mailer) {
            try {
                if (property_exists($notification, 'mailer')) {
                    $notification->mailer = $mailer;
                }

                $queue
                    ? Notification::send($notifiables, $notification)
                    : Notification::sendNow($notifiables, $notification);

                return true;
            } catch (\Throwable $e) {
                Log::warning('Job module notification failed', [
                    'notification' => $notification::class,
                    'mailer' => $mailer ?? 'default',
                    'error' => $e->getMessage(),
                ]);

                if ($queue) {
                    break;
                }
            }
        }

        return false;
    }
}
