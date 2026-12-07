<?php

use Best\Blueprint\Governance\ComposerScripts;

it('adds missing scripts and reports an existing different check', function () {
    $composer = json_encode([
        'name' => 'acme/app',
        'scripts' => ['test' => 'pest', 'check' => 'echo mine'],
        'extra' => ['laravel' => ['dont-discover' => []]],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    [$json, $lines] = ComposerScripts::add($composer, [
        'test' => 'pest',
        'check' => ['pint --test', 'pest'],
        'stan' => 'phpstan analyse',
    ]);

    $scripts = json_decode($json, true)['scripts'];

    expect($lines)->toBe(['edit by hand: composer.json scripts.check', 'added scripts.stan'])
        ->and(array_keys($scripts))->toBe(['test', 'check', 'stan'])
        ->and($scripts['check'])->toBe('echo mine')
        ->and($json)->toContain("\n    \"name\"")
        ->and($json)->not->toContain('\/');
});

it('creates the scripts section when missing', function () {
    [$json, $lines] = ComposerScripts::add('{"name": "acme/app"}', ['check' => 'pest']);

    expect(json_decode($json, true)['scripts'])->toBe(['check' => 'pest'])
        ->and($lines)->toBe(['added scripts.check']);
});
