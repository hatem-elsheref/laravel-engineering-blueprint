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
        ->and(substr_count($source, 'run "$app" composer check |'))->toBe(5)
        ->and(substr_count($source, '"${GOVERNANCE[@]}"'))->toBe(substr_count($source, 'engineering:install --profile=') - 1)
        ->and($source)->toContain('GOVERNANCE=(--agents=claude,cursor --no-git-hooks -n)')
        ->and($source)->toContain('profile_governance()');
});

it('checks what the governance e2e profile rejects by its message', function () {
    $source = file_get_contents(__DIR__.'/../../bin/e2e');

    expect($source)->toContain("expect_output \"\$app\" 'Too large: split this into smaller PRs.' php artisan engineering:pr-size --base=main")
        ->toContain("expect_output \"\$app\" 'Subject must look like' git commit -q -m \"Added stuff\"")
        ->toContain('.github/workflows/ci.yml')
        ->toContain("expect_output \"\$app\" 'should return string but returns int' composer check:dirty")
        ->toContain('leb-e2e-last.log');
});

it('generates a schema crud in a module profile', function () {
    expect(file_get_contents(__DIR__.'/../../bin/e2e'))
        ->toContain('type: enum')->toContain('type: text')->toContain('unique: true')->toContain('model: Product')
        ->toContain('make:crud Shop Review --api --open-policy --schema=review.yaml');
});
