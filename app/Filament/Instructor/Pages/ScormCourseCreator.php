<?php

namespace App\Filament\Instructor\Pages;

use App\Filament\Pages\ScormCourseCreator as BaseScormCourseCreator;
use App\Models\Course;

class ScormCourseCreator extends BaseScormCourseCreator
{
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return (bool) ($user && ($user->role === 'instructor' || $user->isAdmin()));
    }

    protected function getAvailableCourses()
    {
        $user = auth()->user();
        if (! $user) {
            return collect();
        }

        if ($user->isAdmin()) {
            return Course::query()->orderBy('title')->get(['id', 'title', 'code']);
        }

        return $user->taughtCourses()->orderBy('title')->get(['courses.id', 'courses.title', 'courses.code']);
    }
}
