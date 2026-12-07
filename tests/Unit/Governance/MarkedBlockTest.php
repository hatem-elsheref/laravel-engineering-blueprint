<?php

use Best\Blueprint\Governance\MarkedBlock;

it('appends the block and keeps foreign text', function () {
    $result = MarkedBlock::apply("# Boost rules\n\nKeep me.\n", 'Our rules');

    expect($result)->toStartWith("# Boost rules\n\nKeep me.\n")
        ->and($result)->toContain("<!-- blueprint:start -->\nOur rules\n<!-- blueprint:end -->");
});

it('replaces only the block on re-run', function () {
    $first = MarkedBlock::apply("Before\n", 'v1')."\nAfter\n";
    $second = MarkedBlock::apply($first, 'v2');

    expect($second)->toContain('Before')->toContain('After')->toContain('v2')->not->toContain('v1')
        ->and(substr_count($second, 'blueprint:start'))->toBe(1);
});

it('is idempotent', function () {
    $once = MarkedBlock::apply("Foreign\n", 'Same');

    expect(MarkedBlock::apply($once, 'Same'))->toBe($once);
});
