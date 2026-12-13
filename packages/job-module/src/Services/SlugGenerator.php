<?php

namespace Thinker\JobModule\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * URL-safe, unique slugs: lowercase, hyphenated, at most 180 characters, "-1", "-2" on a clash.
 * Free text is never stored: chat apps cut links at spaces and drop trailing full stops.
 */
class SlugGenerator
{
    public const MAX_LENGTH = 180;

    /** @param class-string<Model> $modelClass */
    public function generate(string $source, string $modelClass, mixed $ignoreId = null, string $fallback = 'listing'): string
    {
        $base = Str::slug($source);
        $base = rtrim(Str::limit($base, self::MAX_LENGTH - 4, ''), '-') ?: $fallback;

        $slug = $base;
        $count = 1;
        while ($this->taken($slug, $modelClass, $ignoreId)) {
            $slug = "{$base}-{$count}";
            $count++;
        }

        return $slug;
    }

    /** @param class-string<Model> $modelClass */
    public function taken(string $slug, string $modelClass, mixed $ignoreId = null): bool
    {
        $query = $modelClass::query();
        if (method_exists($modelClass, 'bootSoftDeletes')) {
            $query->withTrashed();
        }

        return $query
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }
}
