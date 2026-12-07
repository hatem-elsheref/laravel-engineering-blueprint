<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class PhpVersion
{
    private const PACKAGE_MINIMUM = '8.3';

    /** The lowest PHP minor a composer `require.php` constraint allows, never below the package's own minimum. */
    public static function lowest(?string $constraint): string
    {
        $lowerBounds = (string) preg_replace('/<=?\s*\d+(\.\d+)*/', '', (string) $constraint);
        preg_match_all('/(?<![\d.])(\d+)\.(\d+)/', $lowerBounds, $versions, PREG_SET_ORDER);

        $lowest = null;

        foreach ($versions as [, $major, $minor]) {
            $version = $major.'.'.$minor;

            if ($lowest === null || version_compare($version, $lowest, '<')) {
                $lowest = $version;
            }
        }

        return $lowest === null || version_compare($lowest, self::PACKAGE_MINIMUM, '<') ? self::PACKAGE_MINIMUM : $lowest;
    }

    public static function fromComposer(string $composerJson): string
    {
        $composer = json_decode($composerJson, true);
        $php = is_array($composer) ? ($composer['require']['php'] ?? null) : null;

        return self::lowest(is_string($php) ? $php : null);
    }
}
