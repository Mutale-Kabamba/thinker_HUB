<?php

namespace Thinker\JobModule\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Thinker\JobModule\Enums\InterviewFormat;
use Thinker\JobModule\Enums\InterviewType;
use Thinker\JobModule\Enums\MeetingPlatform;
use Thinker\JobModule\Models\Concerns\UsesJobModuleTable;
use Thinker\JobModule\Services\CalendarLinkBuilder;

/**
 * @property int $round_number
 * @property int $rounds_total
 * @property \Illuminate\Support\Carbon|null $date
 * @property string|null $time_slot
 * @property string|null $timezone
 * @property InterviewFormat|null $format
 * @property InterviewType|null $interview_type
 * @property MeetingPlatform|null $platform
 */
class InterviewRound extends Model
{
    use UsesJobModuleTable;

    public const FIELDS = [
        'title', 'interview_type', 'format', 'date', 'time_slot', 'end_time_slot', 'timezone', 'location',
        'map_url', 'platform', 'meeting_link', 'contact', 'contact_details', 'instructions',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
        'format' => InterviewFormat::class,
        'interview_type' => InterviewType::class,
        'platform' => MeetingPlatform::class,
        'round_number' => 'integer',
        'rounds_total' => 'integer',
    ];

    protected static function jobModuleTableKey(): string
    {
        return 'interview_rounds';
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(static::jobModuleModel('application'), 'job_application_id');
    }

    public function heading(): string
    {
        $heading = $this->rounds_total > 1 ? "Round {$this->round_number} of {$this->rounds_total}" : 'Interview';
        if ($this->title) {
            $heading .= ': '.$this->title;
        }

        return $heading;
    }

    public function dateLabel(): ?string
    {
        return $this->date?->format('D, M j, Y');
    }

    public function timeLabel(): ?string
    {
        if (! $this->time_slot) {
            return null;
        }

        $time = $this->end_time_slot ? "{$this->time_slot} – {$this->end_time_slot}" : $this->time_slot;

        return trim($time.' '.($this->timezone ?? ''));
    }

    public function whereLabel(): ?string
    {
        return match ($this->format) {
            InterviewFormat::Online => trim(($this->platform?->label() ?? 'Online').($this->meeting_link ? ' · '.$this->meeting_link : '')),
            InterviewFormat::Physical => $this->location ?: $this->map_url,
            default => $this->location ?: $this->meeting_link,
        };
    }

    public function googleCalendarUrl(): ?string
    {
        return app(CalendarLinkBuilder::class)->forRound($this);
    }

    /** @return array<string, mixed> */
    public function signatureData(): array
    {
        $data = [];
        foreach (self::FIELDS as $field) {
            $value = $this->getAttribute($field);
            $data[$field] = match (true) {
                $value instanceof \BackedEnum => $value->value,
                $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
                default => $value,
            };
        }

        return $data;
    }

    /** @return array<string, mixed> Safe for the applicant. */
    public function toPublicArray(): array
    {
        return [
            'round_number' => $this->round_number,
            'rounds_total' => $this->rounds_total,
            'title' => $this->title,
            'interview_type' => $this->interview_type?->value,
            'interview_type_label' => $this->interview_type?->label(),
            'format' => $this->format?->value,
            'format_label' => $this->format?->label(),
            'date' => $this->date?->toDateString(),
            'date_label' => $this->dateLabel(),
            'time_slot' => $this->time_slot,
            'end_time_slot' => $this->end_time_slot,
            'timezone' => $this->timezone,
            'location' => $this->location,
            'map_url' => $this->map_url,
            'platform' => $this->platform?->value,
            'platform_label' => $this->platform?->label() ?? ($this->platform ? Str::headline($this->platform->value) : null),
            'meeting_link' => $this->meeting_link,
            'contact' => $this->contact,
            'contact_details' => $this->contact_details,
            'instructions' => $this->instructions,
            'google_calendar_url' => $this->googleCalendarUrl(),
        ];
    }
}
