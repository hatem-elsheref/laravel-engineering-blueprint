<?php

use Best\Blueprint\Governance\PhpstanPaths;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->project = sys_get_temp_dir().'/leb-phpstan-paths-'.bin2hex(random_bytes(4));
    File::ensureDirectoryExists($this->project);
});

afterEach(function () {
    File::deleteDirectory($this->project);
});

it('reads the paths of phpstan.neon', function (string $neon, array $paths) {
    file_put_contents($this->project.'/phpstan.neon', $neon);

    expect(PhpstanPaths::of($this->project))->toBe($paths);
})->with([
    'a block list' => ["includes:\n    - vendor/larastan/larastan/extension.neon\n\nparameters:\n    level: 6\n    paths:\n        - app\n        # - legacy\n        - src/\n    excludePaths:\n        - app/Old\n", ['app', 'src']],
    'an inline list' => ["parameters:\n  paths: [app, 'modules', \"./domain\"]\n  level: 6\n", ['app', 'modules', 'domain']],
    'the working directory' => ["parameters:\n    paths:\n        - %currentWorkingDirectory%/app\n", ['app']],
    'no paths' => ["parameters:\n    level: 6\n", ['app']],
]);

it('falls back to phpstan.neon.dist, then to app', function () {
    expect(PhpstanPaths::of($this->project))->toBe(['app']);

    file_put_contents($this->project.'/phpstan.neon.dist', "parameters:\n    paths:\n        - src\n");
    expect(PhpstanPaths::of($this->project))->toBe(['src']);

    file_put_contents($this->project.'/phpstan.neon', "parameters:\n    paths:\n        - app\n        - routes\n");
    expect(PhpstanPaths::of($this->project))->toBe(['app', 'routes']);
});

it('keeps only the files under the analysed paths', function () {
    file_put_contents($this->project.'/phpstan.neon', "parameters:\n    paths:\n        - app\n        - bootstrap/app.php\n");

    expect(PhpstanPaths::keep($this->project, [
        'app/Trip.php', 'apple/Trip.php', 'tests/Feature/TripTest.php', 'routes/web.php', 'bootstrap/app.php', 'app/Http/Controllers/TripController.php',
    ]))->toBe(['app/Trip.php', 'bootstrap/app.php', 'app/Http/Controllers/TripController.php']);
});
