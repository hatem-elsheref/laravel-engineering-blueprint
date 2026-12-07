<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class HookMerge
{
    /**
     * @param  array<string, mixed>  $settings
     * @param  array<string, mixed>  $hooks
     * @return array<string, mixed>
     */
    public static function merge(array $settings, array $hooks): array
    {
        foreach ($hooks['hooks'] ?? [] as $event => $entries) {
            $existing = $settings['hooks'][$event] ?? [];

            foreach ($entries as $entry) {
                if (! self::present($existing, self::commands($entry))) {
                    $existing[] = $entry;
                }
            }

            $settings['hooks'][$event] = $existing;
        }

        return $settings;
    }

    /**
     * @param  array<int, mixed>  $existing
     * @param  list<string>  $commands
     */
    private static function present(array $existing, array $commands): bool
    {
        $known = array_merge(...array_map(self::commands(...), $existing));

        return $commands !== [] && array_diff($commands, $known) === [];
    }

    /** @return list<string> */
    private static function commands(mixed $entry): array
    {
        if (! is_array($entry)) {
            return [];
        }

        $found = isset($entry['command']) && is_string($entry['command']) ? [$entry['command']] : [];

        foreach ($entry['hooks'] ?? [] as $nested) {
            $found = [...$found, ...self::commands($nested)];
        }

        return $found;
    }
}
