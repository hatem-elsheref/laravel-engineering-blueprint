<?php

use Best\Blueprint\Governance\HookMerge;

function claudeHooks(): array
{
    return ['hooks' => ['Stop' => [['hooks' => [['type' => 'command', 'command' => 'php artisan engineering:check']]]]]];
}

it('keeps existing hooks and adds ours once', function () {
    $boost = [
        'permissions' => ['allow' => ['Bash(php artisan:*)']],
        'env' => ['APP_ENV' => 'local'],
        'hooks' => ['Stop' => [['matcher' => '', 'hooks' => [['type' => 'command', 'command' => 'boost run']]]]],
    ];

    $merged = HookMerge::merge($boost, claudeHooks());
    $again = HookMerge::merge($merged, claudeHooks());

    expect($merged['permissions'])->toBe($boost['permissions'])
        ->and($merged['env'])->toBe($boost['env'])
        ->and($merged['hooks']['Stop'])->toHaveCount(2)
        ->and($merged['hooks']['Stop'][0])->toBe($boost['hooks']['Stop'][0])
        ->and($again)->toBe($merged);
});

it('merges the flat cursor shape and keeps version', function () {
    $ours = ['version' => 1, 'hooks' => ['stop' => [['command' => 'php artisan engineering:check']]]];
    $theirs = ['version' => 1, 'hooks' => ['stop' => [['command' => 'other']], 'afterFileEdit' => [['command' => 'fmt']]]];

    $merged = HookMerge::merge($theirs, $ours);

    expect(array_column($merged['hooks']['stop'], 'command'))->toBe(['other', 'php artisan engineering:check'])
        ->and($merged['hooks']['afterFileEdit'])->toBe($theirs['hooks']['afterFileEdit'])
        ->and($merged['version'])->toBe(1)
        ->and(HookMerge::merge($merged, $ours))->toBe($merged);
});

it('creates hooks in settings that have none', function () {
    expect(HookMerge::merge([], claudeHooks()))->toBe(claudeHooks());
});
