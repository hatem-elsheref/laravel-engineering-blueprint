<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class HookMerge
{
    /**
     * @param  array<string, mixed>  $hooks
     * @return array{0: string, 1: list<string>}
     */
    public static function merge(string $settingsJson, array $hooks): array
    {
        $settings = JsonText::decode(trim($settingsJson) === '' ? '{}' : $settingsJson);

        if ($settings === null) {
            return [$settingsJson, ['edit by hand: hooks, the settings file is not valid JSON']];
        }

        if (isset($settings->hooks) && ! $settings->hooks instanceof \stdClass) {
            return [$settingsJson, ['edit by hand: hooks']];
        }

        $settings->hooks ??= new \stdClass;
        $lines = [];

        foreach ($hooks['hooks'] ?? [] as $event => $entries) {
            $existing = $settings->hooks->{$event} ?? [];

            if (! is_array($existing)) {
                $lines[] = "edit by hand: hooks.{$event}";

                continue;
            }

            foreach ($entries as $entry) {
                $entry = json_decode(json_encode($entry));

                if (! self::present($existing, $entry)) {
                    $existing[] = $entry;
                }
            }

            $settings->hooks->{$event} = $existing;
        }

        return [JsonText::encode($settings, $settingsJson), $lines];
    }

    /** @param  array<int, mixed>  $existing */
    private static function present(array $existing, mixed $entry): bool
    {
        $wanted = self::commands($entry);

        if ($wanted === []) {
            return in_array(json_encode($entry), array_map('json_encode', $existing), true);
        }

        $known = array_merge([], ...array_map(self::commands(...), $existing));

        return array_diff($wanted, $known) === [];
    }

    /** @return list<string> */
    private static function commands(mixed $entry): array
    {
        if (! $entry instanceof \stdClass) {
            return [];
        }

        $found = isset($entry->command) && is_string($entry->command) ? [$entry->command] : [];

        foreach (is_array($entry->hooks ?? null) ? $entry->hooks : [] as $nested) {
            $found = [...$found, ...self::commands($nested)];
        }

        return $found;
    }
}
