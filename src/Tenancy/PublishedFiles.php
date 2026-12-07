<?php

declare(strict_types=1);

namespace Best\Blueprint\Tenancy;

use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * The files tenancy:install publishes do not pass Pint's Laravel preset. They are formatted once,
 * right after publishing and before the installer edits them.
 */
final class PublishedFiles
{
    /** @return list<string> */
    public static function format(): array
    {
        $published = array_filter([
            config_path('tenancy.php'),
            ...(glob(database_path('migrations/*_create_tenants_table.php')) ?: []),
            ...(glob(database_path('migrations/*_create_domains_table.php')) ?: []),
        ], 'is_file');

        try {
            $pint = Process::path(base_path())->run([
                'vendor/bin/pint',
                ...array_map(fn (string $path): string => substr($path, strlen(base_path()) + 1), array_values($published)),
            ]);
        } catch (Throwable) {
            return [];
        }

        return $pint->successful() ? ['formatted the stancl/tenancy files with Pint'] : [];
    }
}
