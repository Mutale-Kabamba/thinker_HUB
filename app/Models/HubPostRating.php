<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HubPostRating extends Model
{
    protected $fillable = [
        'hub_post_id',
        'user_id',
        'visitor_key',
        'rating',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(HubPost::class, 'hub_post_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
