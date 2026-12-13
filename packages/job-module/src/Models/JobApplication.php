<?php

namespace Thinker\JobModule\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Thinker\JobModule\Enums\ApplicationStatus;
use Thinker\JobModule\Models\Concerns\UsesJobModuleTable;
use Thinker\JobModule\Services\ReferenceCodeGenerator;

/**
 * @property int $id
 * @property string $reference_code
 * @property string $applicant_name
 * @property string $applicant_email
 * @property ApplicationStatus $status
 * @property array|null $answers
 * @property JobListing $listing
 */
class JobApplication extends Model
{
    use UsesJobModuleTable;

    protected $guarded = ['id'];

    protected $casts = [
        'answers' => 'array',
        'status' => ApplicationStatus::class,
        'reviewed_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => 'submitted',
    ];

    protected $hidden = ['reviewer_notes'];

    protected static function jobModuleTableKey(): string
    {
        return 'applications';
    }

    protected static function booted(): void
    {
        static::creating(function (self $application): void {
            if (empty($application->reference_code)) {
                $application->reference_code = app(ReferenceCodeGenerator::class)->generate();
            }
        });

        static::deleting(function (self $application): void {
            if (config('job-module.documents.delete_with_application', true)) {
                $application->documents()->get()->each->delete();
            }
        });
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(static::jobModuleModel('listing'), 'job_listing_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('job-module.user_model'), 'user_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(static::jobModuleModel('document'), 'job_application_id');
    }

    public function interviewRounds(): HasMany
    {
        return $this->hasMany(static::jobModuleModel('interview_round'), 'job_application_id')->orderBy('round_number');
    }

    public function statusEvents(): HasMany
    {
        return $this->hasMany(static::jobModuleModel('status_event'), 'job_application_id')->latest('id');
    }

    /** Case-insensitive lookup by reference code. */
    public function scopeWhereReference(Builder $query, string $code): Builder
    {
        return $query->where('reference_code', Str::upper(trim($code)));
    }

    /**
     * Answers ready to display: [{key, label, type, display}].
     *
     * @return array<int, array{key: string, label: string, type: string, display: string}>
     */
    public function displayAnswers(): array
    {
        $rows = [];
        foreach ((array) ($this->answers ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $value = $row['value'] ?? '';
            $type = (string) ($row['type'] ?? 'text');
            $display = match (true) {
                is_bool($value) || $type === 'checkbox' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No',
                is_array($value) => implode(', ', array_map('strval', $value)),
                default => trim((string) $value),
            };
            $rows[] = [
                'key' => (string) ($row['key'] ?? ''),
                'label' => (string) ($row['label'] ?? Str::headline((string) ($row['key'] ?? ''))),
                'type' => $type,
                'display' => $display,
            ];
        }

        return $rows;
    }

    /** A fingerprint of the interview schedule, used to detect "schedule changed". */
    public function interviewSignature(): string
    {
        $rounds = $this->interviewRounds()->get()->map(fn (InterviewRound $r) => $r->signatureData())->all();

        return md5(json_encode($rounds) ?: '');
    }
}
