<?php

use Symfony\Component\Process\Process;
use Symfony\Component\Yaml\Yaml;

function checkFile(string $name): string
{
    return (string) file_get_contents(dirname(__DIR__, 3).'/kit/checks/'.$name);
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
            'echo "dir=$(composer config cache-files-dir)" >> "$GITHUB_OUTPUT"',
            'cp .env.example .env',
            'composer install --no-interaction --prefer-dist --no-progress',
            'php artisan key:generate',
            'composer check',
            'php artisan engineering:pr-size --base="origin/$BASE_REF"',
        ]);

    $prSize = end($steps);
    expect($prSize['env'])->toBe(['BASE_REF' => '${{ github.base_ref }}']);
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
