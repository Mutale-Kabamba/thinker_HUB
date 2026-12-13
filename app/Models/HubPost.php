<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class HubPost extends Model
{
    use HasFactory;

    protected $table = 'hub_posts';

    protected $fillable = [
        'title',
        'slug',
        'type',
        'category',
        'excerpt',
        'content',
        'code_snippet',
        'pro_tip',
        'extra',
        'youtube_url',
        'video_id',
        'opportunity_link',
        'opportunity_deadline',
        'is_published',
        'shares_count',
        'author_id',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'shares_count' => 'integer',
        'opportunity_deadline' => 'date',
        'extra' => 'array',
    ];

    public const TYPES = [
        'tip_trick' => 'Tip & Trick',
        'blog' => 'Short Blog',
        'opportunity' => 'Opportunity',
        'video' => 'Video',
    ];

    public const DEFAULT_CATEGORIES = [
        'Programming',
        'Career',
        'Design',
        'Technology',
        'Personal Growth',
        'Scholarships',
        'General',
    ];

    public const OPPORTUNITY_SUBTYPES = [
        'Job' => 'Job Opening',
        'Internship' => 'Internship',
        'Graduate Program' => 'Graduate Program',
        'Fellowship' => 'Fellowship',
        'Scholarship' => 'Scholarship / Bursary',
        'Grant' => 'Grant / Funding',
        'Event' => 'Hackathon / Event',
        'Consultancy' => 'Consultancy / Contract',
    ];

    public const WORK_MODES = [
        'On-site' => 'On-site',
        'Hybrid' => 'Hybrid',
        'Remote' => 'Remote',
    ];

    public const APPLICATION_MODES = [
        'platform_form' => 'Collect Applications & Documents Here (Custom Form)',
        'email' => 'Email Submission & Document Checklist',
        'external_link' => 'External Website / ATS Link',
    ];

    public const DOCUMENT_TYPE_RULES = [
        'pdf' => ['label' => 'PDF (.pdf)', 'mimes' => ['pdf'], 'accept' => '.pdf'],
        'pdf_doc' => ['label' => 'PDF or Word (.pdf, .doc, .docx)', 'mimes' => ['pdf', 'doc', 'docx'], 'accept' => '.pdf,.doc,.docx'],
        'image' => ['label' => 'Image (.png, .jpg, .jpeg, .webp)', 'mimes' => ['png', 'jpg', 'jpeg', 'webp'], 'accept' => '.png,.jpg,.jpeg,.webp'],
        'any_archive' => ['label' => 'PDF, Office, Image, or ZIP', 'mimes' => ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg', 'zip'], 'accept' => '.pdf,.doc,.docx,.png,.jpg,.jpeg,.zip'],
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::saving(function (HubPost $post): void {
            // Always store a clean, URL-safe slug. Free text (spaces, commas, trailing dots)
            // breaks shared links: chat apps cut URLs at spaces and drop trailing punctuation.
            if (empty($post->slug)) {
                $post->slug = static::generateUniqueSlug($post->title, $post->id);
            } elseif ($post->slug !== Str::slug($post->slug) || static::slugTaken($post->slug, $post->id)) {
                $post->slug = static::generateUniqueSlug($post->slug, $post->id);
            }

            if (! empty($post->youtube_url)) {
                $post->video_id = static::extractYoutubeId($post->youtube_url);
            } else {
                $post->video_id = null;
            }
        });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function comments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(ResourceComment::class, 'commentable');
    }

    public function media(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function reactions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(HubPostReaction::class, 'hub_post_id');
    }

    public function ratings(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(HubPostRating::class, 'hub_post_id');
    }

    public function applications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(HubOpportunityApplication::class, 'hub_post_id');
    }

    public function effectiveApplicationMode(): string
    {
        $extra = is_array($this->extra) ? $this->extra : [];
        $mode = (string) ($extra['application_mode'] ?? '');

        if (array_key_exists($mode, static::APPLICATION_MODES)) {
            return $mode;
        }

        if (filled($extra['application_email'] ?? null)) {
            return 'email';
        }

        if (filled($this->opportunity_link)) {
            return 'external_link';
        }

        return 'platform_form';
    }

    public function isOpportunityExpired(): bool
    {
        return $this->opportunity_deadline !== null
            && $this->opportunity_deadline->isPast()
            && ! $this->opportunity_deadline->isToday();
    }

    /**
     * @return array<int, array{key: string, label: string, type: string, options: array<int, string>, placeholder: string, required: bool}>
     */
    public function normalizedFormFields(): array
    {
        $extra = is_array($this->extra) ? $this->extra : [];
        $rawFields = is_array($extra['form_fields'] ?? null) ? $extra['form_fields'] : [];
        $fields = [];
        $usedKeys = [];

        foreach ($rawFields as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = trim((string) ($item['label'] ?? ''));
            if ($label === '') {
                continue;
            }

            $baseKey = Str::snake(Str::slug($label, '_')) ?: ('field_' . $index);
            $key = $baseKey;
            $suffix = 2;
            while (isset($usedKeys[$key])) {
                $key = $baseKey . '_' . $suffix++;
            }
            $usedKeys[$key] = true;

            $type = (string) ($item['type'] ?? 'text');
            if (! in_array($type, ['text', 'email', 'phone', 'url', 'number', 'textarea', 'select', 'checkbox'], true)) {
                $type = 'text';
            }

            $rawOptions = (string) ($item['options'] ?? '');
            $options = array_values(array_filter(array_map('trim', explode(',', $rawOptions)), fn ($v) => $v !== ''));

            $fields[] = [
                'key' => $key,
                'label' => $label,
                'type' => $type,
                'options' => $options,
                'placeholder' => trim((string) ($item['placeholder'] ?? '')),
                'required' => (bool) ($item['required'] ?? false),
            ];
        }

        return $fields;
    }

    /**
     * @return array<int, array{key: string, label: string, accepted_types: string, accept: string, mimes: array<int, string>, types_label: string, max_size_mb: int, required: bool}>
     */
    public function normalizedDocumentRequests(): array
    {
        $extra = is_array($this->extra) ? $this->extra : [];
        $rawDocs = is_array($extra['document_requests'] ?? null) ? $extra['document_requests'] : [];
        $docs = [];
        $usedKeys = [];

        foreach ($rawDocs as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = trim((string) ($item['label'] ?? ''));
            if ($label === '') {
                continue;
            }

            $baseKey = Str::snake(Str::slug($label, '_')) ?: ('doc_' . $index);
            $key = $baseKey;
            $suffix = 2;
            while (isset($usedKeys[$key])) {
                $key = $baseKey . '_' . $suffix++;
            }
            $usedKeys[$key] = true;

            $ruleKey = (string) ($item['accepted_types'] ?? 'pdf_doc');
            if (! array_key_exists($ruleKey, static::DOCUMENT_TYPE_RULES)) {
                $ruleKey = 'pdf_doc';
            }
            $rule = static::DOCUMENT_TYPE_RULES[$ruleKey];
            $maxMb = max(1, min(20, (int) ($item['max_size_mb'] ?? 5)));

            $docs[] = [
                'key' => $key,
                'label' => $label,
                'accepted_types' => $ruleKey,
                'accept' => $rule['accept'],
                'mimes' => $rule['mimes'],
                'types_label' => $rule['label'],
                'max_size_mb' => $maxMb,
                'required' => (bool) ($item['required'] ?? false),
            ];
        }

        return $docs;
    }

    public static function extractYoutubeId(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        $pattern = '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/|youtube\.com\/shorts\/)([a-zA-Z0-9_-]{11})/';
        if (preg_match($pattern, $url, $matches)) {
            return $matches[1];
        }

        return null;
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($title);
        if (empty($baseSlug)) {
            $baseSlug = 'post';
        }

        $baseSlug = Str::limit($baseSlug, 180, '');
        $baseSlug = rtrim($baseSlug, '-') ?: 'post';

        $slug = $baseSlug;
        $count = 1;

        while (static::slugTaken($slug, $ignoreId)) {
            $slug = "{$baseSlug}-{$count}";
            $count++;
        }

        return $slug;
    }

    public static function slugTaken(string $slug, ?int $ignoreId = null): bool
    {
        return static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function getReadingTimeAttribute(): int
    {
        $text = strip_tags(($this->excerpt ?? '').' '.($this->content ?? ''));
        $wordCount = str_word_count($text);
        $minutes = (int) ceil($wordCount / 200);

        return max(1, $minutes);
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        $extra = is_array($this->extra) ? $this->extra : [];
        $extraCover = $extra['cover_image'] ?? null;

        if (is_string($extraCover) && trim($extraCover) !== '') {
            if (Str::startsWith($extraCover, ['http://', 'https://', '/'])) {
                return $extraCover;
            }

            return \App\Support\PublicDiskPath::url($extraCover);
        }

        if (! $this->relationLoaded('media')) {
            $this->load('media');
        }

        $imageMedia = $this->media->first(fn (Media $m) => $m->is_image);

        if ($imageMedia) {
            return \App\Support\PublicDiskPath::url($imageMedia->path);
        }

        if (! empty($this->video_id)) {
            return "https://img.youtube.com/vi/{$this->video_id}/hqdefault.jpg";
        }

        if (! empty($this->content) && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', (string) $this->content, $matches)) {
            $src = trim($matches[1]);
            if (Str::startsWith($src, ['http://', 'https://', '/'])) {
                return $src;
            }
        }

        return null;
    }

    /**
     * Resolve the image displayed at the top of public resource cards,
     * preferring an uploaded/embedded cover image and falling back to
     * curated topic artwork matched by resource type and keywords.
     */
    public function getCardImageUrlAttribute(): string
    {
        if ($this->cover_image_url) {
            return $this->cover_image_url;
        }

        $extra = is_array($this->extra) ? $this->extra : [];
        $searchText = strtolower(trim(implode(' ', array_filter([
            (string) $this->title,
            (string) $this->category,
            (string) ($extra['provider'] ?? ''),
            (string) ($extra['opportunity_type'] ?? ''),
        ]))));

        $keywordAssets = [
            'images/hero/data.png' => ['data', 'analytics', 'sql', 'database', 'python', 'machine learning', 'algorithm', 'backend', 'api'],
            'images/hero/design.png' => ['design', 'ui', 'ux', 'figma', 'frontend', 'css', 'tailwind', 'creative', 'portfolio'],
            'images/hero/media_ai.png' => ['ai', 'llm', 'prompt', 'marketing', 'content', 'media', 'cloud', 'devops', 'video'],
            'images/hero/office.png' => ['office', 'career', 'job', 'intern', 'fellowship', 'scholarship', 'grant', 'business', 'finance', 'management'],
            'images/courses/computer.png' => ['laravel', 'php', 'code', 'software', 'programming', 'web', 'engineering', 'developer', 'tech'],
            'images/hero/student_mentor_3d.jpg' => ['mentor', 'interview', 'growth', 'guide', 'resume', 'cv', 'graduate'],
        ];

        foreach ($keywordAssets as $assetPath => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($searchText, $keyword)) {
                    return asset($assetPath);
                }
            }
        }

        $typePools = [
            'blog' => [
                'images/hero/media_ai.png',
                'images/hero/design.png',
                'images/hero/student_mentor_3d.jpg',
            ],
            'tip_trick' => [
                'images/courses/computer.png',
                'images/hero/data.png',
                'images/courses/design.png',
            ],
            'opportunity' => [
                'images/hero/office.png',
                'images/hero/student_mentor_3d.jpg',
                'images/courses/office.png',
            ],
            'video' => [
                'images/hero/media_ai.png',
                'images/courses/computer.png',
                'images/courses/data.png',
            ],
        ];

        $pool = $typePools[$this->type] ?? [
            'images/courses/computer.png',
            'images/courses/data.png',
            'images/courses/design.png',
            'images/courses/office.png',
        ];

        $seed = $this->id ?? (crc32(($this->slug ?: $this->title) . ':' . $this->type) & 0x7FFFFFFF);

        return asset($pool[abs((int) $seed) % count($pool)]);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeType(Builder $query, ?string $type): Builder
    {
        if (empty($type) || $type === 'all') {
            return $query;
        }

        return $query->where('type', $type);
    }

    public function scopeCategory(Builder $query, ?string $category): Builder
    {
        if (empty($category) || $category === 'all') {
            return $query;
        }

        return $query->where('category', $category);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (empty($term)) {
            return $query;
        }

        $term = '%'.mb_strtolower(trim($term)).'%';

        return $query->where(function (Builder $q) use ($term) {
            $q->whereRaw('LOWER(title) LIKE ?', [$term])
                ->orWhereRaw('LOWER(excerpt) LIKE ?', [$term])
                ->orWhereRaw('LOWER(content) LIKE ?', [$term])
                ->orWhereRaw('LOWER(category) LIKE ?', [$term]);
        });
    }

    public static function categoryOptions(): array
    {
        $dbCategories = static::query()
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->toArray();

        $merged = array_unique(array_merge(static::DEFAULT_CATEGORIES, $dbCategories));
        sort($merged);

        return array_combine($merged, $merged);
    }
}
