<?php

namespace App\Observers;

use App\Models\HubPost;
use App\Models\User;
use App\Notifications\HubPostAwaitingApprovalNotification;
use App\Notifications\HubPostPublicationChangedNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Approval notifications for contributor hub posts.
 *
 * Contributor saves are always unpublished (see CreateHubPost / HandlesHubPostReapproval);
 * an admin must approve. This observer tells admins when something is waiting, and tells
 * the author when an admin publishes or unpublishes it. Only reacts to signed-in actions,
 * so seeders and console commands never send anything. Email failures never block a save.
 */
class HubPostObserver
{
    /** Fields whose change counts as a contributor edit worth re-reviewing. */
    private const CONTENT_FIELDS = [
        'title', 'slug', 'type', 'category', 'excerpt', 'content', 'code_snippet', 'pro_tip',
        'extra', 'youtube_url', 'opportunity_link', 'opportunity_deadline',
    ];

    /** Minutes between repeat "edited while waiting" alerts for the same post. */
    private const PENDING_EDIT_COOLDOWN = 30;

    public function created(HubPost $post): void
    {
        $actor = auth()->user();

        if (! $actor || $actor->isAdmin() || $post->is_published) {
            return;
        }

        $this->notifyAdmins($post, isReapproval: false);
    }

    public function updated(HubPost $post): void
    {
        $actor = auth()->user();
        if (! $actor) {
            return;
        }

        $publishChanged = $post->wasChanged('is_published');
        $wasPublished = (bool) $post->getOriginal('is_published');

        if ($actor->isAdmin()) {
            if ($publishChanged) {
                $this->notifyAuthor($post, isLive: (bool) $post->is_published);
            }

            return;
        }

        // Contributor edit of a live post: it was taken offline for re-approval.
        if ($publishChanged && $wasPublished && ! $post->is_published) {
            $this->notifyAdmins($post, isReapproval: true);

            return;
        }

        // Contributor edit of a post that is still waiting (or was unpublished by an admin).
        if (! $post->is_published && $post->wasChanged(self::CONTENT_FIELDS)) {
            if (Cache::add('hub-post-approval-alert:' . $post->id, true, now()->addMinutes(self::PENDING_EDIT_COOLDOWN))) {
                $this->notifyAdmins($post, isReapproval: true);
            }
        }
    }

    private function notifyAdmins(HubPost $post, bool $isReapproval): void
    {
        $post->loadMissing('author');
        $notification = new HubPostAwaitingApprovalNotification($post, $isReapproval);

        $this->safely('admins', $post, function () use ($notification): void {
            $admins = User::query()->where('role', 'admin')->where('is_active', true)->get();

            if ($admins->isNotEmpty()) {
                Notification::send($admins, $notification);

                return;
            }

            // No admin accounts: fall back to the configured admin inbox (same as new-student alerts).
            $recipients = collect(explode(',', (string) config('mail.admin_to', config('mail.contact_to', config('mail.from.address')))))
                ->map(fn (string $email): string => trim($email))
                ->filter(fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)
                ->values()
                ->all();

            if ($recipients !== []) {
                Notification::route('mail', $recipients)->notify($notification);
            }
        });
    }

    private function notifyAuthor(HubPost $post, bool $isLive): void
    {
        $author = $post->author()->first();

        // Admin-authored posts need no "your post was approved" message.
        if (! $author || $author->isAdmin()) {
            return;
        }

        $this->safely('author', $post, fn () => $author->notify(new HubPostPublicationChangedNotification($post, $isLive)));
    }

    private function safely(string $audience, HubPost $post, callable $send): void
    {
        try {
            $send();
        } catch (\Throwable $e) {
            Log::warning("Hub post approval notification to {$audience} failed for post #{$post->id}: {$e->getMessage()}");
        }
    }
}
