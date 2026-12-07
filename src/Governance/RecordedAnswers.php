<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Illuminate\Filesystem\Filesystem;

final class RecordedAnswers
{
    private const PATH = '.ai/answers.json';

    /** @return array{agents?: list<string>, frontend?: string, web_urls?: list<string>, git_hooks?: bool} */
    public static function read(string $root): array
    {
        $stored = is_file($root.'/'.self::PATH) ? json_decode((string) file_get_contents($root.'/'.self::PATH), true) : null;

        if (! is_array($stored)) {
            return [];
        }

        return array_filter([
            'agents' => self::strings($stored['agents'] ?? null),
            'frontend' => is_string($stored['frontend'] ?? null) ? $stored['frontend'] : null,
            'web_urls' => self::strings($stored['web_urls'] ?? null),
            'git_hooks' => is_bool($stored['git_hooks'] ?? null) ? $stored['git_hooks'] : null,
        ], fn (mixed $answer): bool => $answer !== null);
    }

    public static function save(Filesystem $files, string $root, GovernanceAnswers $answers): void
    {
        $json = json_encode([
            'agents' => $answers->agentNames(),
            'frontend' => $answers->frontend,
            'web_urls' => $answers->webUrls,
            'git_hooks' => $answers->gitHooks,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";

        if (! $files->exists($root.'/'.self::PATH) || $files->get($root.'/'.self::PATH) !== $json) {
            Write::atomic($files, $root.'/'.self::PATH, $json);
        }
    }

    /** @return list<string>|null */
    private static function strings(mixed $values): ?array
    {
        return is_array($values) && array_is_list($values) && array_filter($values, 'is_string') === $values ? $values : null;
    }
}
