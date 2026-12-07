<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class KitTemplate
{
    public static function source(string $relative): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2).'/kit/'.$relative);
    }

    /**
     * Replaces `{{ key }}` for the given keys only, so GitHub's `${{ … }}` stays literal.
     * A placeholder alone on its line that renders empty takes the line with it.
     *
     * @param  array<string, string>  $values
     */
    public static function render(string $template, array $values): string
    {
        foreach ($values as $key => $value) {
            $placeholder = '(?<!\$)\{\{ '.preg_quote($key, '/').' \}\}';

            if ($value === '') {
                $template = (string) preg_replace('/^'.$placeholder.'\r?\n/m', '', $template);
            }

            $template = (string) preg_replace('/'.$placeholder.'/', addcslashes($value, '\\$'), $template);
        }

        return $template;
    }

    /** @param  list<string>  $topics  paths under .ai/guide */
    public static function topics(array $topics): string
    {
        return implode("\n", array_map(fn (string $topic): string => "- `.ai/guide/{$topic}`", $topics));
    }

    public static function checks(): string
    {
        return "```bash\ncomposer check\ncomposer pr-size\n```";
    }
}
