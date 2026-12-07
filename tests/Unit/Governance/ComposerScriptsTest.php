<?php

use Best\Blueprint\Governance\ComposerScripts;

it('adds missing scripts and reports an existing different check', function () {
    $composer = "{\n    \"name\": \"acme/app\",\n    \"scripts\": {\"test\": \"pest\", \"check\": \"echo mine\"},\n    \"extra\": {}\n}\n";

    [$json, $lines] = ComposerScripts::add($composer, [
        'test' => 'pest',
        'check' => ['pint --test', 'pest'],
        'stan' => 'phpstan analyse',
        'path' => 'a/b',
    ]);

    $scripts = json_decode($json, true)['scripts'];

    expect($lines)->toBe(['edit by hand: composer.json scripts.check', 'added scripts.stan', 'added scripts.path'])
        ->and(array_keys($scripts))->toBe(['test', 'check', 'stan', 'path'])
        ->and($scripts['check'])->toBe('echo mine')
        ->and($json)->toContain('"extra": {}')
        ->and($json)->toContain('"a/b"')
        ->and($json)->toEndWith("}\n");
});

it('creates the scripts section when missing', function () {
    [$json, $lines] = ComposerScripts::add('{"name": "acme/app"}', ['check' => 'pest']);

    expect(json_decode($json, true)['scripts'])->toBe(['check' => 'pest'])
        ->and($lines)->toBe(['added scripts.check']);
});

it('refuses invalid json and returns it unchanged', function () {
    $broken = '{"name":"a/b",,}';

    expect(ComposerScripts::add($broken, ['check' => 'pest']))
        ->toBe([$broken, ['edit by hand: composer.json is not valid JSON']]);
});

it('refuses json that is not an object', function () {
    expect(ComposerScripts::add('[1]', ['check' => 'pest'])[1])
        ->toBe(['edit by hand: composer.json is not valid JSON']);
});

it('keeps empty objects and a two space indent', function () {
    $composer = "{\n  \"name\": \"a/b\",\n  \"extra\": {}\n}";

    [$json] = ComposerScripts::add($composer, ['check' => 'pest']);

    expect($json)->toContain("\n  \"extra\": {}")
        ->and($json)->toContain("\n    \"check\": \"pest\"")
        ->and($json)->not->toContain("\n    \"extra\"")
        ->and($json)->not->toEndWith("\n");
});

it('refuses a scripts section that is not an object', function () {
    $composer = '{"scripts": ["x"]}';

    expect(ComposerScripts::add($composer, ['check' => 'pest']))
        ->toBe([$composer, ['edit by hand: composer.json scripts']]);
});
