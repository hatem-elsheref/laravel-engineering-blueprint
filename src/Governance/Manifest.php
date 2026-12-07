<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Illuminate\Filesystem\Filesystem;

final class Manifest
{
    /** @var array<string, string> */
    private array $hashes = [];

    private ?string $recovered = null;

    private ?string $corrupt = null;

    public function __construct(private readonly Filesystem $files, private readonly string $root)
    {
        if (! $files->exists($this->path())) {
            return;
        }

        $stored = json_decode($files->get($this->path()), true);

        if (is_array($stored) && is_array($stored['files'] ?? null)) {
            $this->hashes = $stored['files'];

            return;
        }

        $this->corrupt = Backup::path($files, $this->path());
        $this->recovered = '.ai/'.basename($this->corrupt);
    }

    public function recovered(): ?string
    {
        return $this->recovered;
    }

    public function owns(string $relative): bool
    {
        return isset($this->hashes[$relative]);
    }

    public function edited(string $relative): bool
    {
        $absolute = $this->root.'/'.$relative;

        return $this->owns($relative)
            && $this->files->exists($absolute)
            && hash('sha256', $this->files->get($absolute)) !== $this->hashes[$relative];
    }

    public function record(string $relative, string $contents): void
    {
        $this->hashes[$relative] = hash('sha256', $contents);
    }

    public function forget(string $relative): void
    {
        unset($this->hashes[$relative]);
    }

    /** @return list<string> */
    public function paths(): array
    {
        return array_keys($this->hashes);
    }

    public function save(): void
    {
        ksort($this->hashes);

        if ($this->corrupt !== null) {
            $this->files->copy($this->path(), $this->corrupt);
            $this->corrupt = null;
        }

        Write::atomic(
            $this->files,
            $this->path(),
            json_encode(['files' => $this->hashes], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n",
        );
    }

    private function path(): string
    {
        return $this->root.'/.ai/manifest.json';
    }
}
