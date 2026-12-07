<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class ChangedFiles
{
    /** @return list<string> PHP files changed under $root, relative to it, deleted files left out */
    public static function php(string $root): array
    {
        $git = new Git($root);
        $prefix = trim($git->run(['rev-parse', '--show-prefix']));
        $entries = explode("\0", $git->run(['status', '--porcelain', '-z', '--untracked-files=all', '--', '.']));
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
}
