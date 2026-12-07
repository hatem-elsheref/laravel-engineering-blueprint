<?php

use Symfony\Component\Process\Process;

it('points to engineering:install and changes nothing', function (string ...$options) {
    $target = sys_get_temp_dir().'/leb-installer-'.uniqid();
    mkdir($target);
    touch($target.'/artisan');

    $process = new Process([__DIR__.'/../../bin/leb-install', $target, ...$options]);
    $process->run();

    expect($process->getExitCode())->toBe(1)
        ->and($process->getOutput())->toBe('')
        ->and($process->getErrorOutput())->toBe("bin/leb-install is replaced by: php artisan engineering:install (see docs/GOVERNANCE.md)\n")
        ->and(scandir($target))->toBe(['.', '..', 'artisan']);

    unlink($target.'/artisan');
    rmdir($target);
})->with([
    'no options' => [],
    'link agents' => ['--link-agents'],
    'global' => ['--global'],
]);
