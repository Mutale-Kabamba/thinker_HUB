<?php

namespace App\Livewire\Public;

use App\Livewire\Concerns\HandlesHubComments;
use App\Models\HubPost;
use App\Models\ResourceComment;
use App\Models\ResourceCommentLike;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Public conversation thread on a hub post: most liked / replied-to comments first,
 * with likes and replies. New comments come in from HubCommentComposer.
 */
class HubComments extends Component
{
    use HandlesHubComments;

    private const PER_PAGE = 15;

    #[Locked]
    public int $postId;

    #[Locked]
    public ?int $authorId = null;

    public ?int $replyingTo = null;

    public string $replyBody = '';

    public int $visible = self::PER_PAGE;

    /** The visitor's just-posted comment, shown on top until the page reloads. */
    public ?int $pinnedId = null;

    public function mount(HubPost $post): void
    {
        $this->postId = $post->id;
        $this->authorId = $post->author_id ? (int) $post->author_id : null;
        $this->prefillGuestIdentity();
    }

    #[On('hub-comments-changed')]
    public function refreshThread(?int $commentId = null): void
    {
        if ($commentId && $this->hubCommentsQuery()->whereKey($commentId)->whereNull('parent_id')->exists()) {
            $this->pinnedId = $commentId;
        }

        unset($this->comments, $this->totalCount, $this->topLevelCount);
    }

    #[Computed]
    public function totalCount(): int
    {
        return $this->hubCommentsQuery()->count();
    }

    #[Computed]
    public function topLevelCount(): int
    {
        return $this->hubCommentsQuery()->whereNull('parent_id')->count();
    }

    #[Computed]
    public function comments(): Collection
    {
        $base = fn (): Builder => $this->hubCommentsQuery()
            ->whereNull('parent_id')
            ->withCount(['likes', 'replies'])
            ->with([
                'user',
                'commentable',
                'replies' => fn ($q) => $q->withCount('likes')->with(['user', 'commentable']),
            ]);

        $pinned = $this->pinnedId ? $base()->whereKey($this->pinnedId)->first() : null;

        $ranked = $base()
            ->when($pinned, fn ($q) => $q->whereKeyNot($pinned->id))
            ->orderByRaw(
                '((select count(*) from resource_comment_likes as rcl where rcl.resource_comment_id = resource_comments.id)'
                . ' + (select count(*) from resource_comments as rcr where rcr.parent_id = resource_comments.id)) desc'
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take($pinned ? $this->visible - 1 : $this->visible)
            ->get();

        return $pinned ? $ranked->prepend($pinned) : $ranked;
    }

    /**
     * IDs (comments and replies) the current visitor has liked.
     *
     * @return array<int, true>
     */
    #[Computed]
    public function likedIds(): array
    {
        $ids = $this->comments
            ->flatMap(fn (ResourceComment $c) => $c->replies->pluck('id')->push($c->id))
            ->all();

        if ($ids === []) {
            return [];
        }

        [, $visitorKey] = $this->hubVisitorIdentity();

        return ResourceCommentLike::query()
            ->whereIn('resource_comment_id', $ids)
            ->where('visitor_key', $visitorKey)
            ->pluck('resource_comment_id')
            ->mapWithKeys(fn ($id) => [(int) $id => true])
            ->all();
    }

    public function loadMore(): void
    {
        $this->visible += self::PER_PAGE;
    }

    public function toggleLike(int $commentId): void
    {
        $comment = $this->hubCommentsQuery()->find($commentId);
        if (! $comment) {
            return;
        }

        [$userId, $visitorKey] = $this->hubVisitorIdentity();

        $existing = ResourceCommentLike::query()
            ->where('resource_comment_id', $comment->id)
            ->where('visitor_key', $visitorKey)
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            try {
                ResourceCommentLike::create([
                    'resource_comment_id' => $comment->id,
                    'user_id' => $userId,
                    'visitor_key' => $visitorKey,
                ]);
            } catch (QueryException) {
                // Double-tap race on the unique index: already liked.
            }
        }

        unset($this->comments, $this->likedIds);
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
        if ($this->replyingTo === null) {
            return;
        }

        $parent = $this->hubCommentsQuery()
            ->whereNull('parent_id')
            ->whereKey($this->replyingTo)
            ->firstOrFail();

        if (! $this->passesHubCommentGuards('replyBody')) {
            $this->cancelReply();

            return;
        }

        $post = HubPost::query()->published()->findOrFail($this->postId);

        $post->comments()->create($this->hubCommentAuthor() + [
            'parent_id' => $parent->id,
            'body' => trim($this->replyBody),
        ]);

        $this->cancelReply();
        unset($this->comments, $this->totalCount);
        $this->dispatch('hub-comments-changed')->to(HubCommentComposer::class);
    }

    public function deleteComment(int $commentId): void
    {
        $comment = $this->hubCommentsQuery()->with('commentable')->find($commentId);
        if (! $comment) {
            return;
        }

        abort_unless($comment->canBeDeletedBy(Auth::user()), 403);

        $comment->delete();

        if ($this->pinnedId === $commentId) {
            $this->pinnedId = null;
        }

        unset($this->comments, $this->totalCount, $this->topLevelCount);
        $this->dispatch('hub-comments-changed')->to(HubCommentComposer::class);
    }

    public function render(): View
    {
        return view('livewire.public.hub-comments');
    }
}
