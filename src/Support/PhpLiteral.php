<?php

declare(strict_types=1);

namespace Best\Blueprint\Support;

/**
 * Renders values as PHP source for generated files.
 */
final class PhpLiteral
{
    /**
     * A single-quoted PHP string literal that evaluates back to exactly $value.
     *
     * Inside single quotes PHP only consumes `\\` and `\'`. A backslash before any other character
     * (such as `\d` in a regex) is kept as written, so common rules look the same as before. Only the
     * backslashes PHP would consume (before a backslash, a quote, or at the end) are doubled.
     */
    public static function singleQuoted(string $value): string
    {
        $escaped = preg_replace('/\\\\(?=[\\\\\']|$)/', '\\\\\\\\', $value) ?? $value;

        return "'".str_replace("'", "\\'", $escaped)."'";
    }
}
