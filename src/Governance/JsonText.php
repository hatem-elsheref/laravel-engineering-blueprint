<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class JsonText
{
    public static function decode(string $json): ?\stdClass
    {
        $decoded = json_decode($json);

        return $decoded instanceof \stdClass ? $decoded : null;
    }

    public static function encode(\stdClass $document, string $original): string
    {
        $json = json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if (preg_match('/^(\t+| +)"/m', $original, $found) === 1 && $found[1] !== '    ') {
            $json = preg_replace_callback(
                '/^( +)/m',
                fn (array $match): string => str_repeat($found[1], intdiv(strlen($match[1]), 4)),
                $json,
            );
        }

        return $json.(str_ends_with($original, "\n") || $original === '' ? "\n" : '');
    }
}
