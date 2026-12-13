<?php

namespace Tests\Feature;

use App\Livewire\Public\HubComments;
use App\Models\HubPost;
use App\Models\ResourceComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class HubCommentsTest extends TestCase
{
    use RefreshDatabase;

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

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('hub-comment:' . sha1('127.0.0.1'));
    }

    public function test_post_page_shows_comment_section(): void
    {
        $post = $this->makePost();

        $this->get('/hub/' . $post->slug)
            ->assertOk()
            ->assertSeeLivewire(HubComments::class)
            ->assertSee('No comments yet');
    }

    public function test_guest_can_comment_with_name_and_email_and_email_is_not_shown(): void
    {
        $post = $this->makePost();

        Livewire::test(HubComments::class, ['post' => $post])
            ->set('guestName', 'Chanda Guest')
            ->set('guestEmail', 'chanda@example.com')
            ->set('body', 'Really helpful article, thanks!')
            ->call('addComment')
            ->assertHasNoErrors()
            ->assertSee('Chanda Guest')
            ->assertSee('Really helpful article, thanks!')
            ->assertDontSee('chanda@example.com');

        $this->assertDatabaseHas('resource_comments', [
            'commentable_type' => HubPost::class,
            'commentable_id' => $post->id,
            'user_id' => null,
            'guest_name' => 'Chanda Guest',
            'guest_email' => 'chanda@example.com',
        ]);
    }

    public function test_guest_must_provide_name_and_valid_email(): void
    {
        $post = $this->makePost();

        Livewire::test(HubComments::class, ['post' => $post])
            ->set('guestEmail', 'not-an-email')
            ->set('body', 'Hello there')
            ->call('addComment')
            ->assertHasErrors(['guestName', 'guestEmail']);

        $this->assertDatabaseCount('resource_comments', 0);
    }

    public function test_member_comments_as_themselves_and_can_reply(): void
    {
        $post = $this->makePost();
        $member = User::factory()->create(['name' => 'Mwila Member', 'role' => 'student']);

        $component = Livewire::actingAs($member)->test(HubComments::class, ['post' => $post])
            ->set('body', 'Great tips here.')
            ->call('addComment')
            ->assertHasNoErrors();

        $comment = ResourceComment::firstOrFail();
        $this->assertSame($member->id, $comment->user_id);
        $this->assertNull($comment->guest_name);

        $component->call('startReply', $comment->id)
            ->set('replyBody', 'Following up on this.')
            ->call('addReply')
            ->assertHasNoErrors()
            ->assertSee('Following up on this.');

        $this->assertDatabaseHas('resource_comments', ['parent_id' => $comment->id, 'user_id' => $member->id]);
    }

    public function test_honeypot_silently_drops_bot_submissions(): void
    {
        $post = $this->makePost();

        Livewire::test(HubComments::class, ['post' => $post])
            ->set('guestName', 'Bot')
            ->set('guestEmail', 'bot@example.com')
            ->set('website', 'http://spam.example')
            ->set('body', 'Buy now')
            ->call('addComment');

        $this->assertDatabaseCount('resource_comments', 0);
    }

    public function test_comments_with_too_many_links_are_rejected(): void
    {
        $post = $this->makePost();

        Livewire::test(HubComments::class, ['post' => $post])
            ->set('guestName', 'Linker')
            ->set('guestEmail', 'link@example.com')
            ->set('body', 'http://a.com http://b.com http://c.com')
            ->call('addComment')
            ->assertHasErrors(['body']);

        $this->assertDatabaseCount('resource_comments', 0);
    }

    public function test_post_author_can_delete_but_other_members_cannot(): void
    {
        $author = User::factory()->create(['role' => 'blogger']);
        $post = $this->makePost($author);
        $comment = $post->comments()->create(['guest_name' => 'Guest', 'guest_email' => 'g@example.com', 'body' => 'Hi']);

        $stranger = User::factory()->create(['role' => 'student']);
        Livewire::actingAs($stranger)->test(HubComments::class, ['post' => $post])
            ->call('deleteComment', $comment->id)
            ->assertForbidden();

        Livewire::actingAs($author)->test(HubComments::class, ['post' => $post])
            ->call('deleteComment', $comment->id);

        $this->assertDatabaseMissing('resource_comments', ['id' => $comment->id]);
    }
}
