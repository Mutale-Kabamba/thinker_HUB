<?php

namespace Tests\Feature;

use App\Models\HubPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HubSlugTest extends TestCase
{
    use RefreshDatabase;

    private const SENTENCE = 'Life is too short for manual SSL renewals and Supervisor configs. Let us get your Laravel app live with managed databases, queues, and auto-TLS in minutes.';

    private function makePost(string $slug, string $title = 'Deploy Laravel Fast'): HubPost
    {
        return HubPost::create([
            'title' => $title,
            'slug' => $slug,
            'type' => 'blog',
            'category' => 'Technology',
            'is_published' => true,
            'author_id' => User::factory()->create()->id,
        ]);
    }

    public function test_free_text_slug_is_saved_as_url_safe_slug(): void
    {
        $post = $this->makePost(self::SENTENCE);

        $this->assertSame(
            'life-is-too-short-for-manual-ssl-renewals-and-supervisor-configs-let-us-get-your-laravel-app-live-with-managed-databases-queues-and-auto-tls-in-minutes',
            $post->slug
        );
        $this->get('/hub/' . $post->slug)->assertOk();
    }

    public function test_old_sentence_url_redirects_permanently_to_clean_slug(): void
    {
        $post = $this->makePost(self::SENTENCE);

        $this->get('/hub/' . rawurlencode(self::SENTENCE))
            ->assertStatus(301)
            ->assertRedirect(route('hub.show', $post));
    }

    public function test_unknown_slug_still_404s(): void
    {
        $this->get('/hub/does-not-exist')->assertNotFound();
        $this->get('/hub/' . rawurlencode('Nothing Here.'))->assertNotFound();
    }

    public function test_whatsapp_share_link_contains_no_spaces(): void
    {
        $post = $this->makePost(self::SENTENCE);

        $html = $this->get(route('hub.show', $post))->getContent();
        preg_match('/wa\.me\/\?text=([^"]+)"/', $html, $m);
        $message = urldecode(html_entity_decode($m[1] ?? ''));

        $this->assertStringContainsString(route('hub.show', $post), $message);
        // The link part of the message must survive chat apps cutting URLs at whitespace.
        $this->assertMatchesRegularExpression('#https?://\S+/hub/' . preg_quote($post->slug, '#') . '$#', $message);
    }

    public function test_duplicate_slugs_get_a_suffix_for_new_posts(): void
    {
        $first = $this->makePost('same-slug');
        $second = $this->makePost('Same Slug');

        $this->assertSame('same-slug', $first->slug);
        $this->assertSame('same-slug-1', $second->slug);
    }
}
