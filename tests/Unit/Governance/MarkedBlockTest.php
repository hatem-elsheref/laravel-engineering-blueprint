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

it('refuses a start marker without an end and leaves the text alone', function () {
    $text = "Intro\n<!-- blueprint:start -->\nmy own notes\n";

    expect(MarkedBlock::apply($text, 'Ours'))->toBeNull();
});

it('refuses an end marker without a start', function () {
    expect(MarkedBlock::apply("Intro\n<!-- blueprint:end -->\n", 'Ours'))->toBeNull();
});

it('refuses an end marker that comes before the block', function () {
    $text = "<!-- blueprint:end -->\ntext\n<!-- blueprint:start -->\nold\n<!-- blueprint:end -->\n";

    expect(MarkedBlock::apply($text, 'Ours'))->toBeNull();
});

it('keeps windows line endings', function () {
    $once = MarkedBlock::apply("Line one\r\nLine two\r\n", "A\nB");

    expect(preg_match('/(?<!\r)\n/', $once))->toBe(0)
        ->and(MarkedBlock::apply($once, "A\nB"))->toBe($once);
});
