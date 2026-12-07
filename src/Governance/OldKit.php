<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class OldKit
{
    /** @return list<string> */
    public static function report(string $root): array
    {
        $paths = is_dir($root.'/laravel-engineering-blueprint') ? ['laravel-engineering-blueprint/'] : [];

        foreach (glob($root.'/.cursor/skills/*') ?: [] as $skill) {
            $name = basename($skill);

            if (is_link($skill) && (str_starts_with($name, 'leb-') || $name === 'laravel-engineering')) {
                $paths[] = ".cursor/skills/{$name}";
            }
        }

        return $paths === [] ? [] : ['Old kit found: delete '.implode(', ', $paths).'.'];
    }
}
