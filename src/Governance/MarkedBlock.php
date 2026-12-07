<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class MarkedBlock
{
    private const START = '<!-- blueprint:start -->';

    private const END = '<!-- blueprint:end -->';

    /** Returns null when the markers are unbalanced, so the caller can ask for a manual edit. */
    public static function apply(string $markdown, string $block): ?string
    {
        $eol = str_contains($markdown, "\r\n") ? "\r\n" : "\n";
        $marked = self::START.$eol.str_replace("\n", $eol, rtrim($block)).$eol.self::END;

        $start = strpos($markdown, self::START);
        $end = strpos($markdown, self::END);

        if ($start === false && $end === false) {
            return $markdown.$eol.$eol.$marked.$eol;
        }

        if ($start === false || $end === false || $end < $start || strrpos($markdown, self::START) !== $start) {
            return null;
        }

        return substr($markdown, 0, $start).$marked.substr($markdown, $end + strlen(self::END));
    }
}
