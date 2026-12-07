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
        preg_match_all('/^use ([^;]+);$/m', $config, $imports, PREG_OFFSET_CAPTURE);

        foreach ($imports[1] as $i => [$class]) {
            if (strcasecmp($class, self::APP_TENANT) > 0) {
                $offset = $imports[0][$i][1];

                return substr($config, 0, $offset).'use '.self::APP_TENANT.";\n".substr($config, $offset);
            }
        }

        return (string) preg_replace('/^(declare\(strict_types=1\);\R|<\?php\R)/m', "$1\nuse ".self::APP_TENANT.";\n", $config, 1);
    }
}
