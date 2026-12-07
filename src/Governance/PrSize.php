<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Symfony\Component\Process\Process;

final class PrSize
{
    /** @param list<string> $exclude fnmatch patterns */
    public function __construct(private readonly string $root, private readonly array $exclude) {}

    /** @return array{lines: int, files: list<string>} */
    public function measure(string $base): array
    {
        $mergeBase = $this->mergeBase($base);

        $counts = [];

        foreach ($this->trackedChanges($mergeBase) as $path => $lines) {
            $counts[$path] = $lines;
        }

        foreach ($this->untracked() as $path) {
            $counts[$path] = $this->untrackedLines($path);
        }

        $counts = array_filter($counts, fn (int $lines, string $path): bool => ! $this->excluded($path), ARRAY_FILTER_USE_BOTH);

        return ['lines' => array_sum($counts), 'files' => array_keys($counts)];
    }

    private function mergeBase(string $base): string
    {
        $found = $this->git(['rev-parse', '--verify', '--quiet', $base.'^{commit}']);
        $mergeBase = $found === null ? null : $this->git(['merge-base', $base, 'HEAD']);

        if ($mergeBase === null || trim($mergeBase) === '') {
            throw new UnknownBase($base);
        }

        return trim($mergeBase);
    }

    /** @return array<string, int> */
    private function trackedChanges(string $mergeBase): array
    {
        $parts = explode("\0", (string) $this->git(['diff', '--numstat', '-z', '-M', $mergeBase]));
        $changes = [];

        for ($index = 0; $index < count($parts); $index++) {
            if (substr_count($parts[$index], "\t") < 2) {
                continue;
            }

            [$added, $deleted, $path] = explode("\t", $parts[$index], 3);

            if ($path === '') {
                $index += 2;
                $path = $parts[$index] ?? '';
            }

            $changes[$path] = (int) $added + (int) $deleted;
        }

        return $changes;
    }

    /** @return list<string> */
    private function untracked(): array
    {
        return array_values(array_filter(explode("\0", (string) $this->git(['ls-files', '--others', '--exclude-standard', '-z']))));
    }

    private function untrackedLines(string $path): int
    {
        $contents = @file_get_contents($this->root.'/'.$path);

        if ($contents === false || $contents === '' || str_contains(substr($contents, 0, 8000), "\0")) {
            return 0;
        }

        return substr_count($contents, "\n") + (str_ends_with($contents, "\n") ? 0 : 1);
    }

    private function excluded(string $path): bool
    {
        foreach ($this->exclude as $pattern) {
            if (fnmatch($pattern, $path)) {
                return true;
            }
        }

        return false;
    }

    /** @param list<string> $arguments */
    private function git(array $arguments): ?string
    {
        $process = new Process(['git', ...$arguments], $this->root);
        $process->run();

        return $process->isSuccessful() ? $process->getOutput() : null;
    }
}
