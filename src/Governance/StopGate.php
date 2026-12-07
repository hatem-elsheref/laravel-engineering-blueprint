<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class StopGate
{
    private const BLOCKS = 3;

    public function __construct(private readonly string $counterPath) {}

    public function decide(bool $checkPassed): bool
    {
        if ($checkPassed) {
            $this->reset();

            return true;
        }

        $blocks = $this->blocks() + 1;

        if ($blocks > self::BLOCKS) {
            $this->reset();

            return true;
        }

        if (! is_dir(dirname($this->counterPath))) {
            mkdir(dirname($this->counterPath), 0755, true);
        }

        file_put_contents($this->counterPath, (string) $blocks);

        return false;
    }

    public function reset(): void
    {
        if (is_file($this->counterPath)) {
            unlink($this->counterPath);
        }
    }

    private function blocks(): int
    {
        $stored = is_file($this->counterPath) ? trim((string) file_get_contents($this->counterPath)) : '';

        return ctype_digit($stored) ? (int) $stored : 0;
    }
}
