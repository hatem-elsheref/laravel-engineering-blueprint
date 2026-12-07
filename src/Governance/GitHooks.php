<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Illuminate\Support\Facades\Process;

final class GitHooks
{
    private const PATH = '.githooks';

    /** @return list<string> */
    public static function install(ProjectFiles $project, string $root): array
    {
        $hook = KitTemplate::source('checks/commit-msg');
        $line = $project->put(self::PATH.'/commit-msg', $hook);

        if (file_get_contents($root.'/'.self::PATH.'/commit-msg') === $hook) {
            chmod($root.'/'.self::PATH.'/commit-msg', 0755);
        }

        if (! file_exists($root.'/.git')) {
            return [$line, 'Not a git repository: run git config core.hooksPath .githooks after git init.'];
        }

        $current = trim(Process::path($root)->run(['git', 'config', '--local', '--get', 'core.hooksPath'])->output());

        if ($current === self::PATH) {
            return [$line];
        }

        if ($current !== '') {
            return [$line, "edit by hand: git config core.hooksPath is {$current}; run .githooks/commit-msg from it"];
        }

        $set = Process::path($root)->run(['git', 'config', 'core.hooksPath', self::PATH]);

        return [$line, $set->successful() ? 'set git config core.hooksPath .githooks' : 'git failed: '.trim($set->errorOutput())];
    }
}
