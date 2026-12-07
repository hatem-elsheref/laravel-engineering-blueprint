<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Illuminate\Filesystem\Filesystem;

final class Manifest
{
    /** @var array<string, string> */
    private array $hashes = [];

    public function __construct(private readonly Filesystem $files, private readonly string $root)
    {
        if ($files->exists($this->path())) {
            $stored = json_decode($files->get($this->path()), true);
            $this->hashes = is_array($stored['files'] ?? null) ? $stored['files'] : [];
        }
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
        $this->files->put(
            $this->path(),
            json_encode(['files' => $this->hashes], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n",
        );
    }

    private function path(): string
    {
        return $this->root.'/.ai/manifest.json';
    }
}
