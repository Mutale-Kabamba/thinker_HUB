<?php

namespace Thinker\JobModule\Tests\Unit;

use Thinker\JobModule\Enums\InterviewFormat;
use Thinker\JobModule\Enums\InterviewType;
use Thinker\JobModule\Models\JobApplication;
use Thinker\JobModule\Services\ApplicationCsvExporter;
use Thinker\JobModule\Services\ReferenceCodeGenerator;
use Thinker\JobModule\Support\Rules;
use Thinker\JobModule\Tests\TestCase;

class ServicesTest extends TestCase
{
    public function test_reference_code_format_uses_configured_prefix(): void
    {
        config(['job-module.reference_prefix' => 'th']);

        $this->assertMatchesRegularExpression('/^TH-'.now()->year.'-[A-Z0-9]{6}$/', app(ReferenceCodeGenerator::class)->generate());
    }

    public function test_csv_cells_that_look_like_formulas_are_escaped(): void
    {
        foreach (['=SUM(A1)', '+1', '-2', '@cmd', "\tx", "\rx"] as $value) {
            $this->assertSame("'".$value, ApplicationCsvExporter::sanitize($value));
        }
        $this->assertSame('Hello', ApplicationCsvExporter::sanitize('Hello'));
        $this->assertSame('Yes', ApplicationCsvExporter::sanitize(true));
    }

    public function test_slugs_are_url_safe_unique_and_capped(): void
    {
        $a = $this->publishedListing(null, ['title' => 'Life is too short. For manual SSL renewals!']);
        $b = $this->publishedListing(null, ['title' => 'Life is too short. For manual SSL renewals!']);
        $c = $this->publishedListing(null, ['title' => str_repeat('very long title ', 30)]);
        $d = $this->publishedListing(null, ['title' => 'x', 'slug' => 'Some Free Text Slug.']);

        $this->assertSame('life-is-too-short-for-manual-ssl-renewals', $a->slug);
        $this->assertSame('life-is-too-short-for-manual-ssl-renewals-1', $b->slug);
        $this->assertLessThanOrEqual(180, strlen($c->slug));
        $this->assertSame('some-free-text-slug', $d->slug);
    }

    public function test_deadline_day_itself_is_still_open(): void
    {
        $this->assertFalse($this->publishedListing(null, ['deadline' => now()->toDateString()])->isExpired());
        $this->assertTrue($this->publishedListing(null, ['deadline' => now()->subDay()->toDateString()])->isExpired());
        $this->assertFalse($this->publishedListing(null, ['deadline' => null])->isExpired());
    }

    public function test_calendar_link_uses_round_timezone_and_one_hour_default(): void
    {
        $listing = $this->publishedListing();
        $application = new JobApplication(['applicant_name' => 'Ada', 'applicant_email' => 'ada@example.test']);
        $application->job_listing_id = $listing->id;
        $application->save();

        $round = $application->interviewRounds()->create([
            'round_number' => 1, 'rounds_total' => 2,
            'interview_type' => InterviewType::Practical, 'format' => InterviewFormat::Online,
            'date' => '2026-12-20', 'time_slot' => '09:30 AM', 'timezone' => 'CAT',
            'meeting_link' => 'https://meet.google.com/abc',
        ]);

        $url = $round->googleCalendarUrl();
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);

        $this->assertStringStartsWith('https://calendar.google.com/calendar/render?', $url);
        $this->assertSame('TEMPLATE', $q['action']);
        $this->assertSame('20261220T073000Z/20261220T083000Z', $q['dates'], '09:30 CAT = 07:30 UTC, 1 hour');
        $this->assertSame('Interview (Round 1 of 2) · Practical: Junior Developer (Acme)', $q['text']);
        $this->assertSame('https://meet.google.com/abc', $q['location']);
        $this->assertStringContainsString('Reference: '.$application->reference_code, $q['details']);
    }

    public function test_interview_time_slots_run_every_15_minutes(): void
    {
        $slots = Rules::interviewTimeSlots();

        $this->assertSame('06:00 AM', array_key_first($slots));
        $this->assertSame('09:45 PM', array_key_last($slots));
        $this->assertCount(64, $slots);
    }
}
