<?php

namespace Thinker\JobModule\Support;

final class Markdown
{
    /** Escape user-supplied text so it can't add links or formatting to a markdown email. */
    public static function escape(?string $text): string
    {
        return addcslashes((string) $text, '\\`*_[]<>#|');
    }
}
