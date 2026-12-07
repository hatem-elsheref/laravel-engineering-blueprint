<?php

declare(strict_types=1);

namespace Best\Blueprint\Tenancy;

/**
 * Replaces stancl's Tenant import in config/tenancy.php with the app's model, in Pint's import order.
 */
final class TenantImport
{
    private const APP_TENANT = 'App\\Models\\Tenant';

    public static function swap(string $config, string $stanclImport): string
    {
        $config = str_replace($stanclImport, '', $config);
        $line = 'use '.self::APP_TENANT.";\n";

        if (preg_match_all('/^use ([^;]+);\n/m', $config, $imports, PREG_OFFSET_CAPTURE) > 0) {
            foreach ($imports[1] as $i => [$class]) {
                if (strcasecmp($class, self::APP_TENANT) > 0) {
                    return self::insert($config, $imports[0][$i][1], $line);
                }
            }

            [$last, $offset] = end($imports[0]);

            return self::insert($config, $offset + strlen($last), $line);
        }

        // No import left: the line goes after declare(), or after the open tag, in its own block.
        $anchor = preg_match('/^declare\([^)]*\);\n/m', $config, $match, PREG_OFFSET_CAPTURE) === 1
            ? $match[0][1] + strlen($match[0][0])
            : (int) strpos($config, "\n") + 1;
        $rest = ltrim(substr($config, $anchor), "\n");

        return substr($config, 0, $anchor)."\n".$line."\n".$rest;
    }

    private static function insert(string $config, int $offset, string $line): string
    {
        return substr($config, 0, $offset).$line.substr($config, $offset);
    }
}
