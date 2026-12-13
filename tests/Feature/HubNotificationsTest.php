<?php

namespace Tests\Feature;

use App\Filament\Contributor\Resources\ReceivedApplicationResource\Pages\ListReceivedApplications;
use App\Filament\Resources\HubPosts\HubPostResource;
use App\Mail\HubApplicationStatusUpdatedMail;
use App\Models\HubOpportunityApplication;
use App\Models\HubPost;
use App\Models\User;
use App\Notifications\HubPostAwaitingApprovalNotification;
use App\Notifications\HubPostPublicationChangedNotification;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class HubNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $employer;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'email' => 'admin@example.com']);
        $this->employer = User::factory()->create(['role' => 'employer', 'is_active' => true, 'email' => 'jobs@acme.test']);
    }

    private function makeListing(bool $published = false, ?User $author = null): HubPost
    {
        return HubPost::create([
            'author_id' => ($author ?? $this->employer)->id,
            'title' => 'Junior Developer',
            'slug' => 'junior-developer',
            'type' => 'opportunity',
            'category' => 'Career',
            'extra' => ['application_mode' => 'platform_form', 'provider' => 'Acme Ltd'],
            'is_published' => $published,
        ]);
    }

    /* ---------------------------------------------------------------- Part A: approval */

    public function test_employer_submitting_a_listing_alerts_admins_only(): void
    {
        Notification::fake();
        $this->actingAs($this->employer);

        $post = $this->makeListing();

        Notification::assertSentTo($this->admin, HubPostAwaitingApprovalNotification::class,
            fn (HubPostAwaitingApprovalNotification $n, array $channels) => $n->post->is($post)
                && ! $n->isReapproval
                && $channels === ['database', 'mail']);
        Notification::assertNotSentTo($this->employer, HubPostAwaitingApprovalNotification::class);
    }

    public function test_admin_creating_a_post_notifies_nobody(): void
    {
        Notification::fake();
        $this->actingAs($this->admin);

        $this->makeListing(published: true, author: $this->admin);

        Notification::assertNothingSent();
    }

    public function test_admin_approving_notifies_author_that_listing_is_live(): void
    {
        $post = $this->makeListing();
        Notification::fake();
        $this->actingAs($this->admin);

        $post->update(['is_published' => true]);

        Notification::assertSentTo($this->employer, HubPostPublicationChangedNotification::class,
            fn (HubPostPublicationChangedNotification $n) => $n->isLive && $n->post->is($post));
        Notification::assertNotSentTo($this->admin, HubPostPublicationChangedNotification::class);
    }

    public function test_admin_unpublishing_notifies_author(): void
    {
        $post = $this->makeListing(published: true);
        Notification::fake();
        $this->actingAs($this->admin);

        $post->update(['is_published' => false]);

        Notification::assertSentTo($this->employer, HubPostPublicationChangedNotification::class,
            fn (HubPostPublicationChangedNotification $n) => ! $n->isLive);
    }

    public function test_employer_editing_a_live_listing_asks_admins_to_reapprove(): void
    {
        $post = $this->makeListing(published: true);
        Notification::fake();
        $this->actingAs($this->employer);

        // Contributor saves always unpublish (HandlesHubPostReapproval).
        $post->update(['title' => 'Junior Developer (Remote)', 'is_published' => false]);

        Notification::assertSentTo($this->admin, HubPostAwaitingApprovalNotification::class,
            fn (HubPostAwaitingApprovalNotification $n) => $n->isReapproval);
    }

    public function test_repeat_edits_while_waiting_only_alert_admins_once(): void
    {
        $post = $this->makeListing();
        Notification::fake();
        $this->actingAs($this->employer);

        $post->update(['title' => 'Edit one']);
        $post->update(['title' => 'Edit two']);
        $post->update(['is_published' => false]); // no content change

        Notification::assertSentToTimes($this->admin, HubPostAwaitingApprovalNotification::class, 1);
    }

    public function test_posts_created_without_a_signed_in_user_send_nothing(): void
    {
        Notification::fake();

        $post = $this->makeListing();
        $post->update(['is_published' => true]);

        Notification::assertNothingSent();
    }

    public function test_approval_emails_render(): void
    {
        $this->actingAs($this->admin);
        $post = $this->makeListing()->load('author');

        $awaiting = (new HubPostAwaitingApprovalNotification($post))->toMail($this->admin)->render();
        $this->assertStringContainsString('Awaiting Approval', (string) $awaiting);
        $this->assertStringContainsString('Acme Ltd', (string) $awaiting);
        $this->assertStringContainsString(route('filament.admin.resources.hub-posts.edit', ['record' => $post]), (string) $awaiting);

        $live = (new HubPostPublicationChangedNotification($post, isLive: true))->toMail($this->employer)->render();
        $this->assertStringContainsString(route('hub.show', $post), (string) $live);
        $this->assertStringContainsString('applications inbox', (string) $live);
    }

    public function test_admin_nav_badge_counts_listings_awaiting_approval(): void
    {
        $this->makeListing();
        HubPost::create(['author_id' => $this->admin->id, 'title' => 'Admin draft', 'slug' => 'admin-draft', 'type' => 'blog', 'category' => 'General', 'is_published' => false]);

        $this->actingAs($this->admin);
        $this->assertSame('1', HubPostResource::getNavigationBadge());

        $this->actingAs($this->employer);
        $this->assertNull(HubPostResource::getNavigationBadge());
    }

    /* -------------------------------------------------------- Part B: applicant status */

    private function makeApplication(string $status = 'submitted'): HubOpportunityApplication
    {
        $post = $this->makeListing(published: true);

        return HubOpportunityApplication::create([
            'hub_post_id' => $post->id,
            'reference_code' => 'TH-2026-NOTIFY',
            'applicant_name' => 'Chanda Mwamba',
            'applicant_email' => 'chanda@example.com',
            'status' => $status,
        ]);
    }

    private function updateStatus(HubOpportunityApplication $application, array $data): void
    {
        Filament::setCurrentPanel(Filament::getPanel('contributor'));
        $undoRepeaterFake = Repeater::fake();

        Livewire::actingAs($this->employer)
            ->test(ListReceivedApplications::class)
            ->callTableAction('update_status', $application, $data)
            ->assertHasNoTableActionErrors();

        $undoRepeaterFake();
    }

    private function interviewRound(string $date = '2026-12-20'): array
    {
        return [
            'title' => 'Technical Interview',
            'interview_type' => 'standard_oral',
            'format' => 'online',
            'platform' => 'google_meet',
            'meeting_link' => 'https://meet.google.com/abc-defg-hij',
            'date' => $date,
            'time_slot' => '10:00 AM',
            'timezone' => 'CAT',
        ];
    }

    public function test_status_change_emails_applicant_without_private_notes(): void
    {
        Mail::fake();
        $application = $this->makeApplication();

        $this->updateStatus($application, [
            'status' => 'shortlisted',
            'notify_applicant' => true,
            'reviewer_notes' => 'SECRET-INTERNAL-NOTE',
        ]);

        Mail::assertSent(HubApplicationStatusUpdatedMail::class, function (HubApplicationStatusUpdatedMail $mail) {
            $html = $mail->render();

            return $mail->hasTo('chanda@example.com')
                && $mail->previousStatus === 'submitted'
                && str_contains($mail->envelope()->subject, 'Shortlisted')
                && str_contains($html, '/hub?track=TH-2026-NOTIFY')
                && ! str_contains($html, 'SECRET-INTERNAL-NOTE');
        });
    }

    public function test_switch_off_sends_no_email(): void
    {
        Mail::fake();
        $application = $this->makeApplication();

        $this->updateStatus($application, ['status' => 'rejected', 'notify_applicant' => false]);

        $this->assertSame('rejected', $application->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_interview_email_lists_rounds_and_only_resends_when_schedule_changes(): void
    {
        Mail::fake();
        $application = $this->makeApplication('shortlisted');

        $this->updateStatus($application, [
            'status' => 'interview',
            'notify_applicant' => true,
            'interview_rounds_count' => 1,
            'interview_rounds' => [$this->interviewRound()],
        ]);

        Mail::assertSent(HubApplicationStatusUpdatedMail::class, function (HubApplicationStatusUpdatedMail $mail) {
            $html = $mail->render();

            return ! $mail->isScheduleUpdate
                && str_contains($html, 'Technical Interview')
                && str_contains($html, 'https://meet.google.com/abc-defg-hij')
                && str_contains($html, 'https://calendar.google.com/calendar/render?');
        });

        // Saving again with nothing changed: no second email.
        $this->updateStatus($application->fresh(), [
            'status' => 'interview',
            'notify_applicant' => true,
            'interview_rounds_count' => 1,
            'interview_rounds' => [$this->interviewRound()],
        ]);
        Mail::assertSentCount(1);

        // Moving the date: "schedule updated" email.
        $this->updateStatus($application->fresh(), [
            'status' => 'interview',
            'notify_applicant' => true,
            'interview_rounds_count' => 1,
            'interview_rounds' => [$this->interviewRound('2026-12-22')],
        ]);
        Mail::assertSentCount(2);
        Mail::assertSent(HubApplicationStatusUpdatedMail::class,
            fn (HubApplicationStatusUpdatedMail $mail) => $mail->isScheduleUpdate
                && str_contains($mail->envelope()->subject, 'Interview schedule updated'));
    }
}
