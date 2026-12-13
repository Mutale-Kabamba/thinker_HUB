<?php

namespace Thinker\JobModule\Models\Concerns;

trait UsesJobModuleTable
{
    abstract protected static function jobModuleTableKey(): string;

    public function getTable(): string
    {
        return config('job-module.tables.'.static::jobModuleTableKey(), parent::getTable());
    }

    /** @return class-string */
    protected static function jobModuleModel(string $key): string
    {
        return config("job-module.models.{$key}");
    }
}
