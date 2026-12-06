<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class HubOpportunityApplication extends Model
{
    use HasFactory;

    public const STATUSES = [
        'submitted' => 'Submitted',
        'under_review' => 'Under Review',
        'shortlisted' => 'Shortlisted',
        'interview' => 'Interview',
        'accepted' => 'Accepted',
        'rejected' => 'Rejected',
    ];

    protected $fillable = [
        'hub_post_id',
        'user_id',
        'reference_code',
        'applicant_name',
        'applicant_email',
        'applicant_phone',
        'answers',
        'documents',
        'status',
        'reviewer_notes',
        'reviewed_at',
    ];

    protected $casts = [
        'answers' => 'array',
        'documents' => 'array',
        'reviewed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $application): void {
            if (empty($application->reference_code)) {
                $application->reference_code = static::generateReferenceCode();
            }
        });
    }

    public static function generateReferenceCode(): string
    {
        do {
            $code = 'TH-' . now()->format('Y') . '-' . Str::upper(Str::random(6));
        } while (static::where('reference_code', $code)->exists());

        return $code;
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(HubPost::class, 'hub_post_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
