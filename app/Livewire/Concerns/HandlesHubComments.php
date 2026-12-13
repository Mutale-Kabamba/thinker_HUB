<?php

namespace App\Livewire\Concerns;

use App\Models\HubPost;
use App\Models\ResourceComment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Shared rules for public hub comments: guest identity, spam guards and throttling.
 * Used by the engage-bar composer and the conversation thread.
 */
trait HandlesHubComments
{
    public string $guestName = '';

    public string $guestEmail = '';

    /** Honeypot: real visitors never fill this in. */
    public string $website = '';

    protected function hubCommentsQuery(): Builder
    {
        return ResourceComment::query()
            ->where('commentable_type', (new HubPost)->getMorphClass())
            ->where('commentable_id', $this->postId);
    }

    protected function prefillGuestIdentity(): void
    {
        $saved = session('hub_comment_guest', []);
        $this->guestName = (string) ($saved['name'] ?? '');
        $this->guestEmail = (string) ($saved['email'] ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    protected function hubCommentRules(string $field): array
    {
        $rules = [$field => ['required', 'string', 'min:2', 'max:2000']];

        if (! Auth::check()) {
            $rules['guestName'] = ['required', 'string', 'min:2', 'max:80'];
            $rules['guestEmail'] = ['required', 'email', 'max:190'];
        }

        return $rules;
    }

    /**
     * Validate, then apply link and rate limits. Returns false for honeypot hits.
     */
    protected function passesHubCommentGuards(string $field): bool
    {
        if (trim($this->website) !== '') {
            return false;
        }

        $this->validate($this->hubCommentRules($field), [], [
            'body' => 'comment',
            'replyBody' => 'reply',
            'guestName' => 'name',
            'guestEmail' => 'email',
        ]);

        if (preg_match_all('~(https?://|www\.)~i', (string) $this->{$field}) > 2) {
            throw ValidationException::withMessages([
                $field => 'Please include no more than 2 links in a comment.',
            ]);
        }

        $key = 'hub-comment:' . (Auth::id() ?? sha1((string) request()->ip()));
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                $field => 'You\'re commenting quickly. Please wait ' . RateLimiter::availableIn($key) . 's and try again.',
            ]);
        }
        RateLimiter::hit($key, 60);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function hubCommentAuthor(): array
    {
        if ($user = Auth::user()) {
            return ['user_id' => $user->id];
        }

        $name = trim(strip_tags($this->guestName));
        $email = strtolower(trim($this->guestEmail));
        session(['hub_comment_guest' => ['name' => $name, 'email' => $email]]);

        return ['user_id' => null, 'guest_name' => $name, 'guest_email' => $email];
    }

    /**
     * @return array{0: ?int, 1: string}
     */
    protected function hubVisitorIdentity(): array
    {
        if ($id = Auth::id()) {
            return [(int) $id, 'u:' . $id];
        }

        $token = (string) (session('hub_visitor_token') ?: request()->cookie('hub_visitor', ''));
        if (! preg_match('/^[a-zA-Z0-9-]{8,64}$/', $token)) {
            $token = (string) \Illuminate\Support\Str::uuid();
            session(['hub_visitor_token' => $token]);
        }

        return [null, 'g:' . $token];
    }
}
