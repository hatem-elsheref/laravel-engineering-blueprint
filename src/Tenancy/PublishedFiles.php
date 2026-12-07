<?php

declare(strict_types=1);

namespace Best\Blueprint\Tenancy;

use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * The config and migrations tenancy:install publishes do not pass Pint's Laravel preset. Only the files
 * it created in this run are formatted, once, before the installer edits them; files that were already
 * there belong to the app.
 */
final class PublishedFiles
{
    /** @return list<string> paths relative to the app, of the files tenancy:install may publish */
    public static function existing(): array
    {
        $paths = array_filter([
            config_path('tenancy.php'),
            ...(glob(database_path('migrations/*_create_tenants_table.php')) ?: []),
            ...(glob(database_path('migrations/*_create_domains_table.php')) ?: []),
        ], 'is_file');

        return array_values(array_map(fn (string $path): string => substr($path, strlen(base_path()) + 1), $paths));
    }

    /**
     * @param  list<string>  $before  existing() before tenancy:install ran
     * @return list<string>
     */
    public static function format(array $before): array
    {
        $published = array_values(array_diff(self::existing(), $before));

        if ($published === []) {
            return [];
        }

        try {
            $formatted = Process::path(base_path())->run(['vendor/bin/pint', ...$published])->successful();
        } catch (Throwable) {
            $formatted = false;
        }

        return [$formatted
            ? 'formatted the stancl/tenancy files with Pint'
            : 'run vendor/bin/pint '.implode(' ', $published).' (the files stancl/tenancy published fail Pint)'];
    }
}
