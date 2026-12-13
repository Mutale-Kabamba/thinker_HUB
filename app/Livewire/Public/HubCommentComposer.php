<?php

namespace App\Livewire\Public;

use App\Livewire\Concerns\HandlesHubComments;
use App\Models\HubPost;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Comment icon (with live count) in the hub post engage bar; opens a pop-up composer.
 */
class HubCommentComposer extends Component
{
    use HandlesHubComments;

    #[Locked]
    public int $postId;

    public string $body = '';

    public function mount(HubPost $post): void
    {
        $this->postId = $post->id;
        $this->prefillGuestIdentity();
    }

    #[Computed]
    public function count(): int
    {
        return $this->hubCommentsQuery()->count();
    }

    #[On('hub-comments-changed')]
    public function refreshCount(): void
    {
        unset($this->count);
    }

    public function submit(): void
    {
        if (! $this->passesHubCommentGuards('body')) {
            $this->reset('body', 'website');
            $this->dispatch('hub-comment-closed');

            return;
        }

        $post = HubPost::query()->published()->findOrFail($this->postId);

        $comment = $post->comments()->create($this->hubCommentAuthor() + [
            'body' => trim($this->body),
        ]);

        $this->reset('body');
        unset($this->count);

        $this->dispatch('hub-comments-changed', commentId: $comment->id);
        $this->dispatch('hub-comment-posted', commentId: $comment->id);
    }

    public function render(): View
    {
        return view('livewire.public.hub-comment-composer');
    }
}
