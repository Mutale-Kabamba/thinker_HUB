<?php

namespace Thinker\JobModule\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Thinker\JobModule\Models\Concerns\UsesJobModuleTable;

class ApplicationStatusEvent extends Model
{
    use UsesJobModuleTable;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['notified' => 'boolean'];

    protected static function jobModuleTableKey(): string
    {
        return 'status_events';
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(static::jobModuleModel('application'), 'job_application_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(config('job-module.user_model'), 'actor_id');
    }
}
