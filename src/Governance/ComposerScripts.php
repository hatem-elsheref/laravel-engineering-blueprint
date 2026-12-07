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
        $composer = json_decode($composerJson, true);
        $lines = [];

        foreach ($scripts as $name => $value) {
            if (! isset($composer['scripts'][$name])) {
                $composer['scripts'][$name] = $value;
                $lines[] = "added scripts.{$name}";
            } elseif ($composer['scripts'][$name] !== $value) {
                $lines[] = "edit by hand: composer.json scripts.{$name}";
            }
        }

        $json = json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return [$json."\n", $lines];
    }
}
