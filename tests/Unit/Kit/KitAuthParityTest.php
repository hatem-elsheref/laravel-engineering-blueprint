<?php

it('does not claim package route_auth defaults to sanctum in kit markdown', function (): void {
    $root = dirname(__DIR__, 3);
    $forbidden = [
        'route_auth defaults to sanctum',
        'default route_auth is sanctum',
        '`route_auth` => `sanctum` globally',
    ];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root.'/kit', FilesystemIterator::SKIP_DOTS),
    );

    foreach ($iterator as $file) {
        if (! str_ends_with($file->getPathname(), '.md')) {
            continue;
        }

        $contents = file_get_contents($file->getPathname());
        $relative = substr($file->getPathname(), strlen($root) + 1);

        foreach ($forbidden as $phrase) {
            expect($contents)->not->toContain($phrase, $relative);
        }
    }
});
