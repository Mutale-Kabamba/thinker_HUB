<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HubPostReaction extends Model
{
    public const REACTIONS = [
        'like' => ['label' => 'Helpful', 'emoji' => '👍'],
        'love' => ['label' => 'Love', 'emoji' => '❤️'],
        'insightful' => ['label' => 'Insightful', 'emoji' => '💡'],
        'fire' => ['label' => 'Fire', 'emoji' => '🔥'],
        'celebrate' => ['label' => 'Applaud', 'emoji' => '👏'],
    ];

    protected $fillable = [
        'hub_post_id',
        'user_id',
        'visitor_key',
        'reaction',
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
