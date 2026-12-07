<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class PhpstanPaths
{
    private const DEFAULT = ['app'];

    /** @return list<string> the `paths:` of phpstan.neon, else phpstan.neon.dist, else app */
    public static function of(string $root): array
    {
        foreach (['phpstan.neon', 'phpstan.neon.dist'] as $config) {
            if (is_file($root.'/'.$config)) {
                return self::read((string) file_get_contents($root.'/'.$config)) ?: self::DEFAULT;
            }
        }

        return self::DEFAULT;
    }

    /**
     * @param  list<string>  $files  relative to $root
     * @return list<string>
     */
    public static function keep(string $root, array $files): array
    {
        $paths = self::of($root);

        return array_values(array_filter($files, function (string $file) use ($paths): bool {
            foreach ($paths as $path) {
                if ($file === $path || str_starts_with($file, $path.'/')) {
                    return true;
                }
            }

            return false;
        }));
    }

    /** @return list<string> */
    private static function read(string $neon): array
    {
        if (preg_match('/^([ \t]+)paths:[ \t]*(.*)$/m', $neon, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return [];
        }

        $inline = trim(preg_replace('/\s#.*$/', '', $match[2][0]) ?? '');

        if (str_starts_with($inline, '[')) {
            return self::clean(explode(',', trim($inline, '[]')));
        }

        $items = [];
        $indent = strlen($match[1][0]);

        foreach (array_slice(explode("\n", substr($neon, $match[0][1])), 1) as $line) {
            if (trim($line) === '' || str_starts_with(ltrim($line), '#')) {
                continue;
            }

            if (strlen($line) - strlen(ltrim($line)) <= $indent || ! str_starts_with(ltrim($line), '- ')) {
                break;
            }

            $items[] = substr(ltrim($line), 2);
        }

        return self::clean($items);
    }

    /**
     * @param  list<string>  $items
     * @return list<string>
     */
    private static function clean(array $items): array
    {
        $paths = array_map(function (string $item): string {
            $path = trim(preg_replace('/\s#.*$/', '', $item) ?? '', " \t\"'");
            $path = str_replace('%currentWorkingDirectory%/', '', $path);

            return rtrim(str_starts_with($path, './') ? substr($path, 2) : $path, '/');
        }, $items);

        return array_values(array_filter($paths, fn (string $path): bool => $path !== ''));
    }
}
