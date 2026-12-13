<?php

namespace Thinker\JobModule\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Thinker\JobModule\Models\Concerns\UsesJobModuleTable;

/**
 * @property string $disk
 * @property string $path
 * @property string $original_name
 */
class ApplicationDocument extends Model
{
    use UsesJobModuleTable;

    protected $guarded = ['id'];

    protected $casts = ['size' => 'integer'];

    protected static function jobModuleTableKey(): string
    {
        return 'documents';
    }

    protected static function booted(): void
    {
        static::deleting(function (self $document): void {
            if (config('job-module.documents.delete_with_application', true)) {
                try {
                    Storage::disk($document->disk)->delete($document->path);
                } catch (\Throwable) {
                    // File already gone or disk unavailable: the row is still removed.
                }
            }
        });
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(static::jobModuleModel('application'), 'job_application_id');
    }

    public function exists(): bool
    {
        return Storage::disk($this->disk)->exists($this->path);
    }

    /** A filesystem-safe download name: "{label} - {original}". */
    public function downloadName(): string
    {
        $name = trim($this->label.' - '.$this->original_name);

        return preg_replace('/[\\\\\/:*?"<>|]+/', '_', $name) ?: 'document';
    }
}
