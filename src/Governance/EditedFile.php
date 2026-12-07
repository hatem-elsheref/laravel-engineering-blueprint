<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class EditedFile
{
    private const SKIPPED = ['vendor', 'node_modules', 'storage'];

    public static function phpInside(mixed $given, string $root): ?string
    {
        $file = is_string($given) && $given !== '' ? realpath($given) : false;
        $root = realpath($root);

        if ($file === false || $root === false || ! is_file($file) || ! str_ends_with($file, '.php')) {
            return null;
        }

        if (! str_starts_with($file, $root.DIRECTORY_SEPARATOR)) {
            return null;
        }

        $first = strtok(substr($file, strlen($root) + 1), DIRECTORY_SEPARATOR);

        return in_array($first, self::SKIPPED, true) ? null : $file;
    }
}
