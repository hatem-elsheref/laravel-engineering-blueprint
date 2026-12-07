<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Illuminate\Filesystem\Filesystem;

final class Write
{
    public static function atomic(Filesystem $files, string $absolute, string $contents): void
    {
        $mode = $files->exists($absolute) ? fileperms($absolute) & 0777 : 0666 & ~umask();

        $files->ensureDirectoryExists(dirname($absolute));
        $files->replace($absolute, $contents, $mode);
    }
}
