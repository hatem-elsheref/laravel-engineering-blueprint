<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Illuminate\Support\Facades\Process;

final class ChangedFiles
{
    /** @return list<string> PHP files changed under $root, relative to it, deleted files left out */
    public static function php(string $root): array
    {
        $prefix = trim(self::git($root, ['rev-parse', '--show-prefix']));
        $entries = explode("\0", self::git($root, ['status', '--porcelain', '-z', '--untracked-files=all', '--', '.']));
        $files = [];

        for ($index = 0; $index < count($entries); $index++) {
            $code = substr($entries[$index], 0, 2);
            $path = substr($entries[$index], 3);

            if (str_contains($code, 'R') || str_contains($code, 'C')) {
                $index++;
            }

            if (str_contains($code, 'D') || ! str_ends_with($path, '.php') || ! str_starts_with($path, $prefix)) {
                continue;
            }

            $files[] = substr($path, strlen($prefix));
        }

        return $files;
    }

    /** @param list<string> $arguments */
    private static function git(string $root, array $arguments): string
    {
        $process = Process::path($root)->run(['git', ...$arguments]);

        if ($process->failed()) {
            throw new GitFailed(trim(strtok(trim($process->errorOutput()), "\n") ?: 'exit '.$process->exitCode()));
        }

        return $process->output();
    }
}
