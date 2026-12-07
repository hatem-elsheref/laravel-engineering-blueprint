<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Illuminate\Filesystem\Filesystem;

final class Manifest
{
    /** @var array<string, string> */
    private array $hashes = [];

    private ?string $recovered = null;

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

        $backup = Backup::path($files, $this->path());
        $files->copy($this->path(), $backup);
        $this->recovered = '.ai/'.basename($backup);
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

    public function save(): void
    {
        ksort($this->hashes);

        $this->files->ensureDirectoryExists(dirname($this->path()));
        $this->files->replace(
            $this->path(),
            json_encode(['files' => $this->hashes], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n",
        );
    }

    private function path(): string
    {
        return $this->root.'/.ai/manifest.json';
    }
}
