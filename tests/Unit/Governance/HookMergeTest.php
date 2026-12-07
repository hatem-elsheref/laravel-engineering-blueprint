<?php

use Best\Blueprint\Governance\HookMerge;

function claudeHooks(): array
{
    return ['hooks' => ['Stop' => [['hooks' => [['type' => 'command', 'command' => 'php artisan engineering:check']]]]]];
}

it('keeps existing hooks and adds ours once', function () {
    $boost = [
        'permissions' => ['allow' => ['Bash(php artisan:*)']],
        'env' => new stdClass,
        'hooks' => ['Stop' => [['matcher' => '', 'hooks' => [['type' => 'command', 'command' => 'boost run']]]]],
    ];

    [$merged, $lines] = HookMerge::merge(json_encode($boost), claudeHooks());
    [$again] = HookMerge::merge($merged, claudeHooks());
    $decoded = json_decode($merged, true);

    expect($lines)->toBe([])
        ->and($decoded['permissions'])->toBe($boost['permissions'])
        ->and($merged)->toContain('"env": {}')
        ->and($decoded['hooks']['Stop'])->toHaveCount(2)
        ->and($decoded['hooks']['Stop'][0])->toBe($boost['hooks']['Stop'][0])
        ->and($again)->toBe($merged);
});

it('merges the flat cursor shape and keeps version', function () {
    $ours = ['version' => 1, 'hooks' => ['stop' => [['command' => 'php artisan engineering:check']]]];
    $theirs = ['version' => 1, 'hooks' => ['stop' => [['command' => 'other']], 'afterFileEdit' => [['command' => 'fmt']]]];

    [$merged] = HookMerge::merge(json_encode($theirs), $ours);
    $decoded = json_decode($merged, true);

    expect(array_column($decoded['hooks']['stop'], 'command'))->toBe(['other', 'php artisan engineering:check'])
        ->and($decoded['hooks']['afterFileEdit'])->toBe($theirs['hooks']['afterFileEdit'])
        ->and($decoded['version'])->toBe(1)
        ->and(HookMerge::merge($merged, $ours)[0])->toBe($merged);
});

it('creates hooks in empty settings', function () {
    [$merged] = HookMerge::merge('{}', claudeHooks());

    expect(json_decode($merged, true))->toBe(claudeHooks());
});

it('refuses invalid json', function () {
    expect(HookMerge::merge('{"a":,}', claudeHooks()))
        ->toBe(['{"a":,}', ['edit by hand: hooks, the settings file is not valid JSON']]);
});

it('refuses hooks that are not an object and leaves the file unchanged', function () {
    $settings = '{"hooks":"nope"}';

    expect(HookMerge::merge($settings, claudeHooks()))
        ->toBe([$settings, ['edit by hand: hooks']]);
});

it('skips an event that is not a list but still merges the others', function () {
    $settings = '{"hooks":{"Stop":"nope","Start":[]}}';
    $ours = ['hooks' => ['Stop' => [['command' => 'x']], 'Start' => [['command' => 'y']]]];

    [$merged, $lines] = HookMerge::merge($settings, $ours);
    $decoded = json_decode($merged, true);

    expect($lines)->toBe(['edit by hand: hooks.Stop'])
        ->and($decoded['hooks']['Stop'])->toBe('nope')
        ->and($decoded['hooks']['Start'])->toBe([['command' => 'y']]);
});

it('treats an event stored as an object as not a list', function () {
    [$merged, $lines] = HookMerge::merge('{"hooks":{"Stop":{"a":{"command":"x"}}}}', ['hooks' => ['Stop' => [['command' => 'z']]]]);

    expect($lines)->toBe(['edit by hand: hooks.Stop'])
        ->and(json_decode($merged, true)['hooks']['Stop'])->toBe(['a' => ['command' => 'x']]);
});

it('does not re-append an entry that has no command', function () {
    $ours = ['hooks' => ['Stop' => [['type' => 'prompt', 'prompt' => 'check']]]];

    [$once] = HookMerge::merge('{}', $ours);

    expect(HookMerge::merge($once, $ours)[0])->toBe($once);
});
