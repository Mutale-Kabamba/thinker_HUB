<?php

namespace Thinker\JobModule\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Thinker\JobModule\Data\FormSchema;
use Thinker\JobModule\Enums\ApplicationMode;
use Thinker\JobModule\Enums\ListingStatus;
use Thinker\JobModule\Models\Concerns\UsesJobModuleTable;
use Thinker\JobModule\Services\SlugGenerator;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property ListingStatus $status
 * @property ApplicationMode|null $application_mode
 * @property \Illuminate\Support\Carbon|null $deadline
 */
class JobListing extends Model
{
    use SoftDeletes;
    use UsesJobModuleTable;

    /** Columns whose change by a non-admin needs re-approval. */
    public const CONTENT_ATTRIBUTES = [
        'title', 'slug', 'summary', 'description', 'opportunity_type', 'organization', 'work_mode',
        'location', 'compensation', 'deadline', 'application_mode', 'application_email',
        'application_email_subject', 'required_documents_checklist', 'external_url',
        'application_instructions', 'notification_email', 'form_fields', 'document_requests',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'status' => ListingStatus::class,
        'application_mode' => ApplicationMode::class,
        'deadline' => 'date',
        'required_documents_checklist' => 'array',
        'form_fields' => 'array',
        'document_requests' => 'array',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => 'draft',
        'application_mode' => 'platform_form',
        'opportunity_type' => 'job',
    ];

    protected static function jobModuleTableKey(): string
    {
        return 'listings';
    }

    protected static function booted(): void
    {
        static::saving(function (self $listing): void {
            $source = $listing->slug ?: $listing->title;
            if (empty($listing->slug) || $listing->isDirty('slug') || $listing->slug !== Str::slug($listing->slug)) {
                $listing->slug = app(SlugGenerator::class)->generate((string) $source, static::class, $listing->getKey());
            }
        });

        // Soft delete keeps everything. A permanent delete removes the applications one by one,
        // so each application's files are removed too.
        static::forceDeleting(function (self $listing): void {
            $listing->applications()->get()->each->delete();
        });
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function applications(): HasMany
    {
        return $this->hasMany(static::jobModuleModel('application'), 'job_listing_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ListingStatus::Published->value);
    }

    public function scopePendingReview(Builder $query): Builder
    {
        return $query->where('status', ListingStatus::PendingReview->value);
    }

    public function scopeOwnedBy(Builder $query, Authenticatable|Model $owner): Builder
    {
        return $query->where('owner_type', $owner->getMorphClass())->where('owner_id', $owner->getKey());
    }

    public function isOwnedBy(?Authenticatable $user): bool
    {
        return $user instanceof Model
            && $this->owner_type === $user->getMorphClass()
            && (string) $this->owner_id === (string) $user->getKey();
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === ListingStatus::Published && ! $this->trashed();
    }

    /** Applications close after the deadline day; on the day itself they are still accepted. */
    public function isExpired(): bool
    {
        return $this->deadline !== null
            && $this->deadline->isPast()
            && ! $this->deadline->isToday();
    }

    /** Published + deadline passed reads as "closed" without a stored transition. */
    public function displayStatus(): ListingStatus
    {
        return $this->status === ListingStatus::Published && $this->isExpired()
            ? ListingStatus::Closed
            : $this->status;
    }

    public function effectiveApplicationMode(): ApplicationMode
    {
        if ($this->application_mode instanceof ApplicationMode) {
            return $this->application_mode;
        }

        if (filled($this->application_email)) {
            return ApplicationMode::Email;
        }

        if (filled($this->external_url)) {
            return ApplicationMode::ExternalLink;
        }

        return ApplicationMode::PlatformForm;
    }

    public function isAcceptingApplications(): bool
    {
        return $this->isPubliclyVisible()
            && ! $this->isExpired()
            && $this->status !== ListingStatus::Closed
            && $this->effectiveApplicationMode() === ApplicationMode::PlatformForm;
    }

    public function formSchema(): FormSchema
    {
        return FormSchema::fromArrays($this->form_fields, $this->document_requests);
    }

    public function emailSubject(): string
    {
        return filled($this->application_email_subject)
            ? (string) $this->application_email_subject
            : 'Application: '.$this->title;
    }

    public function opportunityTypeLabel(): string
    {
        return config('job-module.opportunity_types.'.$this->opportunity_type, Str::headline((string) $this->opportunity_type));
    }

    /** Where new-application alerts go. */
    public function notificationAddress(): ?string
    {
        if (filled($this->notification_email)) {
            return (string) $this->notification_email;
        }

        return $this->owner?->email ?? null;
    }
}
