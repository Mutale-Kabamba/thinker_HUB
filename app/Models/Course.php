<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Traits\HasReviews;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class Course extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasReviews;

    public const DELIVERY_COHORT = 'cohort';
    public const DELIVERY_SELF_PACED = 'self_paced';
    public const DELIVERY_HYBRID = 'hybrid';

    protected $attributes = [
        'offering_mode' => 'once_off',
    ];

    protected $fillable = [
        'tenant_id',
        'title',
        'slug',
        'code',
        'offering_mode',
        'delivery_mode',
        'course_by',
        'image_path',
        'description',
        'overview',
        'timeline',
        'fees',
        'requirements',
        'key_outcome',
        'level_progression',
        'is_open_enrollment',
        'is_for_kids',
        'is_active',
        'gamification_settings',
        'average_rating',
        'review_count',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_open_enrollment' => 'boolean',
            'is_for_kids' => 'boolean',
            'gamification_settings' => 'array',
            'average_rating' => 'decimal:2',
            'review_count' => 'integer',
        ];
    }

    /**
     * Determine if this course is designated for Kids (parent-supervised, private community).
     */
    public function isForKids(): bool
    {
        return (bool) $this->is_for_kids;
    }

    public function scopeForKids($query)
    {
        return $query->where('is_for_kids', true);
    }

    public function scopeGeneral($query)
    {
        return $query->where(function ($q): void {
            $q->where('is_for_kids', false)->orWhereNull('is_for_kids');
        });
    }

    public function scopeClassroomCapable($query)
    {
        if (! \Illuminate\Support\Facades\Schema::hasColumn('courses', 'delivery_mode')) {
            return $query;
        }

        return $query->whereIn('delivery_mode', [self::DELIVERY_SELF_PACED, self::DELIVERY_HYBRID]);
    }

    public function resolvedDeliveryMode(): string
    {
        if (in_array($this->delivery_mode, [self::DELIVERY_COHORT, self::DELIVERY_SELF_PACED, self::DELIVERY_HYBRID], true)) {
            return (string) $this->delivery_mode;
        }

        $hasLessons = $this->relationLoaded('lessons')
            ? $this->lessons->isNotEmpty()
            : $this->lessons()->exists();

        $hasScorm = \Illuminate\Support\Facades\Schema::hasTable('scorm_packages')
            && ScormPackage::query()->where('course_id', $this->id)->where('is_active', true)->exists();

        if ($hasLessons || $hasScorm) {
            return $this->sessions()->exists() ? self::DELIVERY_HYBRID : self::DELIVERY_SELF_PACED;
        }

        return self::DELIVERY_COHORT;
    }

    public function hasClassroomContent(): bool
    {
        $hasLessons = $this->relationLoaded('lessons')
            ? $this->lessons->isNotEmpty()
            : $this->lessons()->exists();

        if ($hasLessons) {
            return true;
        }

        return \Illuminate\Support\Facades\Schema::hasTable('scorm_packages')
            && ScormPackage::query()->where('course_id', $this->id)->where('is_active', true)->exists();
    }

    public function usesClassroomPlayer(): bool
    {
        return in_array($this->resolvedDeliveryMode(), [self::DELIVERY_SELF_PACED, self::DELIVERY_HYBRID], true)
            && $this->hasClassroomContent();
    }

    public function isSelfPacedScorm(): bool
    {
        if ($this->resolvedDeliveryMode() === self::DELIVERY_SELF_PACED) {
            return true;
        }

        return \Illuminate\Support\Facades\Schema::hasTable('scorm_packages')
            && ScormPackage::query()->where('course_id', $this->id)->where('is_active', true)->exists();
    }

    public function deliveryModeLabel(): string
    {
        return match ($this->resolvedDeliveryMode()) {
            self::DELIVERY_SELF_PACED => 'Self-Paced',
            self::DELIVERY_HYBRID => 'Hybrid',
            default => 'Live Cohort',
        };
    }

    public function getTimelineAttribute($value): ?string
    {
        if (! $value) {
            return $value;
        }

        return trim(preg_replace('/\s*\(.*\)/', '', $value));
    }

    /**
     * Determine if this course is affiliated with Play it Forward (e.g. Digital Skills Program DSP-PIF).
     */
    public function isPlayItForward(): bool
    {
        $code = strtoupper((string) $this->code);
        $title = strtoupper((string) $this->title);
        $desc = strtoupper((string) $this->description);
        $overview = strtoupper((string) $this->overview);

        return str_contains($code, 'PIF')
            || str_contains($code, 'PLAY IT FORWARD')
            || str_contains($title, 'PLAY IT FORWARD')
            || str_contains($code, 'DS_PIZ')
            || str_contains($code, 'DSP')
            || str_contains($title, 'DIGITAL SKILLS')
            || str_contains($desc, 'PLAY IT FORWARD')
            || str_contains($overview, 'PLAY IT FORWARD');
    }

    public function getCourseOwnerLabelAttribute(): string
    {
        $courseBy = trim((string) $this->course_by);

        if ($courseBy !== '') {
            return $courseBy;
        }

        return trim((string) config('app.name'));
    }

    public function getInstructorLabelAttribute(): string
    {
        if (! $this->relationLoaded('instructors')) {
            try {
                $this->load([
                    'instructors' => static fn ($instructorQuery) => $instructorQuery
                        ->select('users.id', 'users.name')
                        ->orderBy('name'),
                ]);
            } catch (\Throwable) {
                return 'TBA';
            }
        }

        /** @var Collection<int, string> $names */
        $names = $this->instructors
            ->pluck('name')
            ->filter(static fn ($name) => trim((string) $name) !== '')
            ->values();

        return $names->isNotEmpty()
            ? $names->implode(' / ')
            : 'TBA';
    }

    public function enrolledUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'enrollments')->withTimestamps();
    }

    public function students(): BelongsToMany
    {
        return $this->enrolledUsers();
    }

    public function selectedParticipants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_selected_participants')->withTimestamps();
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class);
    }

    protected static function booted(): void
    {
        static::saving(function (Course $course) {
            if (empty($course->slug) && ! empty($course->title)) {
                $baseSlug = \Illuminate\Support\Str::slug($course->title);
                $slug = $baseSlug;
                $counter = 1;
                while (static::where('slug', $slug)->where('id', '!=', $course->id)->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }
                $course->slug = $slug;
            }
        });
    }

    public function sections(): HasMany
    {
        return $this->hasMany(CourseSection::class)->orderBy('order_column', 'asc');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('order_column', 'asc');
    }

    public function learningMaterials(): HasMany
    {
        return $this->materials();
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_instructor')->withTimestamps();
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(CourseSession::class);
    }

    public function intakes(): HasMany
    {
        return $this->hasMany(CourseIntake::class);
    }

    public function activeIntake(): HasOne
    {
        return $this->hasOne(CourseIntake::class)
            ->where(function ($query) {
                $query->where('is_active', true)
                    ->orWhere('status', CourseIntake::STATUS_ACTIVE);
            })
            ->where('status', '!=', CourseIntake::STATUS_ARCHIVED)
            ->latest('start_date');
    }

    public function upcomingIntakes(): HasMany
    {
        return $this->hasMany(CourseIntake::class)
            ->where('status', CourseIntake::STATUS_UPCOMING)
            ->where('is_active', false)
            ->orderBy('start_date');
    }

    public function archivedIntakes(): HasMany
    {
        return $this->hasMany(CourseIntake::class)
            ->where(function ($query) {
                $query->where('status', CourseIntake::STATUS_ARCHIVED)
                    ->orWhereNotNull('archived_at');
            })
            ->latest('archived_at');
    }

    public function isOngoing(): bool
    {
        return ($this->offering_mode ?? 'once_off') === 'ongoing';
    }

    public function isOnceOff(): bool
    {
        return ! $this->isOngoing();
    }

    public function getActiveOrNextIntake(): ?CourseIntake
    {
        if (! $this->relationLoaded('intakes')) {
            $active = $this->activeIntake;
            if ($active) {
                return $active;
            }

            return $this->upcomingIntakes()->first();
        }

        $active = $this->intakes->first(fn (CourseIntake $i) => $i->is_active || $i->status === CourseIntake::STATUS_ACTIVE);
        if ($active && ! $active->isArchived()) {
            return $active;
        }

        return $this->intakes->where('status', CourseIntake::STATUS_UPCOMING)->sortBy('start_date')->first();
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(CourseRating::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function promoCodes(): HasMany
    {
        return $this->hasMany(PromoCode::class);
    }

    public function activePromoCodes(): HasMany
    {
        return $this->hasMany(PromoCode::class)->active();
    }

    public function getActivePromoCode(): ?PromoCode
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('promo_codes')) {
                return null;
            }

            if ($this->relationLoaded('activePromoCodes')) {
                return $this->activePromoCodes->first();
            }

            if ($this->relationLoaded('promoCodes')) {
                return $this->promoCodes
                    ->filter(fn (PromoCode $promo): bool => $promo->status_label === 'Active')
                    ->sortByDesc(fn (PromoCode $promo): float => (float) $promo->discount_value)
                    ->first();
            }

            return $this->promoCodes()->active()->orderByDesc('discount_value')->first();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Return promo badge metadata if this course has an active promo code.
     *
     * @return ?array{label: string, short_label: string, code: string, discount: string, description: ?string, classes: string, icon: string}
     */
    public function getPromoBadge(?PromoCode $contextPromo = null): ?array
    {
        if ($this->is_open_enrollment === false) {
            return null;
        }

        $promo = $this->getActivePromoCode();

        if (! $promo && $contextPromo) {
            $fee = $this->getNumericFee();
            if ($fee > 0 && $contextPromo->isValidFor($this, $fee)['valid']) {
                $promo = $contextPromo;
            }
        }

        if (! $promo) {
            return null;
        }

        if ($promo->isPercentage()) {
            $val = rtrim(rtrim(number_format((float) $promo->discount_value, 2), '0'), '.');
            $discountText = ((float) $promo->discount_value >= 100) ? '100% FREE' : "{$val}% OFF";
        } else {
            $val = number_format((float) $promo->discount_value, 0);
            $discountText = "K{$val} OFF";
        }

        return [
            'label' => "PROMO • {$discountText}",
            'short_label' => $discountText,
            'code' => $promo->code,
            'discount' => $promo->formattedDiscount(),
            'description' => $promo->description,
            'classes' => 'hub-promo-badge bg-rose-600 text-white border-rose-500 shadow-xs',
            'icon' => 'fa-solid fa-tag',
        ];
    }

    private static function parseMonetaryAmount(mixed $raw): float
    {
        if (is_numeric($raw)) {
            $val = (float) $raw;
            return $val > 0 ? $val : 0.0;
        }

        if (! is_string($raw)) {
            return 0.0;
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return 0.0;
        }

        if (preg_match('/\bfree\b/i', $trimmed) === 1 && preg_match('/(?:ZMW|K|USD|\$)\s*[\d,]*[1-9][\d.,]*/i', $trimmed) !== 1) {
            return 0.0;
        }

        if (preg_match('/(?:ZMW|K|USD|\$)\s*([\d,]+(?:\.\d+)?)/i', $trimmed, $m) === 1) {
            $val = (float) str_replace(',', '', (string) $m[1]);
            return $val > 0 ? $val : 0.0;
        }

        $clean = (float) str_replace(',', '', (string) preg_replace('/[^\d.,]/', '', $trimmed));
        return $clean > 0 ? $clean : 0.0;
    }

    public function getNumericFee(): float
    {
        $fees = trim((string) $this->fees);

        if ($fees === '') {
            return 0.0;
        }

        if (preg_match('/\bfree\b/i', $fees) === 1 && preg_match('/(?:ZMW|K|USD|\$)\s*[\d,]*[1-9][\d.,]*/i', $fees) !== 1) {
            $decodedCheck = json_decode($fees, true);
            if (! is_array($decodedCheck)) {
                return 0.0;
            }
        }

        $decoded = json_decode($fees, true);
        if (is_array($decoded)) {
            $extractFromEntry = static function (mixed $entry): float {
                if (is_array($entry)) {
                    if (array_key_exists('amount', $entry) || array_key_exists('fee', $entry)) {
                        $raw = $entry['amount'] ?? $entry['fee'] ?? null;
                        return $raw !== null ? self::parseMonetaryAmount($raw) : 0.0;
                    }
                    return 0.0;
                }
                return self::parseMonetaryAmount($entry);
            };

            foreach (['group', 'one_on_one', 'self_paced'] as $sectionKey) {
                if (! empty($decoded[$sectionKey]) && is_array($decoded[$sectionKey])) {
                    foreach ($decoded[$sectionKey] as $entry) {
                        $val = $extractFromEntry($entry);
                        if ($val > 0) {
                            return $val;
                        }
                    }
                }
            }

            foreach ($decoded as $entry) {
                if (is_array($entry)) {
                    $val = $extractFromEntry($entry);
                    if ($val > 0) {
                        return $val;
                    }
                    if (! array_key_exists('amount', $entry) && ! array_key_exists('fee', $entry)) {
                        foreach ($entry as $subEntry) {
                            $val = $extractFromEntry($subEntry);
                            if ($val > 0) {
                                return $val;
                            }
                        }
                    }
                } else {
                    $val = $extractFromEntry($entry);
                    if ($val > 0) {
                        return $val;
                    }
                }
            }

            return 0.0;
        }

        if (preg_match('/(?:ZMW|K|USD|\$)\s*([\d,]+(?:\.\d+)?)/i', $fees, $currencyMatch) === 1) {
            $normalized = (float) str_replace(',', '', (string) $currencyMatch[1]);
            if ($normalized > 0) {
                return $normalized;
            }
        }

        if (preg_match_all('/\d+(?:[.,]\d+)?/', $fees, $matches) !== false) {
            foreach ($matches[0] ?? [] as $rawAmount) {
                $normalized = (float) str_replace(',', '', (string) $rawAmount);
                if ($normalized > 0) {
                    return $normalized;
                }
            }
        }

        return 0.0;
    }

    public function getPriceAttribute(): float
    {
        return $this->getNumericFee();
    }

    /**
     * Parse and extract all available fee options (mode/category, level, amount, duration).
     *
     * @return array<int, array{
     *     id: string,
     *     category: string,
     *     mode: string,
     *     mode_label: string,
     *     mode_badge: string,
     *     level: string,
     *     amount: float,
     *     formatted_amount: string,
     *     duration: ?string,
     *     highlight: string
     * }>
     */
    public function getFeeOptions(): array
    {
        $fees = $this->fees;
        $defaultDuration = $this->timeline ?: null;
        $parsed = is_string($fees) ? json_decode($fees, true) : $fees;
        $options = [];

        $normalizeCategory = static function (string $raw): array {
            $cat = strtolower(trim(str_replace(['-', ' '], '_', $raw)));
            if (in_array($cat, ['one_on_one', 'one2one', 'one_to_one', 'private', 'private_class', '1_1'], true)) {
                return ['one_on_one', 'One-on-One', '1:1 Focus', 'Personalized 1:1 mentorship & dedicated project guidance'];
            }
            if (in_array($cat, ['self_paced', 'selfpaced', 'self_study', 'self_learning', 'asynchronous'], true)) {
                return ['self_paced', 'Self-Paced', 'Flexible', 'Learn at your own pace with on-demand lessons & resources'];
            }
            if (in_array($cat, ['group', 'group_class', 'group_classes', 'class_group'], true)) {
                return ['group', 'Group Class', 'Best Value', 'Interactive group cohorts & collaborative exercises'];
            }
            return ['group', 'Group Class', 'Standard', 'Comprehensive curriculum & hands-on practical training'];
        };

        $normalizeLevel = static function (string $raw): string {
            return \App\Filament\Resources\Courses\Schemas\CourseForm::normalizeLevel($raw);
        };

        $parseAmount = static fn (mixed $raw): float => self::parseMonetaryAmount($raw);

        $levelRegex = 'Advanced\s*\(\s*Beginner\s+to\s+Advanced\s*\)|Advanced\s*\(\s*Intermediate\s+to\s+Advanced\s*\)|Intermediate\s*\(\s*Beginner\s+to\s+Intermediate\s*\)|Beginner|Intermediate|Advanced';

        if (is_array($parsed)) {
            // 1. Check categorized dictionary: ['group' => [...], 'one_on_one' => [...], 'self_paced' => [...]]
            foreach (['group', 'one_on_one', 'self_paced'] as $sectionKey) {
                if (isset($parsed[$sectionKey]) && is_array($parsed[$sectionKey])) {
                    [$catKey, $modeLabel, $modeBadge, $highlight] = $normalizeCategory($sectionKey);
                    foreach ($parsed[$sectionKey] as $entry) {
                        if (is_array($entry)) {
                            $level = $normalizeLevel((string) ($entry['level'] ?? 'Beginner'));
                            $amount = $parseAmount($entry['amount'] ?? $entry['fee'] ?? null);
                            $duration = trim((string) ($entry['duration'] ?? $defaultDuration));
                            if ($amount > 0) {
                                $options[] = [
                                    'id' => $catKey . '_' . \Illuminate\Support\Str::slug($level, '_'),
                                    'category' => $catKey,
                                    'mode' => $catKey,
                                    'mode_label' => $modeLabel,
                                    'mode_badge' => $modeBadge,
                                    'level' => $level,
                                    'amount' => $amount,
                                    'formatted_amount' => 'ZMW ' . number_format($amount, 2),
                                    'duration' => $duration ?: null,
                                    'highlight' => $highlight,
                                ];
                            }
                        }
                    }
                }
            }

            // 2. Sequential list of items: [['category' => 'Group', 'level' => 'Beginner', 'amount' => 'K350']]
            if (empty($options) && array_is_list($parsed)) {
                foreach ($parsed as $entry) {
                    if (is_array($entry)) {
                        $rawCat = (string) ($entry['category'] ?? $entry['mode'] ?? $entry['type'] ?? 'group');
                        [$catKey, $modeLabel, $modeBadge, $highlight] = $normalizeCategory($rawCat);
                        $level = $normalizeLevel((string) ($entry['level'] ?? 'Beginner'));
                        $amount = $parseAmount($entry['amount'] ?? $entry['fee'] ?? null);
                        $duration = trim((string) ($entry['duration'] ?? $defaultDuration));
                        if ($amount > 0) {
                            $options[] = [
                                'id' => $catKey . '_' . \Illuminate\Support\Str::slug($level, '_'),
                                'category' => $catKey,
                                'mode' => $catKey,
                                'mode_label' => $modeLabel,
                                'mode_badge' => $modeBadge,
                                'level' => $level,
                                'amount' => $amount,
                                'formatted_amount' => 'ZMW ' . number_format($amount, 2),
                                'duration' => $duration ?: null,
                                'highlight' => $highlight,
                            ];
                        }
                    }
                }
            }

            // 3. Flat map: ['Beginner' => 1200, 'Intermediate' => 1800]
            if (empty($options)) {
                foreach ($parsed as $k => $v) {
                    if (is_string($k) && ! in_array($k, ['group', 'one_on_one', 'self_paced'], true)) {
                        $amount = $parseAmount($v);
                        if ($amount > 0) {
                            $level = $normalizeLevel($k);
                            [$catKey, $modeLabel, $modeBadge, $highlight] = $normalizeCategory('group');
                            $options[] = [
                                'id' => 'group_' . \Illuminate\Support\Str::slug($level, '_'),
                                'category' => 'group',
                                'mode' => 'group',
                                'mode_label' => $modeLabel,
                                'mode_badge' => $modeBadge,
                                'level' => $level,
                                'amount' => $amount,
                                'formatted_amount' => 'ZMW ' . number_format($amount, 2),
                                'duration' => $defaultDuration,
                                'highlight' => $highlight,
                            ];
                        }
                    }
                }
            }
        }

        // 4. If fees is a string with lines
        if (empty($options) && is_string($fees) && trim($fees) !== '') {
            $lines = preg_split('/\R+/', trim($fees)) ?: [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') continue;

                $lowerLine = strtolower($line);
                if (str_contains($lowerLine, 'self') || str_contains($lowerLine, 'paced')) {
                    $rawCat = 'self_paced';
                } elseif (str_contains($lowerLine, 'one') || str_contains($lowerLine, 'private')) {
                    $rawCat = 'one_on_one';
                } else {
                    $rawCat = 'group';
                }
                [$catKey, $modeLabel, $modeBadge, $highlight] = $normalizeCategory($rawCat);

                if (preg_match_all('/(?:^|[\s|;])(' . $levelRegex . ')\s*[:\-]\s*([^()|;]+?)\s*(?:\(([^)]+)\))?(?=\s*(?:' . $levelRegex . ')\s*[:\-]|$|[\s|;])/i', $line, $matches, PREG_SET_ORDER) > 0) {
                    foreach ($matches as $match) {
                        $level = $normalizeLevel((string) ($match[1] ?? ''));
                        $amount = $parseAmount($match[2] ?? 0);
                        $dur = trim((string) ($match[3] ?? $defaultDuration));
                        if ($amount > 0) {
                            $options[] = [
                                'id' => $catKey . '_' . \Illuminate\Support\Str::slug($level, '_'),
                                'category' => $catKey,
                                'mode' => $catKey,
                                'mode_label' => $modeLabel,
                                'mode_badge' => $modeBadge,
                                'level' => $level,
                                'amount' => $amount,
                                'formatted_amount' => 'ZMW ' . number_format($amount, 2),
                                'duration' => $dur ?: null,
                                'highlight' => $highlight,
                            ];
                        }
                    }
                    continue;
                }

                if (preg_match('/(' . $levelRegex . ')\s*[:\-]\s*(?:ZMW|K|USD|\$)?\s*([\d,]+(?:\.\d+)?)/i', $line, $match) === 1) {
                    $level = $normalizeLevel((string) $match[1]);
                    $amount = $parseAmount($match[2]);
                    if ($amount > 0) {
                        $options[] = [
                            'id' => $catKey . '_' . \Illuminate\Support\Str::slug($level, '_'),
                            'category' => $catKey,
                            'mode' => $catKey,
                            'mode_label' => $modeLabel,
                            'mode_badge' => $modeBadge,
                            'level' => $level,
                            'amount' => $amount,
                            'formatted_amount' => 'ZMW ' . number_format($amount, 2),
                            'duration' => $defaultDuration,
                            'highlight' => $highlight,
                        ];
                    }
                }
            }
        }

        // 5. Fallback single flat fee
        if (empty($options)) {
            $defaultFee = $this->getNumericFee();
            if ($defaultFee > 0) {
                $options[] = [
                    'id' => 'group_beginner',
                    'category' => 'group',
                    'mode' => 'group',
                    'mode_label' => 'Standard',
                    'mode_badge' => 'Self Paced',
                    'level' => 'Beginner',
                    'amount' => $defaultFee,
                    'formatted_amount' => 'ZMW ' . number_format($defaultFee, 2),
                    'duration' => $defaultDuration,
                    'highlight' => 'Comprehensive curriculum & hands-on practical training',
                ];
            }
        }

        return $options;
    }

    /**
     * Format the course fees into a concise human-readable summary string.
     */
    public function formatFeesSummary(): string
    {
        $rawFees = $this->fees;
        $parsed = is_string($rawFees) ? json_decode($rawFees, true) : $rawFees;

        if ($this->isFreeCourse()) {
            if (is_array($parsed)) {
                $parts = [];
                $groups = array_is_list($parsed)
                    ? ['' => $parsed]
                    : $parsed;

                foreach ($groups as $category => $entries) {
                    if (! is_array($entries)) {
                        continue;
                    }
                    foreach ($entries as $entry) {
                        if (! is_array($entry)) {
                            continue;
                        }
                        $amountLabel = trim((string) ($entry['amount'] ?? $entry['fee'] ?? ''));
                        $duration = trim((string) ($entry['duration'] ?? ''));
                        $level = trim((string) ($entry['level'] ?? ''));
                        $label = $amountLabel !== '' ? $amountLabel : 'Free';
                        $meta = array_values(array_filter([$level, $duration]));
                        if ($meta !== []) {
                            $label .= ' · '.implode(' · ', $meta);
                        }
                        $parts[] = $label;
                    }
                }

                if ($parts !== []) {
                    return implode(' | ', array_slice(array_values(array_unique($parts)), 0, 3));
                }
            }

            if (is_string($rawFees) && trim($rawFees) !== '' && ! str_starts_with(trim($rawFees), '{') && ! str_starts_with(trim($rawFees), '[')) {
                return trim($rawFees);
            }

            return 'Free';
        }

        $options = $this->getFeeOptions();
        if ($options !== []) {
            $summaries = [];
            foreach (array_slice($options, 0, 3) as $opt) {
                $amount = (float) ($opt['amount'] ?? 0);
                $price = fmod($amount, 1.0) === 0.0
                    ? 'K'.number_format($amount, 0)
                    : 'K'.number_format($amount, 2);
                $meta = array_values(array_filter([
                    $opt['mode_label'] ?? null,
                    $opt['level'] ?? null,
                    $opt['duration'] ?? null,
                ]));
                $summaries[] = $meta !== [] ? "{$price} (".implode(' · ', $meta).')' : $price;
            }

            return implode(' | ', array_values(array_unique($summaries)));
        }

        $numeric = $this->getNumericFee();
        if ($numeric > 0) {
            return fmod($numeric, 1.0) === 0.0
                ? 'K'.number_format($numeric, 0)
                : 'K'.number_format($numeric, 2);
        }

        if (is_string($rawFees) && trim($rawFees) !== '' && ! str_starts_with(trim($rawFees), '{') && ! str_starts_with(trim($rawFees), '[')) {
            return trim($rawFees);
        }

        return 'Flexible / See course details';
    }

    /**
     * Check if course has multiple level and/or mode options.
     */
    public function hasMultipleFeeOptions(): bool
    {
        return count($this->getFeeOptions()) > 1;
    }

    /**
     * Get numeric fee for exact level and mode combination.
     */
    public function isFreeCourse(): bool
    {
        $rawFees = strtolower(trim((string) $this->fees));

        if (
            $rawFees === ''
            || $rawFees === '0'
            || $rawFees === '0.00'
            || $rawFees === '0.0'
            || $rawFees === 'free'
            || preg_match('/^(?:k|zmw|usd|\$)?\s*0+(?:\.0+)?\s*(?:zmw|k|usd)?$/i', $rawFees) === 1
        ) {
            return true;
        }

        if (preg_match('/\bfree\b/i', $rawFees) === 1 && $this->getNumericFee() <= 0) {
            return true;
        }

        return empty($this->getFeeOptions()) && $this->getNumericFee() <= 0;
    }

    public function getNumericFeeForOption(?string $level = null, ?string $mode = null): float
    {
        if ($this->isFreeCourse()) {
            return 0.0;
        }

        $options = $this->getFeeOptions();

        if (empty($options)) {
            $fee = $this->getNumericFee();
            return $fee > 0 ? $fee : 0.0;
        }

        $normMode = $mode ? strtolower(trim(str_replace(['-', ' '], '_', $mode))) : null;
        if ($normMode && in_array($normMode, ['one_on_one', 'one2one', '1_1', 'private'], true)) {
            $normMode = 'one_on_one';
        } elseif ($normMode && in_array($normMode, ['self_paced', 'selfpaced', 'self_study', 'self_learning', 'asynchronous'], true)) {
            $normMode = 'self_paced';
        } elseif ($normMode && in_array($normMode, ['group', 'class'], true)) {
            $normMode = 'group';
        }

        $rawLevel = $level ? trim($level) : null;
        $normLevel = $rawLevel ? strtolower($rawLevel) : null;
        $canonicalLevel = $rawLevel
            ? strtolower(\App\Filament\Resources\Courses\Schemas\CourseForm::normalizeLevel($rawLevel))
            : null;

        $matchesLevel = static function (string $optLevel) use ($normLevel, $canonicalLevel): bool {
            if (! $normLevel) {
                return false;
            }
            $optLower = strtolower(trim($optLevel));
            return $optLower === $normLevel || ($canonicalLevel && $optLower === $canonicalLevel);
        };

        $matchesBaseLevel = static function (string $optLevel) use ($normLevel, $canonicalLevel): bool {
            if (! $normLevel) {
                return false;
            }
            $optLower = strtolower(trim($optLevel));
            $baseOpt = strtolower(trim(explode('(', $optLower)[0]));
            $baseReq = strtolower(trim(explode('(', $canonicalLevel ?: $normLevel)[0]));
            return $baseOpt !== '' && $baseOpt === $baseReq;
        };

        // 1. Exact match on both Mode & Level
        if ($normMode && $normLevel) {
            foreach ($options as $opt) {
                if ($opt['category'] === $normMode && $matchesLevel((string) $opt['level'])) {
                    return (float) $opt['amount'];
                }
            }
        }

        // 2. Exact match on Level across ANY mode (so selecting "Beginner" always returns the Beginner fee even if saved under 1:1 or self-paced)
        if ($normLevel) {
            foreach ($options as $opt) {
                if ($matchesLevel((string) $opt['level'])) {
                    return (float) $opt['amount'];
                }
            }
        }

        // 3. Base-level prefix match (e.g. "Advanced" matching "Advanced (Beginner to Advanced)")
        if ($normLevel) {
            if ($normMode) {
                foreach ($options as $opt) {
                    if ($opt['category'] === $normMode && $matchesBaseLevel((string) $opt['level'])) {
                        return (float) $opt['amount'];
                    }
                }
            }
            foreach ($options as $opt) {
                if ($matchesBaseLevel((string) $opt['level'])) {
                    return (float) $opt['amount'];
                }
            }
        }

        // 4. Match on Mode only (when Level is not specified or doesn't exist on the course)
        if ($normMode) {
            foreach ($options as $opt) {
                if ($opt['category'] === $normMode) {
                    return (float) $opt['amount'];
                }
            }
        }

        // 5. Default to first configured option amount
        return (float) ($options[0]['amount'] ?? $this->getNumericFee());
    }

    public function getNumericFeeForLevel(?string $level = null, ?string $mode = null): float
    {
        return $this->getNumericFeeForOption($level, $mode);
    }

    public function isPayable(?string $level = null, ?string $mode = null): bool
    {
        if ($this->isFreeCourse()) {
            return false;
        }

        return $this->getNumericFeeForOption($level, $mode) > 0 || $this->getNumericFee() > 0;
    }

    public function getLevelFees(): array
    {
        if ($this->isFreeCourse()) {
            return [
                'Beginner' => 0.0,
                'Intermediate' => 0.0,
                'Advanced' => 0.0,
            ];
        }

        $options = $this->getFeeOptions();
        $result = [];

        foreach ($options as $opt) {
            $lvl = (string) ($opt['level'] ?? '');
            $amt = (float) ($opt['amount'] ?? 0);
            if ($lvl !== '' && $amt > 0 && ! isset($result[$lvl])) {
                $result[$lvl] = $amt;
            }
        }

        $defaultFee = ! empty($options[0]['amount'])
            ? (float) $options[0]['amount']
            : $this->getNumericFee();

        foreach (['Beginner', 'Intermediate', 'Advanced'] as $lvl) {
            if (! isset($result[$lvl])) {
                $fee = $this->getNumericFeeForOption($lvl);
                $result[$lvl] = $fee > 0 ? $fee : $defaultFee;
            }
        }

        return $result;
    }

    public function averageRating(): float
    {
        if (array_key_exists('ratings_avg_rating', $this->getAttributes())) {
            return round((float) $this->ratings_avg_rating, 1);
        }

        return round((float) $this->ratings()->avg('rating'), 1);
    }

    public function ratingsCount(): int
    {
        if (array_key_exists('ratings_count', $this->getAttributes())) {
            return (int) $this->ratings_count;
        }

        return (int) $this->ratings()->count();
    }

    public function requiresPaymentApproval(): bool
    {
        $fees = trim((string) $this->fees);

        if ($fees === '') {
            return false;
        }

        if (preg_match_all('/\d+(?:[.,]\d+)?/', $fees, $matches) !== false) {
            foreach ($matches[0] ?? [] as $rawAmount) {
                $normalized = str_replace(',', '', (string) $rawAmount);

                if ((float) $normalized > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    public function claimItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ClaimItem::class);
    }

    public function courseGamificationRule(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CourseGamificationRule::class);
    }

    /**
     * Retrieve a course-specific gamification point or coin rule with fallback.
     */
    public function gamificationRule(string $key, int $default = 0): int
    {
        // 1. Dedicated CourseGamificationRule table
        $hasCustomRuleSet = CourseGamificationRule::query()->where('course_id', $this->id)->where('is_active', true)->exists();
        if ($hasCustomRuleSet) {
            $rule = CourseGamificationRule::getRuleForCourse($this, $key);
            if (! empty($rule['enabled'])) {
                if (str_ends_with($key, '_xp') && isset($rule['xp']) && $rule['xp'] > 0) {
                    return (int) $rule['xp'];
                }
                if (str_ends_with($key, '_coins') && isset($rule['coins']) && $rule['coins'] > 0) {
                    return (int) $rule['coins'];
                }
                if (! empty($rule['xp'])) {
                    return (int) $rule['xp'];
                }
            } elseif (isset($rule['enabled']) && ! $rule['enabled']) {
                return 0;
            }
        }

        // 2. Course JSON settings
        $settings = $this->gamification_settings;
        if (is_array($settings) && isset($settings[$key]) && is_numeric($settings[$key])) {
            return (int) $settings[$key];
        }

        // 3. Fallback check on Global / Default Matrix
        $rule = CourseGamificationRule::getRuleForCourse(null, $key);
        if (! empty($rule['enabled'])) {
            if (str_ends_with($key, '_xp') && isset($rule['xp']) && $rule['xp'] > 0) {
                return (int) $rule['xp'];
            }
            if (str_ends_with($key, '_coins') && isset($rule['coins']) && $rule['coins'] > 0) {
                return (int) $rule['coins'];
            }
            if (! empty($rule['xp'])) {
                return (int) $rule['xp'];
            }
        }

        return $default > 0 ? $default : 0;
    }

    /**
     * Get a distinct, beautiful color palette for a course based on its ID / code / title.
     *
     * @return array{
     *     key: string,
     *     label: string,
     *     hex: string,
     *     dot: string,
     *     dot_ring: string,
     *     pill_bg: string,
     *     badge_bg: string,
     *     card_border: string,
     *     card_bg: string,
     *     accent_text: string,
     *     time_badge: string,
     *     bar: string
     * }
     */
    public static function getColorSchemeFor(?int $courseId = null, string $title = '', string $code = ''): array
    {
        $palettes = [
            [
                'key' => 'purple',
                'label' => 'Purple',
                'hex' => '#7C3AED',
                'dot' => 'bg-[#7C3AED]',
                'dot_ring' => 'ring-purple-400',
                'pill_bg' => 'bg-purple-50 text-[#7C3AED] dark:bg-purple-950/60 dark:text-purple-300 border border-purple-200/80 dark:border-purple-900/60 hover:bg-purple-100 dark:hover:bg-purple-900/50',
                'badge_bg' => 'bg-purple-100 text-purple-700 dark:bg-purple-950/80 dark:text-purple-300 border border-purple-200 dark:border-purple-800',
                'card_border' => 'border-purple-200 dark:border-purple-900/50 hover:border-purple-300 dark:hover:border-purple-700',
                'card_bg' => 'bg-purple-50/40 dark:bg-purple-950/20',
                'accent_text' => 'text-[#7C3AED] dark:text-purple-400',
                'time_badge' => 'bg-purple-50 text-[#7C3AED] dark:bg-purple-950/60 dark:text-purple-300 border border-purple-200 dark:border-purple-900/50',
                'bar' => 'bg-[#7C3AED]',
            ],
            [
                'key' => 'emerald',
                'label' => 'Emerald',
                'hex' => '#059669',
                'dot' => 'bg-emerald-500',
                'dot_ring' => 'ring-emerald-400',
                'pill_bg' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-900/60 hover:bg-emerald-100 dark:hover:bg-emerald-900/50',
                'badge_bg' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/80 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800',
                'card_border' => 'border-emerald-200 dark:border-emerald-900/50 hover:border-emerald-300 dark:hover:border-emerald-700',
                'card_bg' => 'bg-emerald-50/40 dark:bg-emerald-950/20',
                'accent_text' => 'text-emerald-600 dark:text-emerald-400',
                'time_badge' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900/50',
                'bar' => 'bg-emerald-500',
            ],
            [
                'key' => 'blue',
                'label' => 'Blue',
                'hex' => '#2563EB',
                'dot' => 'bg-blue-500',
                'dot_ring' => 'ring-blue-400',
                'pill_bg' => 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200/80 dark:border-blue-900/60 hover:bg-blue-100 dark:hover:bg-blue-900/50',
                'badge_bg' => 'bg-blue-100 text-blue-700 dark:bg-blue-950/80 dark:text-blue-300 border border-blue-200 dark:border-blue-800',
                'card_border' => 'border-blue-200 dark:border-blue-900/50 hover:border-blue-300 dark:hover:border-blue-700',
                'card_bg' => 'bg-blue-50/40 dark:bg-blue-950/20',
                'accent_text' => 'text-blue-600 dark:text-blue-400',
                'time_badge' => 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200 dark:border-blue-900/50',
                'bar' => 'bg-blue-500',
            ],
            [
                'key' => 'amber',
                'label' => 'Amber',
                'hex' => '#D97706',
                'dot' => 'bg-amber-500',
                'dot_ring' => 'ring-amber-400',
                'pill_bg' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200/80 dark:border-amber-900/60 hover:bg-amber-100 dark:hover:bg-amber-900/50',
                'badge_bg' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/80 dark:text-amber-300 border border-amber-200 dark:border-amber-800',
                'card_border' => 'border-amber-200 dark:border-amber-900/50 hover:border-amber-300 dark:hover:border-amber-700',
                'card_bg' => 'bg-amber-50/40 dark:bg-amber-950/20',
                'accent_text' => 'text-amber-600 dark:text-amber-400',
                'time_badge' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200 dark:border-amber-900/50',
                'bar' => 'bg-amber-500',
            ],
            [
                'key' => 'rose',
                'label' => 'Rose',
                'hex' => '#E11D48',
                'dot' => 'bg-rose-500',
                'dot_ring' => 'ring-rose-400',
                'pill_bg' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-200/80 dark:border-rose-900/60 hover:bg-rose-100 dark:hover:bg-rose-900/50',
                'badge_bg' => 'bg-rose-100 text-rose-700 dark:bg-rose-950/80 dark:text-rose-300 border border-rose-200 dark:border-rose-800',
                'card_border' => 'border-rose-200 dark:border-rose-900/50 hover:border-rose-300 dark:hover:border-rose-700',
                'card_bg' => 'bg-rose-50/40 dark:bg-rose-950/20',
                'accent_text' => 'text-rose-600 dark:text-rose-400',
                'time_badge' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-200 dark:border-rose-900/50',
                'bar' => 'bg-rose-500',
            ],
            [
                'key' => 'teal',
                'label' => 'Teal',
                'hex' => '#0D9488',
                'dot' => 'bg-teal-500',
                'dot_ring' => 'ring-teal-400',
                'pill_bg' => 'bg-teal-50 text-teal-700 dark:bg-teal-950/60 dark:text-teal-300 border border-teal-200/80 dark:border-teal-900/60 hover:bg-teal-100 dark:hover:bg-teal-900/50',
                'badge_bg' => 'bg-teal-100 text-teal-700 dark:bg-teal-950/80 dark:text-teal-300 border border-teal-200 dark:border-teal-800',
                'card_border' => 'border-teal-200 dark:border-teal-900/50 hover:border-teal-300 dark:hover:border-teal-700',
                'card_bg' => 'bg-teal-50/40 dark:bg-teal-950/20',
                'accent_text' => 'text-teal-600 dark:text-teal-400',
                'time_badge' => 'bg-teal-50 text-teal-700 dark:bg-teal-950/60 dark:text-teal-300 border border-teal-200 dark:border-teal-900/50',
                'bar' => 'bg-teal-500',
            ],
            [
                'key' => 'cyan',
                'label' => 'Cyan',
                'hex' => '#0891B2',
                'dot' => 'bg-cyan-500',
                'dot_ring' => 'ring-cyan-400',
                'pill_bg' => 'bg-cyan-50 text-cyan-700 dark:bg-cyan-950/60 dark:text-cyan-300 border border-cyan-200/80 dark:border-cyan-900/60 hover:bg-cyan-100 dark:hover:bg-cyan-900/50',
                'badge_bg' => 'bg-cyan-100 text-cyan-700 dark:bg-cyan-950/80 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-800',
                'card_border' => 'border-cyan-200 dark:border-cyan-900/50 hover:border-cyan-300 dark:hover:border-cyan-700',
                'card_bg' => 'bg-cyan-50/40 dark:bg-cyan-950/20',
                'accent_text' => 'text-cyan-600 dark:text-cyan-400',
                'time_badge' => 'bg-cyan-50 text-cyan-700 dark:bg-cyan-950/60 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-900/50',
                'bar' => 'bg-cyan-500',
            ],
            [
                'key' => 'pink',
                'label' => 'Pink',
                'hex' => '#DB2777',
                'dot' => 'bg-pink-500',
                'dot_ring' => 'ring-pink-400',
                'pill_bg' => 'bg-pink-50 text-pink-700 dark:bg-pink-950/60 dark:text-pink-300 border border-pink-200/80 dark:border-pink-900/60 hover:bg-pink-100 dark:hover:bg-pink-900/50',
                'badge_bg' => 'bg-pink-100 text-pink-700 dark:bg-pink-950/80 dark:text-pink-300 border border-pink-200 dark:border-pink-800',
                'card_border' => 'border-pink-200 dark:border-pink-900/50 hover:border-pink-300 dark:hover:border-pink-700',
                'card_bg' => 'bg-pink-50/40 dark:bg-pink-950/20',
                'accent_text' => 'text-pink-600 dark:text-pink-400',
                'time_badge' => 'bg-pink-50 text-pink-700 dark:bg-pink-950/60 dark:text-pink-300 border border-pink-200 dark:border-pink-900/50',
                'bar' => 'bg-pink-500',
            ],
            [
                'key' => 'indigo',
                'label' => 'Indigo',
                'hex' => '#4F46E5',
                'dot' => 'bg-indigo-500',
                'dot_ring' => 'ring-indigo-400',
                'pill_bg' => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300 border border-indigo-200/80 dark:border-indigo-900/60 hover:bg-indigo-100 dark:hover:bg-indigo-900/50',
                'badge_bg' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950/80 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800',
                'card_border' => 'border-indigo-200 dark:border-indigo-900/50 hover:border-indigo-300 dark:hover:border-indigo-700',
                'card_bg' => 'bg-indigo-50/40 dark:bg-indigo-950/20',
                'accent_text' => 'text-indigo-600 dark:text-indigo-400',
                'time_badge' => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-900/50',
                'bar' => 'bg-indigo-500',
            ],
            [
                'key' => 'orange',
                'label' => 'Orange',
                'hex' => '#EA580C',
                'dot' => 'bg-orange-500',
                'dot_ring' => 'ring-orange-400',
                'pill_bg' => 'bg-orange-50 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300 border border-orange-200/80 dark:border-orange-900/60 hover:bg-orange-100 dark:hover:bg-orange-900/50',
                'badge_bg' => 'bg-orange-100 text-orange-700 dark:bg-orange-950/80 dark:text-orange-300 border border-orange-200 dark:border-orange-800',
                'card_border' => 'border-orange-200 dark:border-orange-900/50 hover:border-orange-300 dark:hover:border-orange-700',
                'card_bg' => 'bg-orange-50/40 dark:bg-orange-950/20',
                'accent_text' => 'text-orange-600 dark:text-orange-400',
                'time_badge' => 'bg-orange-50 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300 border border-orange-200 dark:border-orange-900/50',
                'bar' => 'bg-orange-500',
            ],
        ];

        $seed = $courseId ?? (crc32($code ?: $title) & 0x7FFFFFFF);
        $index = abs((int) $seed) % count($palettes);

        return $palettes[$index];
    }

    public function getColorScheme(): array
    {
        return static::getColorSchemeFor($this->id, (string) ($this->title ?? ''), (string) ($this->code ?? ''));
    }

    /**
     * Get the resolved URL for the uploaded course image, or a themed fallback.
     */
    public function getCourseImageUrlAttribute(): string
    {
        if (! empty($this->image_path)) {
            $url = \App\Support\PublicDiskPath::url($this->image_path);
            if ($url) {
                return $url;
            }
        }

        $courseImages = [
            'images/courses/computer.png',
            'images/courses/office.png',
            'images/courses/design.png',
            'images/courses/data.png',
            'images/courses/media_ai.png',
        ];

        $courseImageKeywords = [
            'images/courses/office.png' => ['office', 'excel', 'word', 'powerpoint'],
            'images/courses/design.png' => ['design', 'graphics', 'ui', 'ux', 'canva', 'photoshop'],
            'images/courses/data.png' => ['data', 'analytics', 'analysis', 'sql', 'power bi', 'tableau'],
            'images/courses/media_ai.png' => ['social', 'media', 'marketing', 'content', 'ai'],
            'images/courses/computer.png' => ['computer', 'digital', 'ict', 'literacy', 'fundamentals'],
        ];

        $searchText = strtolower(trim((string) ($this->title.' '.$this->code)));

        foreach ($courseImageKeywords as $imagePath => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($searchText, $keyword)) {
                    return asset($imagePath);
                }
            }
        }

        $seed = $this->id ?? (crc32($this->code ?: $this->title) & 0x7FFFFFFF);
        $fallback = $courseImages[abs((int) $seed) % count($courseImages)];

        return asset($fallback);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! empty($this->image_path)) {
            return \App\Support\PublicDiskPath::url($this->image_path);
        }

        return null;
    }

    /**
     * Resolve a dynamic catalog badge for course cards based on enrollment status,
     * student count, creation recency, ratings, and delivery mode.
     *
     * @return array{label: string, classes: string, icon: ?string}
     */
    public function getCatalogBadge(?int $maxOpenStudents = null, ?int $newestCourseId = null): array
    {
        if ($this->is_open_enrollment === false) {
            return [
                'label' => 'EXCLUSIVE',
                'classes' => 'bg-slate-900/95 text-amber-300 border-amber-400/40',
                'icon' => 'fa-solid fa-crown',
            ];
        }

        $studentsCount = (int) ($this->enrollments_count ?? 0);
        if ($studentsCount === 0) {
            $studentsCount = (int) ($this->selected_participants_count ?? 0);
        }

        $avgRating = (float) ($this->average_rating ?? ($this->ratings_avg_rating ?? 0));
        $ratingCount = (int) ($this->review_count ?? ($this->ratings_count ?? 0));

        if ($studentsCount > 0 && $maxOpenStudents !== null && $maxOpenStudents > 0 && $studentsCount >= $maxOpenStudents) {
            return [
                'label' => 'BEST SELLER',
                'classes' => 'bg-yellow-400 text-[#0a2d27] border-yellow-500/20',
                'icon' => 'fa-solid fa-trophy',
            ];
        }

        if (($newestCourseId !== null && (int) $this->id === $newestCourseId) || ($this->created_at && $this->created_at->gt(now()->subDays(14)) && $studentsCount === 0)) {
            return [
                'label' => 'NEW COURSE',
                'classes' => 'bg-emerald-500 text-white border-emerald-400/30',
                'icon' => 'fa-solid fa-wand-magic-sparkles',
            ];
        }

        if ($avgRating >= 4.5 && $ratingCount >= 1) {
            return [
                'label' => 'TOP RATED',
                'classes' => 'bg-amber-400 text-slate-950 border-amber-500/30',
                'icon' => 'fa-solid fa-star',
            ];
        }

        if ($studentsCount >= 5) {
            return [
                'label' => 'POPULAR',
                'classes' => 'bg-indigo-600 text-white border-indigo-400/30',
                'icon' => 'fa-solid fa-fire',
            ];
        }

        if ($studentsCount > 0) {
            return [
                'label' => 'TRENDING',
                'classes' => 'bg-purple-600 text-white border-purple-400/30',
                'icon' => 'fa-solid fa-arrow-trend-up',
            ];
        }

        if ((bool) $this->is_for_kids) {
            return [
                'label' => 'KIDS TRACK',
                'classes' => 'bg-pink-500 text-white border-pink-400/30',
                'icon' => 'fa-solid fa-child-reaching',
            ];
        }

        if ($this->isOngoing()) {
            return [
                'label' => 'COHORT INTAKE',
                'classes' => 'bg-teal-600 text-white border-teal-400/30',
                'icon' => 'fa-solid fa-users-rectangle',
            ];
        }

        return [
            'label' => 'OPEN ENROLLMENT',
            'classes' => 'bg-sky-500 text-white border-sky-400/30',
            'icon' => 'fa-solid fa-bolt',
        ];
    }

    /**
     * Parse and structure course requirements into categorized sections
     * (e.g. Hardware, Knowledge, Software, Connectivity & Environment, or custom headings).
     *
     * @return array<int, array{
     *     category: string,
     *     subtitle: string,
     *     icon: string,
     *     card_classes: string,
     *     icon_classes: string,
     *     badge_classes: string,
     *     check_classes: string,
     *     items: array<int, string>
     * }>
     */
    public function getStructuredRequirements(): array
    {
        $sections = static::parseRequirementsSections($this->requirements);
        $structured = [];

        foreach ($sections as $section) {
            $category = trim((string) ($section['category'] ?? 'General Prerequisites'));
            $items = array_values(array_filter(array_map(
                static fn (mixed $item): string => trim((string) preg_replace('/^(?:[-*•]+|\d+[.)])\s*/u', '', trim((string) $item))),
                is_array($section['items'] ?? null) ? $section['items'] : (preg_split('/\R+/u', (string) ($section['items'] ?? '')) ?: [])
            )));

            if ($items === []) {
                continue;
            }

            $meta = static::resolveRequirementCategoryMeta($category);

            $structured[] = [
                'category' => $meta['title'],
                'subtitle' => $meta['subtitle'],
                'icon' => $meta['icon'],
                'card_classes' => $meta['card_classes'],
                'icon_classes' => $meta['icon_classes'],
                'badge_classes' => $meta['badge_classes'],
                'check_classes' => $meta['check_classes'],
                'items' => $items,
            ];
        }

        return $structured;
    }

    /**
     * Parse raw requirements (JSON, headed text blocks, or flat lines) into
     * normalized `[ ['category' => string, 'items' => array<int, string>], ... ]`.
     *
     * @return array<int, array{category: string, items: array<int, string>}>
     */
    public static function parseRequirementsSections(mixed $raw): array
    {
        if ($raw === null) {
            return [];
        }

        $cleanItem = static fn (string $line): string => trim((string) preg_replace('/^(?:[-*•]+|\d+[.)])\s*/u', '', trim($line)));

        if (is_array($raw)) {
            $decoded = $raw;
        } elseif (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return [];
            }

            $decoded = null;
            if ((str_starts_with($trimmed, '[') && str_ends_with($trimmed, ']')) || (str_starts_with($trimmed, '{') && str_ends_with($trimmed, '}'))) {
                $json = json_decode($trimmed, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
                    $decoded = $json;
                }
            }
        } else {
            return [];
        }

        if (is_array($decoded)) {
            $grouped = [];

            if (! array_is_list($decoded)) {
                foreach ($decoded as $key => $val) {
                    $cat = static::normalizeRequirementCategoryName((string) $key);
                    $lines = is_array($val) ? $val : (preg_split('/\R+/u', (string) $val) ?: []);
                    foreach ($lines as $line) {
                        if (is_array($line)) {
                            $subCat = static::normalizeRequirementCategoryName((string) ($line['category'] ?? $cat));
                            $subItems = is_array($line['items'] ?? null)
                                ? $line['items']
                                : (preg_split('/\R+/u', (string) ($line['items'] ?? $line['item'] ?? '')) ?: []);
                            foreach ($subItems as $si) {
                                $cleaned = $cleanItem((string) $si);
                                if ($cleaned !== '') {
                                    $grouped[$subCat][] = $cleaned;
                                }
                            }
                            continue;
                        }
                        $cleaned = $cleanItem((string) $line);
                        if ($cleaned !== '') {
                            $grouped[$cat][] = $cleaned;
                        }
                    }
                }
            } else {
                $flatStrings = [];
                foreach ($decoded as $entry) {
                    if (is_array($entry)) {
                        $rawCat = trim((string) ($entry['category'] ?? ''));
                        if (strtolower($rawCat) === 'other' && ! empty($entry['custom_category'])) {
                            $rawCat = trim((string) $entry['custom_category']);
                        }
                        $cat = static::normalizeRequirementCategoryName($rawCat !== '' ? $rawCat : 'Knowledge');
                        $rawItems = $entry['items'] ?? $entry['details'] ?? $entry['requirements'] ?? [];
                        $lines = is_array($rawItems) ? $rawItems : (preg_split('/\R+/u', (string) $rawItems) ?: []);
                        foreach ($lines as $line) {
                            $cleaned = $cleanItem((string) $line);
                            if ($cleaned !== '') {
                                $grouped[$cat][] = $cleaned;
                            }
                        }
                    } elseif (is_string($entry) && trim($entry) !== '') {
                        $flatStrings[] = trim($entry);
                    }
                }

                if ($flatStrings !== [] && $grouped === []) {
                    return static::parseRequirementsSections(implode("\n", $flatStrings));
                }
            }

            $result = [];
            foreach ($grouped as $cat => $items) {
                $uniqueItems = array_values(array_unique(array_filter($items, static fn (string $i): bool => $i !== '')));
                if ($uniqueItems !== []) {
                    $result[] = [
                        'category' => $cat,
                        'items' => $uniqueItems,
                    ];
                }
            }

            return $result;
        }

        // Plain-text parsing: check for explicit section headers or "Heading: item" lines
        $lines = preg_split('/\R+/u', trim((string) $raw)) ?: [];
        $explicitGroups = [];
        $currentHeading = null;
        $unheadedLines = [];

        $knownHeadingPattern = '/^(?:#+\s*|\*\*)?(Hardware(?:\s*&\s*Equipment|\s*Requirements|\s*Specs)?|Software(?:\s*&\s*Tools|\s*Installations|\s*Requirements)?|Knowledge(?:\s*&\s*Prerequisites|\s*Prerequisites)?|Prerequisites?|Installations?|Tools(?:\s*&\s*Software)?|Equipment|Connectivity(?:\s*&\s*Environment)?|Internet(?:\s*&\s*Connectivity)?|Environment|Materials(?:\s*&\s*Accounts)?|Accounts?)(?:\*\*)?\s*(?:[:\-]\s*(.*))?$/iu';

        foreach ($lines as $rawLine) {
            $line = trim((string) $rawLine);
            if ($line === '') {
                continue;
            }

            // Check "[Heading]" or "### Heading" or "Heading:" with empty remainder
            if (preg_match('/^(?:\[([^\]]+)\]|#+\s*(.+?)|([A-Za-z][A-Za-z0-9\s&\/\-]{1,38}):)$/', $line, $hMatch) === 1) {
                $headingCandidate = trim((string) ($hMatch[1] ?: ($hMatch[2] ?: $hMatch[3])));
                $currentHeading = static::normalizeRequirementCategoryName($headingCandidate);
                if (! isset($explicitGroups[$currentHeading])) {
                    $explicitGroups[$currentHeading] = [];
                }
                continue;
            }

            // Check "KnownHeading: item1; item2"
            if (preg_match($knownHeadingPattern, $line, $kMatch) === 1) {
                $headingCandidate = static::normalizeRequirementCategoryName((string) $kMatch[1]);
                $remainder = trim((string) ($kMatch[2] ?? ''));
                $currentHeading = $headingCandidate;
                if ($remainder !== '') {
                    foreach (preg_split('/\s*[;|]\s*/u', $remainder) ?: [$remainder] as $part) {
                        $cleaned = $cleanItem($part);
                        if ($cleaned !== '') {
                            $explicitGroups[$currentHeading][] = $cleaned;
                        }
                    }
                }
                continue;
            }

            $cleaned = $cleanItem($line);
            if ($cleaned === '') {
                continue;
            }

            if ($currentHeading !== null) {
                $explicitGroups[$currentHeading][] = $cleaned;
            } else {
                $unheadedLines[] = $cleaned;
            }
        }

        // Auto-classify any unheaded lines into Hardware, Knowledge, Software, Connectivity & Environment
        if ($unheadedLines !== []) {
            foreach ($unheadedLines as $line) {
                $guessed = static::guessRequirementCategory($line);
                $explicitGroups[$guessed][] = $line;
            }
        }

        // Sort standard categories first (Hardware -> Knowledge -> Software -> Connectivity & Environment -> others)
        $preferredOrder = ['Hardware', 'Knowledge', 'Software', 'Connectivity & Environment', 'Materials & Accounts'];
        uksort($explicitGroups, static function (string $a, string $b) use ($preferredOrder): int {
            $posA = array_search($a, $preferredOrder, true);
            $posB = array_search($b, $preferredOrder, true);
            $rankA = $posA === false ? 999 : $posA;
            $rankB = $posB === false ? 999 : $posB;

            return $rankA <=> $rankB;
        });

        $result = [];
        foreach ($explicitGroups as $cat => $items) {
            $uniqueItems = array_values(array_unique(array_filter($items, static fn (string $i): bool => $i !== '')));
            if ($uniqueItems !== []) {
                $result[] = [
                    'category' => $cat,
                    'items' => $uniqueItems,
                ];
            }
        }

        return $result;
    }

    public static function normalizeRequirementCategoryName(string $rawCategory): string
    {
        $clean = trim((string) preg_replace('/^[\s#*\[(\-]+|[\s#*\]):\-]+$/u', '', $rawCategory));
        $lower = strtolower($clean);

        if ($lower === '' || in_array($lower, ['knowledge', 'prerequisite', 'prerequisites', 'prior knowledge', 'background', 'skills', 'knowledge & prerequisites'], true)) {
            return 'Knowledge';
        }

        if (in_array($lower, ['hardware', 'hardward', 'device', 'devices', 'equipment', 'computer', 'system requirements', 'hardware & equipment', 'hardware requirements', 'specs', 'specifications'], true)) {
            return 'Hardware';
        }

        if (in_array($lower, ['software', 'installation', 'installations', 'tools', 'tools & software', 'software & tools', 'software & installations', 'software installations', 'applications', 'apps'], true)) {
            return 'Software';
        }

        if (in_array($lower, ['connectivity', 'internet', 'network', 'environment', 'workspace', 'connectivity & environment', 'internet & connectivity'], true)) {
            return 'Connectivity & Environment';
        }

        if (in_array($lower, ['materials', 'accounts', 'materials & accounts', 'resources', 'datasets'], true)) {
            return 'Materials & Accounts';
        }

        return ucwords($clean);
    }

    public static function guessRequirementCategory(string $line): string
    {
        $lower = strtolower($line);

        // Knowledge / Prerequisite checks first for phrases like "basic computer literacy" or "no prior experience"
        if (preg_match('/\b(literacy|understanding|familiar|familiarity|knowledge|prerequisite|experience|beginner|willingness|passion|motivation|interest|logic|mathematics|math|algebra|statistics|english|proficiency|fundamentals|concepts|mindset|dedication|commitment|hours?\s+per\s+week|hours?\/week)\b/i', $lower) === 1) {
            return 'Knowledge';
        }

        // Connectivity & Environment checks
        if (preg_match('/\b(internet|wi-?fi|broadband|network\s+connection|stable\s+connection|data\s+bundle|quiet\s+place|workspace)\b/i', $lower) === 1) {
            return 'Connectivity & Environment';
        }

        // Software & Installations checks
        if (preg_match('/\b(install|installed|installation|python|vs\s*code|visual\s+studio|pycharm|intellij|code\s+editor|text\s+editor|ide|git|github|docker|postman|node\.?js|npm|composer|php|mysql|postgresql|sqlite|mongodb|anaconda|jupyter|flutter|android\s+studio|xcode|figma|canva|photoshop|illustrator|excel|word|powerpoint|microsoft\s+office|google\s+sheets|power\s+bi|tableau|browser|chrome|firefox|zoom|google\s+meet|teams|terminal|sdk|jdk|package|software)\b/i', $lower) === 1) {
            return 'Software';
        }

        // Hardware checks
        if (preg_match('/\b(laptop|desktop|pc|macbook|computer|ram|gb\b|tb\b|ssd|hdd|disk\s+space|storage|processor|cpu|gpu|core\s+i[3579]|ryzen|webcam|camera|microphone|mic\b|headset|headphones|earphones|monitor|screen|smartphone|tablet|mouse|keyboard|hardware)\b/i', $lower) === 1) {
            return 'Hardware';
        }

        return 'Knowledge';
    }

    /**
     * @return array{
     *     title: string,
     *     subtitle: string,
     *     icon: string,
     *     card_classes: string,
     *     icon_classes: string,
     *     badge_classes: string,
     *     check_classes: string
     * }
     */
    public static function resolveRequirementCategoryMeta(string $category): array
    {
        $normalized = static::normalizeRequirementCategoryName($category);

        return match ($normalized) {
            'Hardware' => [
                'title' => 'Hardware',
                'subtitle' => 'Hardware & Device Requirements',
                'icon' => 'fa-solid fa-laptop',
                'card_classes' => 'border-amber-200/80 bg-amber-50/35',
                'icon_classes' => 'bg-amber-100 text-amber-700 border border-amber-200/80',
                'badge_classes' => 'bg-amber-100/80 text-amber-800 border-amber-200',
                'check_classes' => 'bg-amber-100 text-amber-700',
            ],
            'Knowledge' => [
                'title' => 'Knowledge',
                'subtitle' => 'Prerequisites & Prior Knowledge',
                'icon' => 'fa-solid fa-brain',
                'card_classes' => 'border-teal-200/80 bg-teal-50/35',
                'icon_classes' => 'bg-teal-100 text-teal-700 border border-teal-200/80',
                'badge_classes' => 'bg-teal-100/80 text-teal-800 border-teal-200',
                'check_classes' => 'bg-teal-100 text-teal-700',
            ],
            'Software' => [
                'title' => 'Software',
                'subtitle' => 'Required Software & Installations',
                'icon' => 'fa-solid fa-cubes',
                'card_classes' => 'border-indigo-200/80 bg-indigo-50/35',
                'icon_classes' => 'bg-indigo-100 text-indigo-700 border border-indigo-200/80',
                'badge_classes' => 'bg-indigo-100/80 text-indigo-800 border-indigo-200',
                'check_classes' => 'bg-indigo-100 text-indigo-700',
            ],
            'Connectivity & Environment' => [
                'title' => 'Connectivity & Environment',
                'subtitle' => 'Internet & Study Environment',
                'icon' => 'fa-solid fa-wifi',
                'card_classes' => 'border-emerald-200/80 bg-emerald-50/35',
                'icon_classes' => 'bg-emerald-100 text-emerald-700 border border-emerald-200/80',
                'badge_classes' => 'bg-emerald-100/80 text-emerald-800 border-emerald-200',
                'check_classes' => 'bg-emerald-100 text-emerald-700',
            ],
            'Materials & Accounts' => [
                'title' => 'Materials & Accounts',
                'subtitle' => 'Accounts, Datasets & Resources',
                'icon' => 'fa-solid fa-folder-open',
                'card_classes' => 'border-cyan-200/80 bg-cyan-50/35',
                'icon_classes' => 'bg-cyan-100 text-cyan-700 border border-cyan-200/80',
                'badge_classes' => 'bg-cyan-100/80 text-cyan-800 border-cyan-200',
                'check_classes' => 'bg-cyan-100 text-cyan-700',
            ],
            default => [
                'title' => $normalized,
                'subtitle' => 'Additional Course Requirements',
                'icon' => 'fa-solid fa-layer-group',
                'card_classes' => 'border-slate-200/90 bg-slate-50/60',
                'icon_classes' => 'bg-slate-200/80 text-slate-700 border border-slate-300/80',
                'badge_classes' => 'bg-slate-100 text-slate-700 border-slate-200',
                'check_classes' => 'bg-teal-100 text-teal-700',
            ],
        };
    }
}


