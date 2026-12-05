<?php

namespace Tests\Feature;

use App\Filament\Contributor\Resources\HubPostResource\Pages\CreateHubPost as ContributorCreateHubPost;
use App\Filament\Contributor\Resources\HubPostResource\Pages\EditHubPost as ContributorEditHubPost;
use App\Filament\Contributor\Resources\HubPostResource\Pages\ListHubPosts as ContributorListHubPosts;
use App\Filament\Resources\HubPosts\Pages\EditHubPost as AdminEditHubPost;
use App\Filament\Resources\HubPosts\Pages\ListHubPosts as AdminListHubPosts;
use App\Filament\RichEditor\Blocks\HubVideoBlock;
use App\Models\HubPost;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContributorDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_blogger_redirected_to_contributor_dashboard(): void
    {
        $blogger = User::factory()->create([
            'role' => 'blogger',
            'is_active' => true,
        ]);

        $response = $this->actingAs($blogger)->get('/dashboard');

        $response->assertRedirect('/contribute');
    }

    public function test_researcher_redirected_to_contributor_dashboard(): void
    {
        $researcher = User::factory()->create([
            'role' => 'researcher',
            'is_active' => true,
        ]);

        $response = $this->actingAs($researcher)->get('/dashboard');

        $response->assertRedirect('/contribute');
    }

    public function test_employer_redirected_to_contributor_dashboard(): void
    {
        $employer = User::factory()->create([
            'role' => 'employer',
            'is_active' => true,
        ]);

        $response = $this->actingAs($employer)->get('/dashboard');

        $response->assertRedirect('/contribute');
    }

    public function test_contributor_panel_access_isolation(): void
    {
        $blogger = User::factory()->create(['role' => 'blogger', 'is_active' => true]);
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);

        $this->assertTrue($blogger->isContributor());
        $this->assertFalse($student->isContributor());

        $contributorPanel = filament()->getPanel('contributor');
        $studentPanel = filament()->getPanel('student');

        $this->assertTrue($blogger->canAccessPanel($contributorPanel));
        $this->assertFalse($blogger->canAccessPanel($studentPanel));

        $this->assertFalse($student->canAccessPanel($contributorPanel));
        $this->assertTrue($student->canAccessPanel($studentPanel));
    }

    public function test_updating_published_blog_as_blogger_requires_admin_reapproval_and_blocks_self_approve(): void
    {
        $blogger = User::factory()->create(['role' => 'blogger', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $post = HubPost::create([
            'author_id' => $blogger->id,
            'title' => 'Approved Tech Article',
            'slug' => 'approved-tech-article',
            'type' => 'blog',
            'category' => 'Technology',
            'excerpt' => 'Original approved excerpt.',
            'content' => '<p>Original approved content.</p>',
            'is_published' => true,
        ]);

        // Blogger edits already-published post inside Contributor Desk -> resets to unapproved
        Filament::setCurrentPanel('contributor');
        $this->actingAs($blogger);

        Livewire::test(ContributorEditHubPost::class, ['record' => $post->getRouteKey()])
            ->fillForm([
                'title' => 'Updated Tech Article',
                'excerpt' => 'Updated excerpt pending review.',
                'content' => '<p>Updated content.</p>',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Re-Approval Required');

        $post->refresh();
        $this->assertSame('Updated Tech Article', $post->title);
        $this->assertFalse($post->is_published);
        $this->assertFalse(HubPost::published()->where('id', $post->id)->exists());

        // Blogger must not see or execute Approve & Publish in Contributor table
        Livewire::test(ContributorListHubPosts::class)
            ->assertTableActionHidden('approve', $post);

        // Admin approves & publishes again via Admin table; Admin edits remain published
        Filament::setCurrentPanel('admin');
        $this->actingAs($admin);

        Livewire::test(AdminListHubPosts::class)
            ->assertTableActionVisible('approve', $post)
            ->callTableAction('approve', $post);

        $post->refresh();
        $this->assertTrue($post->is_published);

        Livewire::test(AdminEditHubPost::class, ['record' => $post->getRouteKey()])
            ->fillForm([
                'title' => 'Admin Polished Article',
                'is_published' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $post->refresh();
        $this->assertSame('Admin Polished Article', $post->title);
        $this->assertTrue($post->is_published);
    }

    public function test_hub_editor_tools_quote_block_syntax_code_card_and_scroll_autoplay_video_render(): void
    {
        $blogger = User::factory()->create(['role' => 'blogger', 'is_active' => true]);

        // 1. Contributor CreateHubPost renders sticky toolbar, H1-H6, justify, video icon, code language & bottom quote
        Filament::setCurrentPanel('contributor');
        $this->actingAs($blogger);

        Livewire::test(ContributorCreateHubPost::class)
            ->assertOk()
            ->assertSee('Featured Quote')
            ->assertSee('Code Snippet Language')
            ->assertSee('Insert Video');

        // 2. HubVideoBlock renders scroll-autoplay HTML for both YouTube and uploaded MP4
        $ytHtml = HubVideoBlock::toHtml([
            'source' => 'youtube',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'caption' => 'Demo YouTube Walkthrough',
        ], []);
        $this->assertStringContainsString('data-hub-youtube="1"', $ytHtml);
        $this->assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ', $ytHtml);
        $this->assertStringContainsString('enablejsapi=1', $ytHtml);

        $uploadHtml = HubVideoBlock::toHtml([
            'source' => 'upload',
            'video_path' => 'hub-videos/sample-demo.mp4',
            'caption' => 'Uploaded Clip',
        ], []);
        $this->assertStringContainsString('data-hub-scroll-video="1"', $uploadHtml);
        $this->assertStringContainsString('sample-demo.mp4', $uploadHtml);
        $this->assertStringContainsString('playsinline', $uploadHtml);

        // 3. Public Hub article renders syntax-highlighted code editor, H1-H6 hierarchy, featured quote & embedded video blocks intact
        $ytBlockConfig = htmlspecialchars(json_encode([
            'source' => 'youtube',
            'youtube_url' => 'https://www.youtube.com/watch?v=vWbrjkqwXkQ',
            'caption' => 'YouTube AI Clip',
        ]), ENT_QUOTES, 'UTF-8');

        $uploadBlockConfig = htmlspecialchars(json_encode([
            'source' => 'upload',
            'video_path' => 'hub-videos/sample-demo.mp4',
            'caption' => 'Uploaded Demo Clip',
        ]), ENT_QUOTES, 'UTF-8');

        $published = HubPost::create([
            'author_id' => $blogger->id,
            'title' => 'Python Cost Estimator Guide',
            'slug' => 'python-cost-estimator-guide',
            'type' => 'blog',
            'category' => 'Programming',
            'excerpt' => 'Estimate LLM API token costs cleanly in Python.',
            'content' => '<h1>Main Heading</h1><h2>Section</h2><h6>Footnote</h6>'
                . '<p style="text-align: justify;">Justified paragraph.</p>'
                . '<script>window.__xssTest=1;</script>'
                . '<div data-type="customBlock" data-config="' . $ytBlockConfig . '" data-id="hub-video"></div>'
                . '<div data-type="customBlock" data-config="' . $uploadBlockConfig . '" data-id="hub-video"></div>',
            'code_snippet' => "def estimate_cost(tokens: int) -> float:\n    return tokens * 0.0001",
            'extra' => [
                'code_language' => 'python',
                'quote_text' => 'Simple, readable code outlasts clever shortcuts.',
                'quote_author' => 'Thinker HUB Engineering',
            ],
            'is_published' => true,
        ]);

        $this->get(route('hub.show', $published->slug))
            ->assertOk()
            ->assertSee('data-hub-code-card="1"', false)
            ->assertSee('language-python', false)
            ->assertSee('Python')
            ->assertSee('highlight.min.js', false)
            ->assertSee('hub-featured-quote', false)
            ->assertSee('Simple, readable code outlasts clever shortcuts.')
            ->assertSee('Thinker HUB Engineering')
            ->assertSee('IntersectionObserver', false)
            ->assertSee('data-hub-youtube="1"', false)
            ->assertSee('youtube-nocookie.com/embed/vWbrjkqwXkQ', false)
            ->assertSee('data-hub-scroll-video="1"', false)
            ->assertSee('/hub-media/hub-videos/sample-demo.mp4', false)
            ->assertSee('type="video/mp4"', false)
            ->assertDontSee('window.__xssTest', false)
            ->assertSee('Main Heading')
            ->assertSee('Footnote');
    }

    public function test_hub_media_route_streams_uploaded_videos_with_range_support_and_blocks_traversal(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::disk('public')->put('hub-videos/clip.mp4', 'FAKE_MP4_HEADER_BYTES_FOR_STREAM_TEST');

        $response = $this->get('/hub-media/hub-videos/clip.mp4');
        $response->assertOk();
        $this->assertSame('bytes', $response->headers->get('Accept-Ranges'));
        $this->assertStringContainsString('video/mp4', (string) $response->headers->get('Content-Type'));

        $this->get('/hub-media/../../.env')->assertNotFound();
        $this->get('/hub-media/private-secret/file.mp4')->assertNotFound();
    }

    public function test_hub_article_renders_section_tracker_and_persists_reactions_ratings_and_shares(): void
    {
        $author = User::factory()->create(['role' => 'blogger']);
        $reader = User::factory()->create(['role' => 'student']);

        $post = HubPost::create([
            'author_id' => $author->id,
            'title' => 'Structured Engineering Guide',
            'slug' => 'structured-engineering-guide',
            'type' => 'blog',
            'category' => 'Programming',
            'excerpt' => 'Key architectural tradeoffs for modern web teams.',
            'content' => '<h2>Architecture Overview</h2><p>Body one.</p><h3>Latency Budgets</h3><p>Body two.</p>',
            'extra' => [
                'quote_text' => 'Measure twice, ship cleanly.',
                'quote_author' => 'Engineering Team',
            ],
            'is_published' => true,
        ]);

        // 1. Section tracker and heading anchors render on SSR page
        $this->get(route('hub.show', $post->slug))
            ->assertOk()
            ->assertSee('Section Tracker')
            ->assertSee('data-hub-desktop-tracker="1"', false)
            ->assertSee('data-hub-mobile-tracker="1"', false)
            ->assertSee('id="sec-architecture-overview"', false)
            ->assertSee('data-hub-tracker-link="sec-architecture-overview"', false)
            ->assertSee('data-hub-tracker-link="sec-latency-budgets"', false)
            ->assertSee('data-hub-tracker-link="sec-quote"', false)
            ->assertSee('data-hub-tracker-link="sec-engage"', false);

        // 2. Guest visitor reacts, rates (5 stars), and shares
        Livewire::test(\App\Livewire\Public\HubShow::class, ['post' => $post])
            ->call('toggleReaction', 'insightful')
            ->assertViewHas('myReaction', 'insightful')
            ->assertViewHas('totalReactions', 1)
            ->call('toggleReaction', 'love')
            ->assertViewHas('myReaction', 'love')
            ->assertViewHas('totalReactions', 1)
            ->call('toggleReaction', 'love')
            ->assertViewHas('myReaction', null)
            ->assertViewHas('totalReactions', 0)
            ->call('toggleReaction', 'fire')
            ->call('setRating', 5)
            ->assertViewHas('myRating', 5)
            ->assertViewHas('ratingsCount', 1)
            ->assertViewHas('averageRating', 5.0)
            ->call('recordShare', 'whatsapp')
            ->call('recordShare', 'copy')
            ->assertViewHas('sharesCount', 2);

        $this->assertSame(2, (int) $post->fresh()->shares_count);

        // 3. Authenticated reader adds a second rating (4 stars) -> average becomes 4.5 across 2 ratings
        Livewire::actingAs($reader)
            ->test(\App\Livewire\Public\HubShow::class, ['post' => $post])
            ->call('setRating', 4)
            ->assertViewHas('myRating', 4)
            ->assertViewHas('ratingsCount', 2)
            ->assertViewHas('averageRating', 4.5)
            ->call('toggleReaction', 'like')
            ->assertViewHas('totalReactions', 2)
            ->call('clearRating')
            ->assertViewHas('myRating', null)
            ->assertViewHas('ratingsCount', 1)
            ->assertViewHas('averageRating', 5.0);
    }
}
