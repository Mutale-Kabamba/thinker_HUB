<?php

namespace Thinker\JobModule\Exceptions;

use Illuminate\Validation\ValidationException;

final class JobModuleException
{
    public static function closed(string $message = 'This opportunity is no longer accepting applications.'): ValidationException
    {
        return ValidationException::withMessages(['listing' => $message]);
    }

    public static function tooManyAttempts(int $seconds): ValidationException
    {
        $minutes = max(1, (int) ceil($seconds / 60));

        return ValidationException::withMessages([
            'email' => "Too many applications from your network. Please try again in {$minutes} minute(s).",
        ]);
    }

    public static function duplicate(): ValidationException
    {
        return ValidationException::withMessages([
            'email' => 'You have already applied to this opportunity with this email address.',
        ]);
    }
}
