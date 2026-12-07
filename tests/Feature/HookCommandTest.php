<?php

use Best\Blueprint\Governance\Stdin;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

function fakeCheck(int $exitCode, string $output = 'FAILED tests/Feature/TripTest.php'): void
{
    $check = new class extends Command
    {
        protected $signature = 'engineering:check {--dirty}';

        public static int $exitCode = 0;

        public static string $printed = '';

        public static int $runs = 0;

        public function handle(): int
        {
            self::$runs++;
            $this->line(self::$printed);

            return self::$exitCode;
        }
    };
    $check::$exitCode = $exitCode;
    $check::$printed = $output;
    $check::$runs = 0;
    app(Kernel::class)->registerCommand($check);
    app()->instance('test.check', $check);
}

function checkRuns(): int
{
    return app('test.check')::$runs;
}

function fakeGitAndPint(string $status): void
{
    Process::preventStrayProcesses();
    Process::fake(fn (PendingProcess $process) => match ($process->command[1] ?? '') {
        'status' => Process::result($status),
        default => Process::result(),
    });
}

function hookInput(string $json): void
{
    $path = test()->project.'/.stdin.json';
    file_put_contents($path, $json);
    app()->instance(Stdin::class, new Stdin($path));
}

function stopBlocks(): string
{
    return (string) strtok((string) @file_get_contents(test()->project.'/.ai/.stop-blocks'), "\n");
}

/** Blocks three failing stops in one chain, then lets the fourth through. */
function escapeOnce(string $agent = 'claude'): void
{
    $chain = $agent === 'cursor' ? fn (int $stop) => json_encode(['status' => 'completed', 'loop_count' => $stop])
        : fn (int $stop) => json_encode(['stop_hook_active' => $stop > 0]);

    foreach (range(0, 3) as $stop) {
        hookInput($chain($stop));
        Artisan::call('engineering:hook', ['event' => 'stop', '--agent' => $agent]);
    }
}

beforeEach(function () {
    $this->project = sys_get_temp_dir().'/leb-hook-'.bin2hex(random_bytes(4));
    $this->originalBase = base_path();
    File::ensureDirectoryExists($this->project.'/app');
    app()->setBasePath($this->project);
    hookInput('{}');
});

afterEach(function () {
    app()->setBasePath($this->originalBase);
    File::deleteDirectory($this->project);
});

it('registers engineering:hook', function () {
    expect(array_keys(Artisan::all()))->toContain('engineering:hook');
});

it('allows the stop with no PHP changes', function () {
    fakeGitAndPint("?? README.md\0");
    fakeCheck(1);

    $this->artisan('engineering:hook', ['event' => 'stop'])->assertExitCode(0);

    expect(checkRuns())->toBe(0);
});

it('allows the stop when git fails', function () {
    Process::preventStrayProcesses();
    Process::fake(fn () => Process::result(exitCode: 128));
    fakeCheck(1);

    $this->artisan('engineering:hook', ['event' => 'stop'])->assertExitCode(0);
});

it('allows the stop when the check passes', function () {
    fakeGitAndPint(" M app/Trip.php\0");
    fakeCheck(0);

    $this->artisan('engineering:hook', ['event' => 'stop'])->assertExitCode(0);

    expect(checkRuns())->toBe(1);
});

it('blocks the stop with the last 60 lines of a failing check', function () {
    fakeGitAndPint(" M app/Trip.php\0");
    fakeCheck(1, implode("\n", array_map(fn (int $line) => sprintf('check line %03d', $line), range(1, 100))));

    $this->artisan('engineering:hook', ['event' => 'stop'])
        ->expectsOutputToContain('check line 041')
        ->expectsOutputToContain('check line 100')
        ->doesntExpectOutputToContain('check line 040')
        ->expectsOutputToContain('Fix these, then finish.')
        ->assertExitCode(2);
});

it('lets the 4th failure in a row through and resets the counter', function () {
    fakeGitAndPint(" M app/Trip.php\0");
    fakeCheck(1);

    hookInput('{"stop_hook_active": false}');
    $this->artisan('engineering:hook', ['event' => 'stop'])->assertExitCode(2);
    hookInput('{"stop_hook_active": true}');
    $this->artisan('engineering:hook', ['event' => 'stop'])->assertExitCode(2);
    $this->artisan('engineering:hook', ['event' => 'stop'])->assertExitCode(2);
    expect(stopBlocks())->toBe('3');

    $this->artisan('engineering:hook', ['event' => 'stop'])->assertExitCode(0);
    expect(stopBlocks())->toBe('0');

    $this->artisan('engineering:hook', ['event' => 'stop'])->assertExitCode(2);
});

it('lets an identical failure through at once in a new chain after the escape', function () {
    fakeGitAndPint(" M app/Trip.php\0");
    fakeCheck(1, "FAILED tests/Feature/TripTest.php\nDuration: 0.41s");
    escapeOnce();

    fakeCheck(1, "FAILED tests/Feature/TripTest.php\nDuration: 1.37s");
    hookInput('{"stop_hook_active": false}');
    $exitCode = Artisan::call('engineering:hook', ['event' => 'stop']);
    $answer = json_decode(Artisan::output(), true);

    expect($exitCode)->toBe(0)
        ->and($answer['systemMessage'])->toStartWith("Checks still failing, as when the agent last stopped after 3 blocked stops. The agent stopped anyway:\n")
        ->and($answer['systemMessage'])->toContain('FAILED tests/Feature/TripTest.php');
});

it('blocks a different failure in a new chain after the escape', function () {
    fakeGitAndPint(" M app/Trip.php\0");
    fakeCheck(1, 'FAILED tests/Feature/TripTest.php');
    escapeOnce();

    fakeCheck(1, 'FAILED tests/Feature/BookingTest.php');
    hookInput('{"stop_hook_active": false}');

    $this->artisan('engineering:hook', ['event' => 'stop'])->assertExitCode(2);
});

it('forgets the failure after a passing check', function () {
    fakeGitAndPint(" M app/Trip.php\0");
    fakeCheck(1);
    escapeOnce();

    fakeCheck(0);
    hookInput('{"stop_hook_active": false}');
    $this->artisan('engineering:hook', ['event' => 'stop'])->assertExitCode(0);

    fakeCheck(1);
    $this->artisan('engineering:hook', ['event' => 'stop'])->assertExitCode(2);
});

it('lets Cursor stop at once on an identical failure in a new chain', function () {
    fakeGitAndPint(" M app/Trip.php\0");
    fakeCheck(1);
    escapeOnce('cursor');

    hookInput('{"status": "completed", "loop_count": 0}');
    Artisan::call('engineering:hook', ['event' => 'stop', '--agent' => 'cursor']);

    expect(trim(Artisan::output()))->toBe('{}');
});

it('lets Cursor stop without a check when the run did not complete', function (string $status) {
    fakeGitAndPint(" M app/Trip.php\0");
    fakeCheck(1);
    hookInput(json_encode(['status' => $status, 'loop_count' => 0]));

    Artisan::call('engineering:hook', ['event' => 'stop', '--agent' => 'cursor']);

    expect(trim(Artisan::output()))->toBe('{}')->and(checkRuns())->toBe(0);
})->with(['aborted', 'error']);

it('starts a new Cursor chain when loop_count is 0', function () {
    fakeGitAndPint(" M app/Trip.php\0");
    fakeCheck(1);
    File::ensureDirectoryExists($this->project.'/.ai');
    file_put_contents($this->project.'/.ai/.stop-blocks', '3');
    hookInput('{"status": "completed", "loop_count": 0}');

    Artisan::call('engineering:hook', ['event' => 'stop', '--agent' => 'cursor']);

    expect(Artisan::output())->toContain('followup_message')->and(stopBlocks())->toBe('1');
});

it('tells the user when the 4th failing stop is let through', function () {
    fakeGitAndPint(" M app/Trip.php\0");
    fakeCheck(1);
    hookInput('{"stop_hook_active": true}');
    File::ensureDirectoryExists($this->project.'/.ai');
    file_put_contents($this->project.'/.ai/.stop-blocks', '3');

    $exitCode = Artisan::call('engineering:hook', ['event' => 'stop']);
    $answer = json_decode(Artisan::output(), true);

    expect($exitCode)->toBe(0)
        ->and($answer)->toBeArray()->toHaveKeys(['systemMessage'])
        ->and($answer)->not->toHaveKeys(['decision', 'continue'])
        ->and($answer['systemMessage'])->toStartWith("Checks still failing after 3 blocked stops. The agent stopped anyway:\n")
        ->and($answer['systemMessage'])->toContain('FAILED tests/Feature/TripTest.php');
});

it('prints nothing when the stop is allowed', function (string $status, int $checkExit) {
    fakeGitAndPint($status);
    fakeCheck($checkExit);

    $exitCode = Artisan::call('engineering:hook', ['event' => 'stop']);

    expect($exitCode)->toBe(0)->and(Artisan::output())->toBe('');
})->with([
    'no PHP changes' => ["?? README.md\0", 1],
    'a passing check' => [" M app/Trip.php\0", 0],
]);

it('blocks the stop on the real check output', function () {
    Process::preventStrayProcesses();
    Process::fake(fn (PendingProcess $process) => match ($process->command[1] ?? '') {
        'status' => Process::result(" M app/Trip.php\0"),
        'rev-parse' => Process::result("\n"),
        '--test' => Process::result('pint found app/Trip.php badly styled', exitCode: 1),
        default => Process::result(),
    });

    $this->artisan('engineering:hook', ['event' => 'stop'])
        ->expectsOutputToContain('pint found app/Trip.php badly styled')
        ->assertExitCode(2);
});

it('starts a new chain when stop_hook_active is false', function () {
    fakeGitAndPint(" M app/Trip.php\0");
    fakeCheck(1);
    File::ensureDirectoryExists($this->project.'/.ai');
    file_put_contents($this->project.'/.ai/.stop-blocks', '3');
    hookInput('{"stop_hook_active": false}');

    $this->artisan('engineering:hook', ['event' => 'stop'])->assertExitCode(2);

    expect(stopBlocks())->toBe('1');
});

it('resets the counter after a passing check', function () {
    fakeGitAndPint(" M app/Trip.php\0");
    fakeCheck(0);
    File::ensureDirectoryExists($this->project.'/.ai');
    file_put_contents($this->project.'/.ai/.stop-blocks', '2');
    hookInput('{"stop_hook_active": true}');

    $this->artisan('engineering:hook', ['event' => 'stop'])->assertExitCode(0);

    expect(stopBlocks())->toBe('');
});

it('answers Cursor with a followup message', function () {
    fakeGitAndPint(" M app/Trip.php\0");
    fakeCheck(1);

    $exitCode = Artisan::call('engineering:hook', ['event' => 'stop', '--agent' => 'cursor']);
    $answer = json_decode(Artisan::output(), true);

    expect($exitCode)->toBe(0)
        ->and($answer['followup_message'])->toContain('FAILED tests/Feature/TripTest.php')
        ->and($answer['followup_message'])->toEndWith('Fix these, then finish.');
});

it('answers Cursor with an empty object when the stop is allowed', function () {
    fakeGitAndPint("?? README.md\0");
    fakeCheck(1);

    $exitCode = Artisan::call('engineering:hook', ['event' => 'stop', '--agent' => 'cursor']);

    expect($exitCode)->toBe(0)->and(trim(Artisan::output()))->toBe('{}');
});

it('sends no blank lines when the failing output is empty', function () {
    fakeGitAndPint(" M app/Trip.php\0");
    fakeCheck(1, '');

    Artisan::call('engineering:hook', ['event' => 'stop', '--agent' => 'cursor']);

    expect(json_decode(Artisan::output(), true)['followup_message'])->toBe('Fix these, then finish.');
});

it('lets Cursor stop after 3 followups in a row', function () {
    fakeGitAndPint(" M app/Trip.php\0");
    fakeCheck(1);

    foreach (range(1, 3) as $attempt) {
        Artisan::call('engineering:hook', ['event' => 'stop', '--agent' => 'cursor']);
        expect(Artisan::output())->toContain('followup_message');
    }

    Artisan::call('engineering:hook', ['event' => 'stop', '--agent' => 'cursor']);
    expect(trim(Artisan::output()))->toBe('{}');
});

it('formats an edited PHP file inside the project', function (string $agent, string $json) {
    fakeGitAndPint('');
    file_put_contents($this->project.'/app/Trip.php', "<?php\n");
    hookInput(sprintf($json, $this->project.'/app/Trip.php'));

    $this->artisan('engineering:hook', ['event' => 'format', '--agent' => $agent])->assertExitCode(0);

    Process::assertRan(fn (PendingProcess $process) => $process->command === ['vendor/bin/pint', realpath($this->project.'/app/Trip.php')]);
})->with([
    'claude' => ['claude', '{"tool_input": {"file_path": "%s"}}'],
    'cursor' => ['cursor', '{"file_path": "%s"}'],
]);

it('does not format other files', function (string $path) {
    fakeGitAndPint('');
    file_put_contents($this->project.'/README.md', "# Trips\n");
    File::ensureDirectoryExists($this->project.'-sibling');
    file_put_contents($this->project.'-sibling/Trip.php', "<?php\n");
    symlink($this->project.'-sibling/Trip.php', $this->project.'/app/Linked.php');
    foreach (['vendor/acme/src/Trip.php', 'node_modules/acme/Trip.php', 'storage/framework/views/trip.php'] as $generated) {
        File::ensureDirectoryExists(dirname($this->project.'/'.$generated));
        file_put_contents($this->project.'/'.$generated, "<?php\n");
    }
    hookInput(json_encode(['tool_input' => ['file_path' => str_replace(['{project}', '{name}'], [$this->project, basename($this->project)], $path)]]));

    $this->artisan('engineering:hook', ['event' => 'format'])->assertExitCode(0);

    File::deleteDirectory($this->project.'-sibling');
    Process::assertNothingRan();
})->with([
    'not PHP' => ['{project}/README.md'],
    'a sibling folder' => ['{project}-sibling/Trip.php'],
    'escapes with ..' => ['{project}/../{name}-sibling/Trip.php'],
    'a link to outside' => ['{project}/app/Linked.php'],
    'missing' => ['{project}/app/Missing.php'],
    'no path' => [''],
    'vendor' => ['{project}/vendor/acme/src/Trip.php'],
    'node_modules' => ['{project}/node_modules/acme/Trip.php'],
    'storage' => ['{project}/storage/framework/views/trip.php'],
]);

it('exits 0 when Pint fails or the input is not JSON', function () {
    Process::preventStrayProcesses();
    Process::fake(fn () => Process::result(exitCode: 1));
    file_put_contents($this->project.'/app/Trip.php', "<?php\n");
    hookInput(json_encode(['tool_input' => ['file_path' => $this->project.'/app/Trip.php']]));

    $this->artisan('engineering:hook', ['event' => 'format'])->assertExitCode(0);

    hookInput('not json');
    $this->artisan('engineering:hook', ['event' => 'format'])->assertExitCode(0);
});

it('checks the commit message', function (string $message, int $exitCode) {
    file_put_contents($this->project.'/COMMIT_EDITMSG', $message);

    $this->artisan('engineering:hook', ['event' => 'commit-msg', 'file' => $this->project.'/COMMIT_EDITMSG'])->assertExitCode($exitCode);
})->with([
    'valid' => ["feat: add trip cancellation\n", 0],
    'invalid' => ["Added stuff\n", 1],
]);

it('prints the commit message errors', function () {
    file_put_contents($this->project.'/COMMIT_EDITMSG', "Added stuff.\n");

    $this->artisan('engineering:hook', ['event' => 'commit-msg', 'file' => $this->project.'/COMMIT_EDITMSG'])
        ->expectsOutputToContain('Subject ends with a period.')
        ->assertExitCode(1);
});

it('fails when the commit message file is missing', function () {
    $this->artisan('engineering:hook', ['event' => 'commit-msg', 'file' => $this->project.'/MISSING'])
        ->expectsOutputToContain('Commit message file not found')
        ->assertExitCode(1);
});

it('refuses an unknown event or agent', function (array $arguments) {
    $this->artisan('engineering:hook', $arguments)->assertExitCode(1);
})->with([
    'event' => [['event' => 'push']],
    'agent' => [['event' => 'stop', '--agent' => 'vim']],
]);
