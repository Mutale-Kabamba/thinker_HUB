<?php

namespace App\Livewire\Public;

use App\Models\HubPost;
use App\Models\ResourceComment;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Public comment thread on hub posts. Signed-in members comment as themselves;
 * guests leave a display name and a private email (never shown publicly).
 */
class HubComments extends Component
{
    private const MAX_LINKS = 2;

    private const PER_PAGE = 10;

    #[Locked]
    public int $postId;

    public string $body = '';

    public string $guestName = '';

    public string $guestEmail = '';

    /** Honeypot: real visitors never fill this in. */
    public string $website = '';

    public ?int $replyingTo = null;

    public string $replyBody = '';

    public int $visible = self::PER_PAGE;

    public ?string $notice = null;

    public function mount(HubPost $post): void
    {
        $this->postId = $post->id;
    }

    #[Computed]
    public function post(): HubPost
    {
        return HubPost::query()->published()->findOrFail($this->postId);
    }

    #[Computed]
    public function totalCount(): int
    {
        return $this->baseQuery()->count();
    }

    #[Computed]
    public function topLevelCount(): int
    {
        return $this->baseQuery()->whereNull('parent_id')->count();
    }

    #[Computed]
    public function comments(): Collection
    {
        return $this->baseQuery()
            ->whereNull('parent_id')
            ->with(['user', 'replies.user', 'commentable'])
            ->latest()
            ->take($this->visible)
            ->get();
    }

    public function loadMore(): void
    {
        $this->visible += self::PER_PAGE;
    }

    public function addComment(): void
    {
        $this->notice = null;

        if ($this->isSpam()) {
            $this->reset('body');

            return;
        }

        $this->validate($this->rulesFor('body'), [], $this->attributeNames());
        $this->guardLinks($this->body, 'body');
        $this->throttle('body');

        $this->post->comments()->create($this->authorPayload() + [
            'body' => trim($this->body),
        ]);

        $this->reset('body');
        $this->visible = max($this->visible, self::PER_PAGE);
        $this->notice = 'Thanks! Your comment has been posted.';
        unset($this->comments, $this->totalCount, $this->topLevelCount);
    }

    public function startReply(int $parentId): void
    {
        $this->replyingTo = $parentId;
        $this->replyBody = '';
        $this->resetValidation();
    }

    public function cancelReply(): void
    {
        $this->replyingTo = null;
        $this->replyBody = '';
        $this->resetValidation();
    }

    public function addReply(): void
    {
        $this->notice = null;

        if ($this->replyingTo === null) {
            return;
        }

        if ($this->isSpam()) {
            $this->cancelReply();

            return;
        }

        $this->validate($this->rulesFor('replyBody'), [], $this->attributeNames());
        $this->guardLinks($this->replyBody, 'replyBody');

        $parent = $this->baseQuery()
            ->whereNull('parent_id')
            ->whereKey($this->replyingTo)
            ->firstOrFail();

        $this->throttle('replyBody');

        $this->post->comments()->create($this->authorPayload() + [
            'parent_id' => $parent->id,
            'body' => trim($this->replyBody),
        ]);

        $this->cancelReply();
        $this->notice = 'Your reply has been posted.';
        unset($this->comments, $this->totalCount);
    }

    public function deleteComment(int $commentId): void
    {
        $comment = $this->baseQuery()->with('commentable')->find($commentId);

        if (! $comment) {
            return;
        }

        abort_unless($comment->canBeDeletedBy(Auth::user()), 403);

        $comment->delete();
        unset($this->comments, $this->totalCount, $this->topLevelCount);
    }

    public function render(): View
    {
        return view('livewire.public.hub-comments');
    }

    private function baseQuery()
    {
        return ResourceComment::query()
            ->where('commentable_type', (new HubPost)->getMorphClass())
            ->where('commentable_id', $this->postId);
    }

    /**
     * @return array<string, mixed>
     */
    private function rulesFor(string $field): array
    {
        $rules = [$field => ['required', 'string', 'min:2', 'max:2000']];

        if (! Auth::check()) {
            $rules['guestName'] = ['required', 'string', 'min:2', 'max:80'];
            $rules['guestEmail'] = ['required', 'email', 'max:190'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private function attributeNames(): array
    {
        return [
            'body' => 'comment',
            'replyBody' => 'reply',
            'guestName' => 'name',
            'guestEmail' => 'email',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function authorPayload(): array
    {
        if ($user = Auth::user()) {
            return ['user_id' => $user->id];
        }

        return [
            'user_id' => null,
            'guest_name' => trim(strip_tags($this->guestName)),
            'guest_email' => strtolower(trim($this->guestEmail)),
        ];
    }

    private function isSpam(): bool
    {
        return trim($this->website) !== '';
    }

    private function guardLinks(string $text, string $field): void
    {
        if (preg_match_all('~(https?://|www\.)~i', $text) > self::MAX_LINKS) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => 'Please include no more than ' . self::MAX_LINKS . ' links in a comment.',
            ]);
        }
    }

    private function throttle(string $field): void
    {
        $key = 'hub-comment:' . (Auth::id() ?? sha1((string) request()->ip()));

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => "You're commenting quickly. Please wait {$seconds}s and try again.",
            ]);
        }

        RateLimiter::hit($key, 60);
    }
}
