<?php

it('documents production defaults in the new-app script', function (): void {
    $script = file_get_contents(__DIR__.'/../../bin/new-app');

    expect($script)
        ->toContain('--demo')
        ->toContain('route_auth')
        ->toContain('route_auth_web')
        ->toContain('--permissions')
        ->toContain('spatie/laravel-permission')
        ->toContain('laravel/sanctum');
});

it('requires the governance dev packages before engineering:install', function (string $script) {
    $source = file_get_contents(__DIR__.'/../../bin/'.$script);
    $install = strpos($source, 'engineering:install');

    expect($install)->toBeInt()
        ->and(strpos($source, 'larastan/larastan:^3'))->toBeInt()->toBeLessThan($install)
        ->and(strpos($source, 'pestphp/pest'))->toBeInt()->toBeLessThan($install);
})->with(['new-app', 'e2e']);

it('runs the installed checks in every e2e profile', function () {
    $source = file_get_contents(__DIR__.'/../../bin/e2e');

    expect($source)->not->toContain('php artisan test')
        ->and(substr_count($source, 'run "$app" composer check'))->toBe(5)
        ->and(substr_count($source, '"${GOVERNANCE[@]}"'))->toBe(substr_count($source, 'engineering:install --profile=') - 1)
        ->and($source)->toContain('GOVERNANCE=(--agents=claude,cursor --no-git-hooks -n)')
        ->and($source)->toContain('profile_governance()');
});
