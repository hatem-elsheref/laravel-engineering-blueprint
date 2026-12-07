<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Illuminate\Filesystem\Filesystem;

final class ProjectFiles
{
    private readonly Manifest $manifest;

    public function __construct(
        private readonly Filesystem $files,
        private readonly string $root,
        private readonly bool $force,
    ) {
        $this->manifest = new Manifest($files, $root);
    }

    public function recovered(): ?string
    {
        return $this->manifest->recovered();
    }

    /** True when the file exists, was not written by the installer and differs from what it would write. */
    public function foreign(string $relative, string $contents): bool
    {
        $absolute = $this->root.'/'.$relative;

        return $this->files->exists($absolute)
            && ! $this->manifest->owns($relative)
            && $this->files->get($absolute) !== $contents;
    }

    public function put(string $relative, string $contents): string
    {
        $absolute = $this->root.'/'.$relative;

        if (! $this->files->exists($absolute)) {
            return $this->write($relative, $contents, "created {$relative}");
        }

        if ($this->files->get($absolute) === $contents) {
            return $this->write($relative, $contents, "unchanged {$relative}");
        }

        if (! $this->manifest->owns($relative)) {
            return "exists (not ours): {$relative}";
        }

        if (! $this->manifest->edited($relative)) {
            return $this->write($relative, $contents, "updated {$relative}");
        }

        if (! $this->force) {
            return "kept (edited): {$relative}";
        }

        $backupPath = Backup::path($this->files, $absolute);
        $backup = substr($backupPath, strlen($this->root) + 1);
        $this->files->copy($absolute, $backupPath);

        return $this->write($relative, $contents, "backed up {$relative} to {$backup}, updated {$relative}");
    }

    private function write(string $relative, string $contents, string $line): string
    {
        $absolute = $this->root.'/'.$relative;

        if (! $this->files->exists($absolute) || $this->files->get($absolute) !== $contents) {
            Write::atomic($this->files, $absolute, $contents);
        }

        $this->manifest->record($relative, $contents);
        $this->manifest->save();

        return $line;
    }
}
