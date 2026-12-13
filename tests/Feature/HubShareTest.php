<?php

namespace Tests\Feature;

use App\Models\HubPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HubShareTest extends TestCase
{
    use RefreshDatabase;

    private function makePost(bool $published = true): HubPost
    {
        return HubPost::create([
            'title' => 'Shareable Blog',
            'slug' => 'shareable-blog',
            'type' => 'blog',
            'category' => 'Technology',
            'is_published' => $published,
            'author_id' => User::factory()->create()->id,
        ]);
    }

    public function test_share_endpoint_increments_count_for_each_channel(): void
    {
        $post = $this->makePost();

        foreach (['whatsapp', 'linkedin', 'x', 'facebook', 'copy', 'native'] as $i => $channel) {
            $this->post(route('hub.share', $post), ['channel' => $channel])
                ->assertOk()
                ->assertJson(['channel' => $channel, 'shares_count' => $i + 1]);
        }

        $this->assertSame(6, (int) $post->fresh()->shares_count);
    }

    public function test_unknown_channel_still_counts_as_copy(): void
    {
        $post = $this->makePost();

        $this->post(route('hub.share', $post), ['channel' => 'evil'])
            ->assertOk()
            ->assertJson(['channel' => 'copy', 'shares_count' => 1]);
    }

    public function test_unpublished_posts_cannot_be_shared(): void
    {
        $post = $this->makePost(published: false);

        $this->post(route('hub.share', $post), ['channel' => 'x'])->assertNotFound();
        $this->assertSame(0, (int) $post->fresh()->shares_count);
    }

    public function test_post_page_wires_share_buttons_to_the_endpoint(): void
    {
        $post = $this->makePost();

        $this->get(route('hub.show', $post))
            ->assertOk()
            ->assertSee('data-share-endpoint="' . route('hub.share', $post) . '"', false)
            ->assertSee('data-share-channel="whatsapp"', false)
            ->assertSee('data-share-count="bar"', false);
    }
}
