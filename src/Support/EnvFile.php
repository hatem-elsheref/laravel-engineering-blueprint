<?php

declare(strict_types=1);

namespace Best\Blueprint\Support;

use Illuminate\Filesystem\Filesystem;

/**
 * Adds keys to an existing .env file without rewriting values the user already has.
 */
final class EnvFile
{
    private const PLACEHOLDERS = ['', 'null', 'http://localhost'];

    public function __construct(private readonly Filesystem $files) {}

    /**
     * @param  array<string, string>  $values
     * @return list<string> output lines
     */
    public function merge(string $path, array $values): array
    {
        if (! $this->files->isFile($path)) {
            return [];
        }

        $original = $contents = $this->files->get($path);
        $eol = str_contains($contents, "\r\n") ? "\r\n" : "\n";
        $lines = [];

        foreach ($values as $key => $value) {
            $line = $key.'='.$this->format($value);

            if (preg_match('/^(export[ \t]+)?'.preg_quote($key, '/').'[ \t]*=[ \t]*([^\r\n]*)/m', $contents, $match, PREG_OFFSET_CAPTURE) !== 1) {
                $contents = rtrim($contents, "\r\n").($contents === '' ? '' : $eol).$line.$eol;
                $lines[] = "added {$key}";

                continue;
            }

            $have = trim($match[2][0], " \t\"'");

            if (in_array($have, self::PLACEHOLDERS, true)) {
                $contents = substr_replace($contents, $match[1][0].$line, $match[0][1], strlen($match[0][0]));
                $lines[] = "added {$key}";
            } elseif ($have !== $value) {
                $lines[] = 'edit by hand: '.basename($path)." {$key} (have {$have}, answered {$value})";
            }
        }

        if ($contents !== $original) {
            $this->files->put($path, $contents);
        }

        return $lines;
    }

    private function format(string $value): string
    {
        return preg_match('/[\s#"\'$\\\\]/', $value) === 1
            ? '"'.addcslashes($value, '"\\$').'"'
            : $value;
    }
}
