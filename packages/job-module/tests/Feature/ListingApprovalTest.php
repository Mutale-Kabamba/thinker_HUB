<?php

namespace Thinker\JobModule\Tests\Feature;

use Illuminate\Support\Facades\Notification;
use Thinker\JobModule\Enums\ListingStatus;
use Thinker\JobModule\Models\JobListing;
use Thinker\JobModule\Notifications\ListingAwaitingApproval;
use Thinker\JobModule\Notifications\ListingPublicationChanged;
use Thinker\JobModule\Tests\TestCase;

class ListingApprovalTest extends TestCase
{
    protected function payload(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Graduate Analyst',
            'organization' => 'Acme',
            'opportunity_type' => 'graduate_program',
            'deadline' => now()->addMonth()->toDateString(),
            'form_fields' => [['label' => 'Motivation', 'type' => 'textarea', 'required' => true]],
            'document_requests' => [['label' => 'CV', 'accepted_types' => 'pdf_doc', 'required' => true]],
        ];
    }

    public function test_employer_listing_waits_for_approval_and_admins_are_alerted(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $employer = $this->employer();

        $response = $this->actingAs($employer)->postJson('/api/job-module/listings', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending_review');

        $listing = JobListing::findOrFail($response->json('data.id'));
        $this->assertTrue($listing->isOwnedBy($employer));
        $this->getJson('/api/job-module/listings/'.$listing->slug)->assertNotFound();

        Notification::assertSentTo($admin, ListingAwaitingApproval::class, fn ($n, $channels) => ! $n->reapproval && $channels === ['mail', 'database']);
        Notification::assertNotSentTo($employer, ListingAwaitingApproval::class);
    }

    public function test_admin_listing_is_published_immediately_without_alerts(): void
    {
        Notification::fake();
        $admin = $this->admin();

        $this->actingAs($admin)->postJson('/api/job-module/listings', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'published');

        Notification::assertNothingSent();
    }

    public function test_approve_and_unpublish_notify_the_owner(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $employer = $this->employer();
        $listing = $this->publishedListing($employer, ['status' => ListingStatus::PendingReview]);

        $this->actingAs($employer)->postJson("/api/job-module/listings/{$listing->id}/approve")->assertForbidden();

        $this->actingAs($admin)->postJson("/api/job-module/listings/{$listing->id}/approve")
            ->assertOk()->assertJsonPath('data.status', 'published');
        $this->getJson('/api/job-module/listings/'.$listing->slug)->assertOk();
        Notification::assertSentTo($employer, ListingPublicationChanged::class, fn ($n) => $n->live === true);

        $this->actingAs($admin)->postJson("/api/job-module/listings/{$listing->id}/unpublish")
            ->assertOk()->assertJsonPath('data.status', 'unpublished');
        $this->getJson('/api/job-module/listings/'.$listing->slug)->assertNotFound();
        Notification::assertSentTo($employer, ListingPublicationChanged::class, fn ($n) => $n->live === false);
    }

    public function test_editing_a_live_listing_sends_it_back_for_review_and_repeat_edits_are_throttled(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $employer = $this->employer();
        $listing = $this->publishedListing($employer);

        $this->actingAs($employer)->patchJson("/api/job-module/listings/{$listing->id}", ['title' => 'Senior Developer'])
            ->assertOk()->assertJsonPath('data.status', 'pending_review');
        Notification::assertSentToTimes($admin, ListingAwaitingApproval::class, 1);
        Notification::assertSentTo($admin, ListingAwaitingApproval::class, fn ($n) => $n->reapproval);

        // Another edit inside the window: still pending, no second alert.
        $this->actingAs($employer)->patchJson("/api/job-module/listings/{$listing->id}", ['summary' => 'Updated'])->assertOk();
        Notification::assertSentToTimes($admin, ListingAwaitingApproval::class, 1);

        // After the window, an edit alerts again.
        $this->travel(31)->minutes();
        $this->actingAs($employer)->patchJson("/api/job-module/listings/{$listing->id}", ['summary' => 'Again'])->assertOk();
        Notification::assertSentToTimes($admin, ListingAwaitingApproval::class, 2);
    }

    public function test_admin_edits_do_not_need_review(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $listing = $this->publishedListing();

        $this->actingAs($admin)->patchJson("/api/job-module/listings/{$listing->id}", ['title' => 'Edited by admin'])
            ->assertOk()->assertJsonPath('data.status', 'published');
        Notification::assertNothingSent();
    }

    public function test_strangers_cannot_edit_and_listings_created_directly_send_nothing(): void
    {
        Notification::fake();
        $this->admin();
        $listing = $this->publishedListing(null, ['status' => ListingStatus::PendingReview]);

        $this->actingAs($this->employer())->patchJson("/api/job-module/listings/{$listing->id}", ['title' => 'Hijack'])->assertForbidden();

        // Seeders and imports that write models directly stay silent.
        Notification::assertNothingSent();
    }

    public function test_approval_alert_falls_back_to_admin_email(): void
    {
        Notification::fake();
        config(['job-module.admin_email' => 'jobs-admin@example.test']);

        $this->actingAs($this->employer())->postJson('/api/job-module/listings', $this->payload())->assertCreated();

        Notification::assertSentOnDemand(ListingAwaitingApproval::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'jobs-admin@example.test');
    }

    public function test_public_index_lists_only_published(): void
    {
        $this->publishedListing(null, ['title' => 'Visible']);
        $this->publishedListing(null, ['title' => 'Hidden', 'status' => ListingStatus::PendingReview]);

        $this->getJson('/api/job-module/listings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Visible');
    }
}
