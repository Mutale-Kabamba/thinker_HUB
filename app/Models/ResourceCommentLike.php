<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResourceCommentLike extends Model
{
    protected $fillable = [
        'resource_comment_id',
        'user_id',
        'visitor_key',
    ];

    public function comment(): BelongsTo
    {
        return $this->belongsTo(ResourceComment::class, 'resource_comment_id');
    }
}
