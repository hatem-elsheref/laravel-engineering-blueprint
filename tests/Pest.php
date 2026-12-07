<?php

use Best\Blueprint\Permissions\PermissionsDetector;
use Best\Blueprint\Support\StubRenderer;
use Best\Blueprint\Tests\Fixtures\TestFeatures;
use Best\Blueprint\Tests\Fixtures\TestSettings;
use Best\Blueprint\Tests\SpatieTenancyTestCase;
use Best\Blueprint\Tests\SpatieTestCase;
use Best\Blueprint\Tests\TenancyTestCase;
use Best\Blueprint\Tests\TestCase;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;

pest()->extend(TestCase::class)->afterEach(fn () => removeGovernanceFiles())->in('Feature', 'Unit');
pest()->extend(TenancyTestCase::class)->afterEach(fn () => removeGovernanceFiles())->in('Tenancy');
pest()->extend(SpatieTestCase::class)->afterEach(fn () => removeGovernanceFiles())->in('Permissions');
pest()->extend(SpatieTenancyTestCase::class)->afterEach(fn () => removeGovernanceFiles())->in('PermissionsTenancy');

/*
 * engineering:install writes governance into the testbench app on every run. The files the skeleton ships
 * are read once, before any test, and put back after each test; everything governance adds is deleted.
 */
const TESTBENCH_APP = __DIR__.'/../vendor/orchestra/testbench-core/laravel';

$GLOBALS['testbenchOriginals'] ??= array_map(
    fn (string $path): ?string => is_file(TESTBENCH_APP.'/'.$path) ? (string) file_get_contents(TESTBENCH_APP.'/'.$path) : null,
    array_combine($shipped = ['composer.json', '.gitignore', '.env.example', 'config/cors.php'], $shipped),
);

if (isset(json_decode((string) $GLOBALS['testbenchOriginals']['composer.json'], true)['scripts']['check'])) {
    throw new RuntimeException('The testbench composer.json already has scripts.check: an earlier run left governance behind. Restore '.TESTBENCH_APP.'/composer.json first.');
}

function removeGovernanceFiles(): void
{
    $files = new Filesystem;

    foreach (['.ai', '.claude', '.cursor', '.git', '.github', '.githooks', 'tests/Arch', 'laravel-engineering-blueprint'] as $directory) {
        $files->deleteDirectory(TESTBENCH_APP.'/'.$directory);
    }

    $files->delete(array_map(fn (string $path): string => TESTBENCH_APP.'/'.$path, [
        'AGENTS.md', 'CLAUDE.md', 'GEMINI.md', 'phpstan.neon', 'pint.json', 'phpunit.xml', '.env',
    ]));

    foreach ($GLOBALS['testbenchOriginals'] as $path => $contents) {
        $absolute = TESTBENCH_APP.'/'.$path;

        if ($contents === null) {
            $files->delete($absolute);
        } elseif (! is_file($absolute) || file_get_contents($absolute) !== $contents) {
            file_put_contents($absolute, $contents);
        }
    }
}

/** Feature/setting tables from the package's own migration stubs, on the current default connection. */
function createFlagTables(): void
{
    (require __DIR__.'/../stubs/features-migration.stub')->up();
    (require __DIR__.'/../stubs/settings-migration.stub')->up();
}

function useTestFlags(): void
{
    require_once __DIR__.'/Fixtures/TestFeatures.php';
    require_once __DIR__.'/Fixtures/TestSettings.php';
    config()->set('blueprint.features', TestFeatures::class);
    config()->set('blueprint.settings', TestSettings::class);
}

/** Every file under the folders make:module / make:crud write to (base-relative path => contents). */
function crudOutputFiles(): array
{
    $files = [];

    foreach (['app/Modules', 'database/migrations', 'database/factories', 'resources/views', 'tests/Feature/Modules'] as $root) {
        if (! is_dir(base_path($root))) {
            continue;
        }

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path($root), FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            $relative = substr($file->getPathname(), strlen(base_path()) + 1);
            $files[$relative] = file_get_contents($file->getPathname());
        }
    }

    ksort($files);

    return $files;
}

/**
 * Compares what was written since $before with tests/Fixtures/crud-snapshots/<name>/ (migration timestamps
 * dropped from file names). UPDATE_CRUD_SNAPSHOTS=1 rewrites the snapshot instead.
 */
function assertCrudSnapshot(string $name, array $before): void
{
    $actual = [];

    foreach (array_diff_key(crudOutputFiles(), $before) as $path => $contents) {
        $actual[preg_replace('#/\d{4}_\d{2}_\d{2}_\d{6}_#', '/', $path)] = $contents;
    }

    ksort($actual);
    $dir = __DIR__.'/Fixtures/crud-snapshots/'.$name;

    if (getenv('UPDATE_CRUD_SNAPSHOTS')) {
        File::deleteDirectory($dir);

        foreach ($actual as $path => $contents) {
            File::ensureDirectoryExists(dirname("{$dir}/{$path}"));
            file_put_contents("{$dir}/{$path}", $contents);
        }
    }

    $expected = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $file) {
        $expected[substr($file->getPathname(), strlen($dir) + 1)] = file_get_contents($file->getPathname());
    }

    ksort($expected);

    expect(array_keys($actual))->toBe(array_keys($expected));

    foreach ($expected as $path => $contents) {
        expect($actual[$path])->toBe($contents, $path);
    }
}

/**
 * Writes the definitions classes engineering:install --permissions generates (app/Shared/Permissions) and loads
 * them. The classes stay loaded for the whole run; make:crud edits the files, never the loaded class.
 */
function makePermissionDefinitions(string ...$classes): void
{
    foreach ($classes ?: ['Permissions'] as $class) {
        $path = app_path("Shared/Permissions/{$class}.php");
        File::ensureDirectoryExists(dirname($path));
        file_put_contents($path, app(StubRenderer::class)->render('permissions-definitions.stub', [
            'namespace' => 'App\Shared\Permissions', 'class' => $class, 'side' => $class === 'CentralPermissions' ? 'central' : 'app',
        ]));
        require_once $path;
    }
}

/** Pretends spatie/laravel-permission 6.x is installed. */
function useOldSpatie(): void
{
    app()->instance(PermissionsDetector::class, new class extends PermissionsDetector
    {
        protected function installedVersion(): ?string
        {
            return 'v6.24.0';
        }
    });
}

/** The ways an installed spatie is refused, with the message each one prints. */
dataset('unsupported spatie', [
    'spatie <8' => [fn () => useOldSpatie(), 'spatie/laravel-permission 6.24.0 is not supported; permissions need ^8.0'],
    'teams mode' => [fn () => config()->set('permission.teams', true), 'spatie teams mode (permission.teams) is not supported'],
]);
