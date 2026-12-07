<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class Stdin
{
    public function __construct(private readonly string $path = 'php://stdin') {}

    public function read(): string
    {
        $handle = @fopen($this->path, 'rb');

        if ($handle === false) {
            return '';
        }

        $contents = stream_isatty($handle) ? '' : stream_get_contents($handle);
        fclose($handle);

        return (string) $contents;
    }

    /** @return array<string, mixed> */
    public function json(): array
    {
        $decoded = json_decode($this->read(), true);

        return is_array($decoded) ? $decoded : [];
    }
}
