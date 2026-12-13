<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ResourceComment extends Model
{
    use HasFactory;

    protected $fillable = [
        'commentable_type',
        'commentable_id',
        'user_id',
        'guest_name',
        'guest_email',
        'parent_id',
        'body',
    ];

    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->oldest();
    }

    public function likes(): HasMany
    {
        return $this->hasMany(ResourceCommentLike::class);
    }

    /**
     * Public display name: the member's name, or the name a guest entered.
     */
    public function getAuthorNameAttribute(): string
    {
        return $this->user?->name ?? ($this->guest_name ?: 'Guest');
    }

    public function isGuest(): bool
    {
        return $this->user_id === null;
    }

    /**
     * Whether the given user may delete this comment.
     */
    public function canBeDeletedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isAdmin() || ($this->user_id !== null && $this->user_id === $user->id)) {
            return true;
        }

        // Hub post authors may moderate comments on their own posts.
        $commentable = $this->commentable;

        return $commentable instanceof HubPost && (int) $commentable->author_id === (int) $user->id;
    }
}
