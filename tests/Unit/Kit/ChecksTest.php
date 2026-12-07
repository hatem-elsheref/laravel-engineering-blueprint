<?php

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;
use Symfony\Component\Yaml\Yaml;

function checkFile(string $name): string
{
    return (string) file_get_contents(dirname(__DIR__, 3).'/kit/checks/'.$name);
}

/** @return array<string, mixed> */
function workflowStep(array $workflow, string $id): array
{
    return collect($workflow['jobs']['check']['steps'])->firstWhere('id', $id) ?? [];
}

/** @return list<string> */
function workflowRuns(array $workflow): array
{
    return array_values(array_filter(array_column($workflow['jobs']['check']['steps'], 'run')));
}

it('runs the checks and the PR size on every pull request', function () {
    $workflow = Yaml::parse(checkFile('blueprint.yml'));
    $steps = $workflow['jobs']['check']['steps'];

    expect($workflow['on'])->toHaveKey('pull_request')
        ->and($workflow['permissions'])->toBe(['contents' => 'read'])
        ->and($workflow['jobs']['check']['timeout-minutes'])->toBe(20)
        ->and($workflow['concurrency']['group'])->toContain('${{ github.workflow }}')
        ->and($steps[0])->toBe(['uses' => 'actions/checkout@v4', 'with' => ['fetch-depth' => 0]])
        ->and(array_column($steps, 'uses'))->toContain('shivammathur/setup-php@v2')
        ->and(workflowRuns($workflow))->toBe([
            workflowStep($workflow, 'secrets')['run'],
            'echo "dir=$(composer config cache-files-dir)" >> "$GITHUB_OUTPUT"',
            'cp .env.example .env',
            'composer install --no-interaction --prefer-dist --no-progress',
            'composer audit --no-interaction --abandoned=report',
            'php artisan key:generate',
            "if [ -f package-lock.json ]; then npm ci; else npm install; fi\nnpm run build\n",
            'composer check',
            'php artisan engineering:pr-size --base="origin/$BASE_REF"',
            workflowStep($workflow, 'commit-messages')['run'],
        ]);

    expect(workflowStep($workflow, 'pr-size')['env'])->toBe(['BASE_REF' => '${{ github.base_ref }}']);
});

it('scans the PR commits for secrets with a pinned, checksummed gitleaks', function () {
    $workflow = Yaml::parse(checkFile('blueprint.yml'));
    $step = workflowStep($workflow, 'secrets');

    expect($workflow['jobs']['check']['steps'][1])->toBe($step)
        ->and($step['env'])->toBe([
            'GITLEAKS_VERSION' => '8.30.1',
            'GITLEAKS_SHA256' => '551f6fc83ea457d62a0d98237cbad105af8d557003051f41f3e7ca7b3f2470eb',
            'BASE_REF' => '${{ github.base_ref }}',
            'HEAD_SHA' => '${{ github.event.pull_request.head.sha }}',
        ])
        ->and($step['run'])->toContain('sha256sum --check --strict')
        ->and($step['run'])->toContain('git --redact --no-banner --log-opts="origin/$BASE_REF..$HEAD_SHA" .')
        ->and($step['run'])->not->toContain('${{');
});

it('reports the PR size and commit messages even when an earlier check failed', function () {
    $workflow = Yaml::parse(checkFile('blueprint.yml'));
    $condition = "\${{ !cancelled() && steps.install.outcome == 'success' }}";

    expect(workflowStep($workflow, 'install')['if'])->toBe('${{ !cancelled() }}')
        ->and(workflowStep($workflow, 'pr-size')['if'])->toBe($condition)
        ->and(workflowStep($workflow, 'commit-messages')['if'])->toBe($condition);
});

it('checks the message of every commit in the PR', function () {
    $step = workflowStep(Yaml::parse(checkFile('blueprint.yml')), 'commit-messages');

    expect($step['env'])->toBe(['BASE_REF' => '${{ github.base_ref }}', 'HEAD_SHA' => '${{ github.event.pull_request.head.sha }}'])
        ->and($step['run'])->toContain('git rev-list "origin/$BASE_REF..$HEAD_SHA"')
        ->toContain('git log -1 --format=%B "$sha" > "$RUNNER_TEMP/commit-msg"')
        ->toContain('php artisan engineering:hook commit-msg "$RUNNER_TEMP/commit-msg"')
        ->toContain('Commit $sha has a bad message.')
        ->not->toContain('${{');
});

it('checks the commit loop in a shell', function () {
    $repo = sys_get_temp_dir().'/leb-ci-commits-'.bin2hex(random_bytes(4));
    mkdir($repo);
    $git = fn (string ...$arguments) => (new Process(['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.com', '-c', 'commit.gpgsign=false', ...$arguments], $repo))->mustRun()->getOutput();
    $git('init', '-q', '-b', 'main');
    $git('commit', '-q', '--allow-empty', '-m', 'chore: start');
    $git('update-ref', 'refs/remotes/origin/main', 'main');
    $git('commit', '-q', '--allow-empty', '-m', 'feat: add trips');
    $git('commit', '-q', '--allow-empty', '-m', 'Added stuff');
    $bad = trim($git('rev-parse', 'HEAD'));
    file_put_contents($repo.'/php', "#!/bin/sh\ngrep -q '^Added' \"\$4\" && exit 1\nexit 0\n");
    chmod($repo.'/php', 0755);
    mkdir($repo.'/tmp');

    $run = fn (string $head) => tap(new Process(['bash', '-e', '-o', 'pipefail', '-c', workflowStep(Yaml::parse(checkFile('blueprint.yml')), 'commit-messages')['run']], $repo, [
        'PATH' => $repo.':'.getenv('PATH'), 'BASE_REF' => 'main', 'HEAD_SHA' => $head, 'RUNNER_TEMP' => $repo.'/tmp',
    ]))->run();

    $failing = $run($bad);
    $passing = $run(trim($git('rev-parse', 'HEAD~1')));
    (new Filesystem)->deleteDirectory($repo);

    expect($failing->getExitCode())->toBe(1)
        ->and($failing->getOutput())->toContain("Commit {$bad} has a bad message.")
        ->and($passing->getExitCode())->toBe(0);
});

it('builds the front-end assets when the app has a package.json', function () {
    $steps = Yaml::parse(checkFile('blueprint.yml'))['jobs']['check']['steps'];
    $guarded = array_values(array_filter($steps, fn (array $step): bool => ($step['if'] ?? null) === "hashFiles('package.json') != ''"));

    expect(array_map(fn (array $step): string => $step['uses'] ?? $step['run'], $guarded))->toBe([
        'actions/setup-node@v4',
        'actions/cache@v4',
        "if [ -f package-lock.json ]; then npm ci; else npm install; fi\nnpm run build\n",
    ])
        ->and($guarded[0]['with'])->toBe(['node-version' => 22])
        ->and($guarded[1]['with'])->toBe([
            'path' => '~/.npm',
            'key' => "npm-\${{ runner.os }}-\${{ hashFiles('package-lock.json', 'package.json') }}",
            'restore-keys' => 'npm-${{ runner.os }}-',
        ]);
});

it('sets up PHP 8.3 and caches Composer downloads', function () {
    $steps = Yaml::parse(checkFile('blueprint.yml'))['jobs']['check']['steps'];

    expect(array_column($steps, 'with'))->toContain(['php-version' => '8.3', 'coverage' => 'none'])
        ->and(array_column($steps, 'uses'))->toContain('actions/cache@v4')
        ->and(checkFile('blueprint.yml'))->toContain('composer config cache-files-dir', "hashFiles('**/composer.lock')");
});

it('leaves no installer placeholders in the workflow', function () {
    expect(preg_replace('/\$\{\{.*?\}\}/', '', checkFile('blueprint.yml')))->not->toContain('{{');
});

it('ships an arch test that is valid PHP', function () {
    $process = new Process([PHP_BINARY, '-l', dirname(__DIR__, 3).'/kit/checks/StandardTest.php']);
    $process->run();

    expect($process->getExitCode())->toBe(0, $process->getOutput().$process->getErrorOutput());
});

it('arch-tests app and module code', function () {
    expect(checkFile('StandardTest.php'))->toContain(
        "arch()->preset()->laravel()->ignoring('App\\Modules')",
        'arch()->preset()->security()',
        "'var_dump'",
        "->expect('env')",
        'Illuminate\Support\Facades\DB',
        'Illuminate\Database\Eloquent\Builder',
        'Illuminate\Database\Query\Builder',
        'toExtend(FormRequest::class)',
        'toBeFinal()',
        'toImplement(ShouldQueue::class)',
        "->expect(\$module.'\\\\Controllers')",
        'not->toHavePublicMethodsBesides(',
        "->expect(\$module.'\\\\Mail')",
        "'/Modules/*'",
        'unguard',
    );
});

it('renders Larastan level 6, reading model casts, with and without the module-boundary rules', function (string $moduleRules, array $includes) {
    $neon = str_replace('{{ moduleRules }}', $moduleRules, checkFile('phpstan.neon'));

    expect(Yaml::parse($neon))->toBe([
        'includes' => $includes,
        'parameters' => ['level' => 6, 'paths' => ['app'], 'parseModelCastsMethod' => true],
    ]);
})->with([
    'no modules' => ['', ['vendor/larastan/larastan/extension.neon']],
    'modules' => [
        '    - vendor/best/laravel-engineering-blueprint/phpstan/blueprint-module-boundaries.neon',
        ['vendor/larastan/larastan/extension.neon', 'vendor/best/laravel-engineering-blueprint/phpstan/blueprint-module-boundaries.neon'],
    ],
]);

it('points the module rules at a file the package ships', function () {
    expect(dirname(__DIR__, 3).'/phpstan/blueprint-module-boundaries.neon')->toBeFile();
});

it('uses the laravel Pint preset', function () {
    expect(json_decode(checkFile('pint.json'), true, flags: JSON_THROW_ON_ERROR))->toBe(['preset' => 'laravel']);
});

it('asks every PR for what, why and how to test', function () {
    preg_match_all('/^## (.+)$/m', checkFile('pull_request_template.md'), $headings);

    expect($headings[1])->toBe(['What', 'Why', 'How to test']);
});

it('ships a cors config that reads its origins from the env', function () {
    $process = new Process([PHP_BINARY, '-l', dirname(__DIR__, 3).'/kit/checks/cors.php']);
    $process->run();

    expect($process->getExitCode())->toBe(0)
        ->and(substr_count(checkFile('cors.php'), "'supports_credentials' => false,"))->toBe(1)
        ->and(checkFile('cors.php'))->toContain("'allowed_origins' => array_values(array_filter(explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))))");
});
