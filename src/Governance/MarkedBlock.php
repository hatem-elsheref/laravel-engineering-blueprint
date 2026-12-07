<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class MarkedBlock
{
    private const START = '<!-- blueprint:start -->';

    private const END = '<!-- blueprint:end -->';

    public static function apply(string $markdown, string $block): string
    {
        $marked = self::START."\n".rtrim($block)."\n".self::END;
        $start = strpos($markdown, self::START);
        $end = strpos($markdown, self::END);

        if ($start === false || $end === false || $end < $start) {
            return $markdown."\n\n".$marked."\n";
        }

        return substr($markdown, 0, $start).$marked.substr($markdown, $end + strlen(self::END));
    }
}
