<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Illuminate\Filesystem\Filesystem;

final class Backup
{
    public static function path(Filesystem $files, string $absolute): string
    {
        $candidate = $absolute.'.bak';

        if (! $files->exists($candidate)) {
            return $candidate;
        }

        $stamped = $absolute.'.bak.'.date('YmdHis');
        $candidate = $stamped;

        for ($counter = 2; $files->exists($candidate); $counter++) {
            $candidate = $stamped.'.'.$counter;
        }

        return $candidate;
    }
}
