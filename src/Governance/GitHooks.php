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

        if (self::hasHooks($root)) {
            return [$line, 'edit by hand: .git/hooks has hooks; add .githooks/commit-msg to your hook manager'];
        }

        $set = Process::path($root)->run(['git', 'config', 'core.hooksPath', self::PATH]);

        return [$line, $set->successful() ? 'set git config core.hooksPath .githooks' : 'git failed: '.trim($set->errorOutput())];
    }

    /** Setting core.hooksPath would silently turn off any hook git runs today. */
    private static function hasHooks(string $root): bool
    {
        $hooks = trim(Process::path($root)->run(['git', 'rev-parse', '--git-path', 'hooks'])->output());

        if ($hooks === '') {
            return false;
        }

        $directory = str_starts_with($hooks, '/') ? $hooks : $root.'/'.$hooks;

        foreach (glob($directory.'/*') ?: [] as $hook) {
            if (is_file($hook) && ! str_ends_with($hook, '.sample')) {
                return true;
            }
        }

        return false;
    }
}
