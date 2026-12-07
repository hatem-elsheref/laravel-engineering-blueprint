<?php

use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Process\FakeProcessResult;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\Exception\ProcessTimedOutException as SymfonyTimeout;
use Symfony\Component\Process\Process as SymfonyProcess;

/** @param array<string, mixed> $steps program => exit code, or a Throwable to throw */
function fakeSteps(string $status, array $steps = [], string $prefix = ''): void
{
    $ran = new ArrayObject;
    app()->instance('test.ran', $ran);
    Process::preventStrayProcesses();
    Process::fake(function (PendingProcess $process) use ($status, $steps, $prefix, $ran) {
        $ran[] = $process->command;
        $program = $process->command[0];

        if ($program === 'git') {
            return Process::result($process->command[1] === 'rev-parse' ? "{$prefix}\n" : $status);
        }

        $outcome = $steps[$program] ?? 0;

        return $outcome instanceof Throwable ? $outcome : Process::result("{$program} output", exitCode: $outcome);
    });
}

/** @return list<list<string>> */
function ranCommands(): array
{
    return app('test.ran')->getArrayCopy();
}

it('registers engineering:check', function () {
    expect(array_keys(Artisan::all()))->toContain('engineering:check');
});

it('skips phpstan when no PHP file changed', function () {
    fakeSteps("?? README.md\0 M composer.json\0");

    $this->artisan('engineering:check', ['--dirty' => true])->assertExitCode(0);

    expect(ranCommands())->toBe([
        ['git', 'rev-parse', '--show-prefix'],
        ['git', 'status', '--porcelain', '-z', '--untracked-files=all', '--', '.'],
        ['vendor/bin/pint', '--test', '--dirty'],
        ['vendor/bin/pest', '--dirty'],
    ]);
});

it('runs phpstan on the changed PHP files only', function () {
    fakeSteps(" M app/Trip.php\0?? app/New.php\0R  app/Renamed.php\0app/Old.php\0 D app/Gone.php\0D  app/Removed.php\0 M README.md\0");

    $this->artisan('engineering:check', ['--dirty' => true])->assertExitCode(0);

    expect(ranCommands()[3])->toBe(['vendor/bin/phpstan', 'analyse', '--no-progress', '--memory-limit=1G', '--', 'app/Trip.php', 'app/New.php', 'app/Renamed.php']);
});

it('passes paths relative to an app inside a larger repository', function () {
    fakeSteps("M  api/app/Trip.php\0M  web/app/Page.php\0", prefix: 'api/');

    $this->artisan('engineering:check', ['--dirty' => true])->assertExitCode(0);

    expect(ranCommands()[3])->toBe(['vendor/bin/phpstan', 'analyse', '--no-progress', '--memory-limit=1G', '--', 'app/Trip.php']);
});

it('passes phpstan only the changed files under its paths', function () {
    fakeSteps(" M app/Trip.php\0?? tests/Feature/TripTest.php\0 M routes/web.php\0 M config/app.php\0");

    $this->artisan('engineering:check', ['--dirty' => true])->assertExitCode(0);

    expect(ranCommands()[3])->toBe(['vendor/bin/phpstan', 'analyse', '--no-progress', '--memory-limit=1G', '--', 'app/Trip.php']);
});

it('skips phpstan when only tests changed', function () {
    fakeSteps("?? tests/Feature/TripTest.php\0 M tests/Pest.php\0");

    $this->artisan('engineering:check', ['--dirty' => true])->assertExitCode(0);

    expect(array_slice(ranCommands(), 2))->toBe([
        ['vendor/bin/pint', '--test', '--dirty'],
        ['vendor/bin/pest', '--dirty'],
    ]);
});

it('runs the steps without the variables artisan loaded from .env', function () {
    file_put_contents(base_path('.env'), "APP_ENV=local\n# a comment\nSESSION_DRIVER=database\nexport DB_CONNECTION=sqlite\n");
    fakeSteps(" M app/Trip.php\0");

    $this->artisan('engineering:check', ['--dirty' => true])->assertExitCode(0);

    Process::assertRan(fn (PendingProcess $process) => $process->command === ['vendor/bin/pest', '--dirty']
        && $process->environment === ['APP_ENV' => false, 'SESSION_DRIVER' => false, 'DB_CONNECTION' => false]);
});

it('stops at the first failure with its exit code', function () {
    fakeSteps(" M app/Trip.php\0", ['vendor/bin/pint' => 3]);

    $this->artisan('engineering:check', ['--dirty' => true])
        ->expectsOutputToContain('vendor/bin/pint output')
        ->assertExitCode(3);

    expect(ranCommands())->toHaveCount(3);
});

it('runs composer check without --dirty', function () {
    fakeSteps('', ['composer' => 1]);

    $this->artisan('engineering:check')->assertExitCode(1);

    expect(ranCommands())->toBe([['composer', 'check']]);
    Process::assertRan(fn (PendingProcess $process) => $process->command === ['composer', 'check'] && $process->timeout === null);
});

it('gives every step what is left of 120 seconds', function () {
    fakeSteps(" M app/Trip.php\0");

    $this->artisan('engineering:check', ['--dirty' => true])->assertExitCode(0);

    Process::assertRan(fn (PendingProcess $process) => $process->timeout > 0 && $process->timeout <= 120);
    Process::assertNotRan(fn (PendingProcess $process) => $process->timeout === null || $process->timeout > 120);
});

it('fails when the check times out', function () {
    $timeout = new ProcessTimedOutException(new SymfonyTimeout(new SymfonyProcess(['vendor/bin/pest']), 1), new FakeProcessResult(output: 'partial pest output'));
    fakeSteps(" M app/Trip.php\0", ['vendor/bin/pest' => $timeout]);

    $this->artisan('engineering:check', ['--dirty' => true])
        ->expectsOutputToContain('partial pest output')
        ->expectsOutputToContain('Check timed out after 120 s.')
        ->assertExitCode(1);
});

it('fails when git fails', function () {
    Process::preventStrayProcesses();
    Process::fake(fn () => Process::result(errorOutput: 'fatal: not a git repository', exitCode: 128));

    $this->artisan('engineering:check', ['--dirty' => true])
        ->expectsOutputToContain('git failed: fatal: not a git repository')
        ->assertExitCode(1);
});
