<?php

namespace Thinker\JobModule\Services;

use Illuminate\Support\Str;

/** {PREFIX}-{YYYY}-{6 random A–Z/0–9}, for example JM-2026-K7Q2ZP. Unique. */
class ReferenceCodeGenerator
{
    public function generate(): string
    {
        $model = config('job-module.models.application');
        $prefix = Str::upper((string) config('job-module.reference_prefix', 'JM'));

        do {
            $code = $prefix.'-'.now()->format('Y').'-'.Str::upper(Str::random(6));
        } while ($model::query()->where('reference_code', $code)->exists());

        return $code;
    }
}
