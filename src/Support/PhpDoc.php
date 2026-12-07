<?php

declare(strict_types=1);

namespace Best\Blueprint\Support;

final class PhpDoc
{
    /**
     * A constructor docblock that gives each array parameter its value type (Larastan level 6 needs one),
     * or '' when no parameter is an array.
     *
     * @param  list<array{0: string, 1: string}>  $parameters  native type and name
     */
    public static function arrayParams(array $parameters, string $valueType): string
    {
        $lines = '';

        foreach ($parameters as [$type, $name]) {
            if (ltrim($type, '?') === 'array') {
                $lines .= "     * @param  {$valueType}".(str_starts_with($type, '?') ? '|null' : '')."  \${$name}\n";
            }
        }

        return $lines === '' ? '' : "    /**\n{$lines}     */\n";
    }
}
