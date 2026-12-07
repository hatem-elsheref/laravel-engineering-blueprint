<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Illuminate\Filesystem\Filesystem;

final class HookFiles
{
    /**
     * Merges each chosen agent's hooks into its settings file, keeping every hook already there.
     *
     * @param  list<Agent>  $agents
     * @return list<string>
     */
    public static function write(Filesystem $files, string $root, array $agents): array
    {
        $lines = [];

        foreach ($agents as $agent) {
            foreach ($agent->hooks() as $path => $source) {
                $absolute = $root.'/'.$path;
                $kit = KitTemplate::source($source);
                $exists = $files->exists($absolute);
                $current = $exists ? $files->get($absolute) : $kit;

                [$merged, $notes] = HookMerge::merge($current, (array) json_decode($kit, true));

                if (! $exists || $merged !== $current) {
                    Write::atomic($files, $absolute, $merged);
                }

                $lines[] = match (true) {
                    ! $exists => "created {$path}",
                    $merged !== $current => "added hooks to {$path}",
                    default => "unchanged {$path}",
                };

                foreach ($notes as $note) {
                    $lines[] = str_replace('edit by hand: ', "edit by hand: {$path} ", $note);
                }
            }
        }

        return $lines;
    }
}
