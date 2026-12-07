<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class ComposerScripts
{
    /**
     * @param  array<string, string|list<string>>  $scripts
     * @return array{0: string, 1: list<string>}
     */
    public static function add(string $composerJson, array $scripts): array
    {
        $composer = JsonText::decode($composerJson);

        if ($composer === null) {
            return [$composerJson, ['edit by hand: composer.json is not valid JSON']];
        }

        if (isset($composer->scripts) && ! $composer->scripts instanceof \stdClass) {
            return [$composerJson, ['edit by hand: composer.json scripts']];
        }

        $composer->scripts ??= new \stdClass;
        $lines = [];

        foreach ($scripts as $name => $value) {
            if (! isset($composer->scripts->{$name})) {
                $composer->scripts->{$name} = $value;
                $lines[] = "added scripts.{$name}";
            } elseif ($composer->scripts->{$name} !== $value) {
                $lines[] = "edit by hand: composer.json scripts.{$name}";
            }
        }

        return [JsonText::encode($composer, $composerJson), $lines];
    }
}
