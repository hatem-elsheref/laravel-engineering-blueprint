<?php

declare(strict_types=1);

namespace Best\Blueprint\Support;

use Illuminate\Support\Collection;

/**
 * Registers a provider in bootstrap/providers.php like ServiceProvider::addProviderToBootstrapFile(),
 * but writes the file the way Pint's Laravel preset wants it: classes imported, unless the short
 * name is taken by an earlier one.
 */
final class BootstrapProviders
{
    public static function has(string $provider, ?string $path = null): bool
    {
        return in_array($provider, self::read($path ?? app()->getBootstrapProvidersPath()) ?? [], true);
    }

    public static function add(string $provider, ?string $path = null): bool
    {
        $path ??= app()->getBootstrapProvidersPath();
        $providers = self::read($path);

        if ($providers === null) {
            return false;
        }

        // Already registered: keep the file as written, comments and spreads included.
        if (in_array($provider, $providers, true)) {
            return true;
        }

        file_put_contents($path, self::render((new Collection($providers))->merge([$provider])->unique()->sort()->values()->all()));

        return true;
    }

    /** @return list<string>|null */
    private static function read(string $path): ?array
    {
        if (! file_exists($path)) {
            return null;
        }

        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($path, true);
        }

        return array_values(require $path);
    }

    /** @param  list<string>  $providers */
    private static function render(array $providers): string
    {
        $imports = [];
        $entries = [];

        foreach ($providers as $class) {
            $short = substr((string) strrchr('\\'.$class, '\\'), 1);
            $imported = str_contains($class, '\\') && ! isset($imports[strtolower($short)]);

            if ($imported) {
                $imports[strtolower($short)] = $class;
            }

            $entries[] = '    '.($imported ? $short : $class).'::class,';
        }

        usort($imports, strcasecmp(...));
        $uses = implode('', array_map(fn (string $class): string => "use {$class};\n", $imports));

        return "<?php\n\n".($uses === '' ? '' : $uses."\n")."return [\n".implode("\n", $entries).($entries === [] ? '' : "\n")."];\n";
    }
}
