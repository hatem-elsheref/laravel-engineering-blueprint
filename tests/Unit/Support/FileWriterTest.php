<?php

use Best\Blueprint\Support\FileWriter;
use Illuminate\Filesystem\Filesystem;

it('restores a replaced file and removes created ones when a later write fails', function (): void {
    $root = sys_get_temp_dir().'/leb-writer-'.uniqid('', true);
    mkdir($root.'/blocked', 0777, true);
    file_put_contents($root.'/existing.php', 'original');

    $writer = new FileWriter(new Filesystem);

    try {
        // The last path is a directory, so writing it fails after the first two were written.
        expect(fn () => $writer->write([
            $root.'/existing.php' => 'replaced',
            $root.'/new/file.php' => 'new',
            $root.'/blocked' => 'fails',
        ]))->toThrow(Exception::class);

        expect(file_get_contents($root.'/existing.php'))->toBe('original')
            ->and($root.'/new/file.php')->not->toBeFile()
            ->and($root.'/new')->not->toBeDirectory();
    } finally {
        (new Filesystem)->deleteDirectory($root);
    }
});
