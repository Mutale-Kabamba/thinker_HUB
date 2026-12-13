<?php

namespace Tests\Feature;

use App\Livewire\Public\HubCommentComposer;
use App\Livewire\Public\HubComments;
use App\Models\HubPost;
use App\Models\ResourceComment;
use App\Models\ResourceCommentLike;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class HubCommentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('hub-comment:' . sha1('127.0.0.1'));
    }

    private function makePost(?User $author = null): HubPost
    {
        $author ??= User::factory()->create();

        return HubPost::create([
            'title' => 'Commentable Blog',
            'slug' => 'commentable-blog',
            'type' => 'blog',
            'category' => 'Technology',
            'is_published' => true,
            'author_id' => $author->id,
        ]);
    }

    private function guestComment(HubPost $post, string $body, ?int $parentId = null): ResourceComment
    {
        return $post->comments()->create([
            'guest_name' => 'Guest',
            'guest_email' => 'g@example.com',
            'body' => $body,
            'parent_id' => $parentId,
        ]);
    }

    public function test_post_page_has_comment_icon_and_conversation_but_no_inline_form(): void
    {
        $post = $this->makePost();

        $this->get('/hub/' . $post->slug)
            ->assertOk()
            ->assertSeeLivewire(HubCommentComposer::class)
            ->assertSeeLivewire(HubComments::class)
            ->assertSee('data-engage-trigger="comment"', false)
            ->assertSee('Conversation')
            ->assertSee('Start the conversation');
    }

    public function test_guest_can_submit_from_popup_and_icon_count_updates(): void
    {
        $post = $this->makePost();

        Livewire::test(HubCommentComposer::class, ['post' => $post])
            ->assertSeeHtml('data-comment-count="bar">0<')
            ->set('guestName', 'Chanda Guest')
            ->set('guestEmail', 'chanda@example.com')
            ->set('body', 'Really helpful article, thanks!')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertDispatched('hub-comments-changed')
            ->assertDispatched('hub-comment-posted')
            ->assertSeeHtml('data-comment-count="bar">1<');

        $this->assertDatabaseHas('resource_comments', [
            'commentable_id' => $post->id,
            'user_id' => null,
            'guest_name' => 'Chanda Guest',
            'guest_email' => 'chanda@example.com',
        ]);
    }

    public function test_guest_must_provide_name_and_valid_email(): void
    {
        $post = $this->makePost();

        Livewire::test(HubCommentComposer::class, ['post' => $post])
            ->set('guestEmail', 'not-an-email')
            ->set('body', 'Hello there')
            ->call('submit')
            ->assertHasErrors(['guestName', 'guestEmail']);

        $this->assertDatabaseCount('resource_comments', 0);
    }

    public function test_honeypot_and_link_limits_block_spam(): void
    {
        $post = $this->makePost();

        Livewire::test(HubCommentComposer::class, ['post' => $post])
            ->set('guestName', 'Bot')
            ->set('guestEmail', 'bot@example.com')
            ->set('website', 'http://spam.example')
            ->set('body', 'Buy now')
            ->call('submit');

        Livewire::test(HubCommentComposer::class, ['post' => $post])
            ->set('guestName', 'Linker')
            ->set('guestEmail', 'link@example.com')
            ->set('body', 'http://a.com http://b.com http://c.com')
            ->call('submit')
            ->assertHasErrors(['body']);

        $this->assertDatabaseCount('resource_comments', 0);
    }

    public function test_new_comment_shows_in_conversation_with_email_hidden(): void
    {
        $post = $this->makePost();
        $comment = $post->comments()->create(['guest_name' => 'Chanda', 'guest_email' => 'chanda@example.com', 'body' => 'Nice one']);

        Livewire::test(HubComments::class, ['post' => $post])
            ->dispatch('hub-comments-changed', commentId: $comment->id)
            ->assertSee('Chanda')
            ->assertSee('Nice one')
            ->assertSee('Just posted')
            ->assertDontSee('chanda@example.com');
    }

    public function test_conversation_orders_most_liked_or_replied_first(): void
    {
        $post = $this->makePost();
        $quiet = $this->guestComment($post, 'Quiet comment');
        $liked = $this->guestComment($post, 'Liked comment');
        $replied = $this->guestComment($post, 'Replied comment');
        $newest = $this->guestComment($post, 'Newest comment');

        foreach (['g:a', 'g:b', 'g:c'] as $key) {
            ResourceCommentLike::create(['resource_comment_id' => $liked->id, 'visitor_key' => $key]);
        }
        $this->guestComment($post, 'reply one', $replied->id);
        $this->guestComment($post, 'reply two', $replied->id);

        Livewire::test(HubComments::class, ['post' => $post])
            ->assertSeeInOrder(['Liked comment', 'Replied comment', 'Newest comment', 'Quiet comment'])
            ->assertSee('Top');
    }

    public function test_visitor_can_like_and_unlike_a_comment(): void
    {
        $post = $this->makePost();
        $comment = $this->guestComment($post, 'Like me');
        $member = User::factory()->create(['role' => 'student']);

        $component = Livewire::actingAs($member)->test(HubComments::class, ['post' => $post])
            ->call('toggleLike', $comment->id);

        $this->assertDatabaseHas('resource_comment_likes', [
            'resource_comment_id' => $comment->id,
            'visitor_key' => 'u:' . $member->id,
        ]);

        $component->call('toggleLike', $comment->id);
        $this->assertDatabaseCount('resource_comment_likes', 0);
    }

    public function test_member_can_reply_in_conversation(): void
    {
        $post = $this->makePost();
        $comment = $this->guestComment($post, 'Question?');
        $member = User::factory()->create(['name' => 'Mwila Member', 'role' => 'student']);

        Livewire::actingAs($member)->test(HubComments::class, ['post' => $post])
            ->call('startReply', $comment->id)
            ->set('replyBody', 'Here is an answer.')
            ->call('addReply')
            ->assertHasNoErrors()
            ->assertSee('Here is an answer.')
            ->assertDispatched('hub-comments-changed');

        $this->assertDatabaseHas('resource_comments', ['parent_id' => $comment->id, 'user_id' => $member->id]);
    }

    public function test_post_author_can_delete_but_other_members_cannot(): void
    {
        $author = User::factory()->create(['role' => 'blogger']);
        $post = $this->makePost($author);
        $comment = $this->guestComment($post, 'Hi');

        $stranger = User::factory()->create(['role' => 'student']);
        Livewire::actingAs($stranger)->test(HubComments::class, ['post' => $post])
            ->call('deleteComment', $comment->id)
            ->assertForbidden();

        Livewire::actingAs($author)->test(HubComments::class, ['post' => $post])
            ->call('deleteComment', $comment->id);

        $this->assertDatabaseMissing('resource_comments', ['id' => $comment->id]);
    }
}
