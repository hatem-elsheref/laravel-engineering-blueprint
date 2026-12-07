<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

/**
 * Counts blocked stops in a chain and remembers the failure the last escape let through,
 * so a new chain that meets the same failure is not blocked three times again.
 */
final class StopGate
{
    private const BLOCKS = 3;

    public function __construct(private readonly string $path) {}

    public function decide(?string $failure, bool $newChain): StopVerdict
    {
        if ($failure === null) {
            $this->clear();

            return StopVerdict::Allow;
        }

        [$blocks, $escaped] = $this->read();
        $hash = self::hash($failure);

        if ($newChain) {
            $blocks = 0;

            if ($escaped === $hash) {
                $this->write(0, $escaped);

                return StopVerdict::Repeat;
            }
        }

        if (++$blocks > self::BLOCKS) {
            $this->write(0, $hash);

            return StopVerdict::Escape;
        }

        $this->write($blocks, $escaped);

        return StopVerdict::Block;
    }

    /** Timings change on every run, so they are left out. */
    private static function hash(string $failure): string
    {
        return hash('xxh128', (string) preg_replace('/\d+(\.\d+)?\s?m?s\b/', '', $failure));
    }

    /** @return array{0: int, 1: string} */
    private function read(): array
    {
        $lines = is_file($this->path) ? explode("\n", (string) file_get_contents($this->path)) : [];
        $blocks = trim($lines[0] ?? '');

        return [ctype_digit($blocks) ? (int) $blocks : 0, trim($lines[1] ?? '')];
    }

    private function write(int $blocks, string $escaped): void
    {
        if (! is_dir(dirname($this->path))) {
            mkdir(dirname($this->path), 0755, true);
        }

        file_put_contents($this->path, rtrim($blocks."\n".$escaped)."\n");
    }

    private function clear(): void
    {
        if (is_file($this->path)) {
            unlink($this->path);
        }
    }
}
