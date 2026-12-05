<?php

namespace Tests\Feature;

use App\Filament\Contributor\Resources\HubPostResource\Pages\EditHubPost as ContributorEditHubPost;
use App\Filament\Contributor\Resources\HubPostResource\Pages\ListHubPosts as ContributorListHubPosts;
use App\Filament\Resources\HubPosts\Pages\EditHubPost as AdminEditHubPost;
use App\Filament\Resources\HubPosts\Pages\ListHubPosts as AdminListHubPosts;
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
}
