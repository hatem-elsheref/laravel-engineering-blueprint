<?php

function kitFile(string $path): string
{
    return dirname(__DIR__, 3).'/kit/'.$path;
}

it('wires the Claude hooks to engineering:hook', function () {
    $settings = json_decode((string) file_get_contents(kitFile('adapters/claude-settings.json')), true, flags: JSON_THROW_ON_ERROR);

    expect($settings['hooks']['PostToolUse'][0]['matcher'])->toBe('Edit|Write|MultiEdit')
        ->and($settings['hooks']['PostToolUse'][0]['hooks'][0])->toBe(['type' => 'command', 'command' => 'php "$CLAUDE_PROJECT_DIR"/artisan engineering:hook format'])
        ->and($settings['hooks']['Stop'][0]['hooks'][0])->toBe(['type' => 'command', 'command' => 'php "$CLAUDE_PROJECT_DIR"/artisan engineering:hook stop', 'timeout' => 150]);
});

it('wires the Cursor hooks to engineering:hook', function () {
    $hooks = json_decode((string) file_get_contents(kitFile('adapters/cursor-hooks.json')), true, flags: JSON_THROW_ON_ERROR);

    expect($hooks)->toBe(['version' => 1, 'hooks' => [
        'afterFileEdit' => [['command' => 'php artisan engineering:hook format --agent=cursor']],
        'stop' => [['command' => 'php artisan engineering:hook stop --agent=cursor', 'timeout' => 150]],
    ]]);
});

it('ships an executable commit-msg hook', function () {
    expect(file_get_contents(kitFile('checks/commit-msg')))->toBe("#!/bin/sh\nexec php artisan engineering:hook commit-msg \"\$1\"\n")
        ->and(is_executable(kitFile('checks/commit-msg')))->toBeTrue();
});
