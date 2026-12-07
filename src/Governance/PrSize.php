<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class PrSize
{
    private const DEFAULT_BASES = ['origin/main', 'origin/HEAD', 'main', 'master'];

    private readonly Git $git;

    /** @param list<string> $exclude fnmatch patterns */
    public function __construct(private readonly string $root, private readonly array $exclude)
    {
        $this->git = new Git($root);
    }

    /** The first of origin/main, the remote's default branch, main and master that exists. */
    public function defaultBase(): ?string
    {
        foreach (self::DEFAULT_BASES as $base) {
            $ref = $base === 'origin/HEAD'
                ? trim((string) $this->git->output(['symbolic-ref', '--quiet', '--short', 'refs/remotes/origin/HEAD']))
                : $base;

            if ($ref !== '' && $this->git->output(['rev-parse', '--verify', '--quiet', $ref.'^{commit}']) !== null) {
                return $ref;
            }
        }

        return null;
    }

    /** @return list<string> */
    public static function defaultBases(): array
    {
        return self::DEFAULT_BASES;
    }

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
        $found = $this->git->output(['rev-parse', '--verify', '--quiet', $base.'^{commit}']);
        $mergeBase = $found === null ? null : $this->git->output(['merge-base', $base, 'HEAD']);

        if ($mergeBase === null || trim($mergeBase) === '') {
            throw new UnknownBase($base);
        }

        return trim($mergeBase);
    }

    /** @return array<string, int> */
    private function trackedChanges(string $mergeBase): array
    {
        $parts = explode("\0", $this->git->run(['diff', '--numstat', '-z', '-M', $mergeBase]));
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
        return array_values(array_filter(explode("\0", $this->git->run(['ls-files', '--others', '--exclude-standard', '-z']))));
    }

    private function untrackedLines(string $path): int
    {
        $handle = @fopen($this->root.'/'.$path, 'rb');

        if ($handle === false) {
            return 0;
        }

        $lines = 0;
        $last = '';
        $first = true;

        while (($chunk = fread($handle, 8192)) !== false && $chunk !== '') {
            if ($first && str_contains(substr($chunk, 0, 8000), "\0")) {
                fclose($handle);

                return 0;
            }

            $first = false;
            $lines += substr_count($chunk, "\n");
            $last = $chunk[strlen($chunk) - 1];
        }

        fclose($handle);

        return $lines + ($last !== '' && $last !== "\n" ? 1 : 0);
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
}
