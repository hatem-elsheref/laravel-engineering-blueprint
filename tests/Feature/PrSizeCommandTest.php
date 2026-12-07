<?php

declare(strict_types=1);

use Best\Blueprint\Governance\GitFailed;
use Best\Blueprint\Governance\PrSize;
use Best\Blueprint\Governance\UnknownBase;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

function git(string $repo, string ...$arguments): void
{
    $process = new Process(['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.com', '-c', 'commit.gpgsign=false', ...$arguments], $repo, ['GIT_CONFIG_NOSYSTEM' => '1']);
    $process->mustRun();
}

function put(string $repo, string $path, string $contents): void
{
    File::ensureDirectoryExists(dirname($repo.'/'.$path));
    file_put_contents($repo.'/'.$path, $contents);
}

function numberedLines(int $count): string
{
    return implode('', array_map(fn (int $line): string => "line {$line}\n", range(1, $count)));
}

beforeEach(function (): void {
    $this->repo = sys_get_temp_dir().'/leb-pr-size-'.bin2hex(random_bytes(4));
    $this->originalBase = base_path();
    File::ensureDirectoryExists($this->repo);
    git($this->repo, 'init', '-q', '-b', 'main');
    put($this->repo, 'README.md', "start\n");
    git($this->repo, 'add', '-A');
    git($this->repo, 'commit', '-q', '-m', 'chore: start');
    git($this->repo, 'checkout', '-q', '-b', 'topic');
    app()->setBasePath($this->repo);
});

afterEach(function (): void {
    app()->setBasePath($this->originalBase);
    File::deleteDirectory($this->repo);
});

it('registers engineering:pr-size', function (): void {
    expect(array_keys(Artisan::all()))->toContain('engineering:pr-size');
});

it('passes within the limits', function (): void {
    put($this->repo, 'app/One.php', numberedLines(20));
    git($this->repo, 'add', '-A');
    git($this->repo, 'commit', '-q', '-m', 'feat: one');

    $this->artisan('engineering:pr-size', ['--base' => 'main'])
        ->expectsOutput('PR size: 20 lines, 1 files (limit 300 / 10).')
        ->assertExitCode(0);
});

it('fails over the lines limit', function (): void {
    put($this->repo, 'app/Big.php', numberedLines(301));
    git($this->repo, 'add', '-A');
    git($this->repo, 'commit', '-q', '-m', 'feat: big');

    $this->artisan('engineering:pr-size', ['--base' => 'main'])
        ->expectsOutput('PR size: 301 lines, 1 files (limit 300 / 10).')
        ->expectsOutput('Too large: split this into smaller PRs.')
        ->expectsOutputToContain('app/Big.php')
        ->assertExitCode(1);
});

it('fails over the files limit', function (): void {
    foreach (range(1, 11) as $number) {
        put($this->repo, "app/File{$number}.php", "<?php\n");
    }
    git($this->repo, 'add', '-A');
    git($this->repo, 'commit', '-q', '-m', 'feat: many');

    $this->artisan('engineering:pr-size', ['--base' => 'main'])
        ->expectsOutput('PR size: 11 lines, 11 files (limit 300 / 10).')
        ->assertExitCode(1);
});

it('does not count excluded paths', function (): void {
    put($this->repo, 'app/One.php', numberedLines(5));
    put($this->repo, 'tests/Feature/OneTest.php', numberedLines(500));
    put($this->repo, 'composer.lock', numberedLines(500));
    put($this->repo, 'lang/ar.json', numberedLines(500));
    put($this->repo, 'database/migrations/2026_01_01_000000_create_x.php', numberedLines(500));
    git($this->repo, 'add', '-A');
    git($this->repo, 'commit', '-q', '-m', 'feat: one');

    $this->artisan('engineering:pr-size', ['--base' => 'main'])
        ->expectsOutput('PR size: 5 lines, 1 files (limit 300 / 10).')
        ->assertExitCode(0);
});

it('counts uncommitted and untracked files', function (): void {
    put($this->repo, 'README.md', "start\nmore\n");
    put($this->repo, 'staged.php', numberedLines(4));
    git($this->repo, 'add', 'staged.php');
    put($this->repo, 'untracked.php', numberedLines(3));
    put($this->repo, 'no-newline.php', "a\nb");
    put($this->repo, 'tests/Skipped.php', numberedLines(50));

    $measured = (new PrSize($this->repo, ['tests/**']))->measure('main');

    expect($measured['lines'])->toBe(1 + 4 + 3 + 2)
        ->and($measured['files'])->toEqualCanonicalizing(['README.md', 'staged.php', 'untracked.php', 'no-newline.php']);
});

it('counts a rename once', function (): void {
    put($this->repo, 'app/Old.php', numberedLines(40));
    git($this->repo, 'add', '-A');
    git($this->repo, 'commit', '-q', '-m', 'feat: old');
    git($this->repo, 'checkout', '-q', '-b', 'rename');
    git($this->repo, 'branch', '-f', 'base', 'topic');
    git($this->repo, 'mv', 'app/Old.php', 'app/New.php');

    $measured = (new PrSize($this->repo, []))->measure('base');

    expect($measured['files'])->toBe(['app/New.php'])->and($measured['lines'])->toBe(0);
});

it('counts a binary file as one file with no lines', function (): void {
    put($this->repo, 'logo.png', "\x89PNG\0\0\0binary");
    put($this->repo, 'staged.bin', "\0\1\2\3");
    git($this->repo, 'add', 'staged.bin');

    $measured = (new PrSize($this->repo, []))->measure('main');

    expect($measured['lines'])->toBe(0)->and($measured['files'])->toEqualCanonicalizing(['logo.png', 'staged.bin']);
});

it('refuses an unknown base', function (): void {
    $this->artisan('engineering:pr-size', ['--base' => 'origin/nowhere'])
        ->expectsOutput('Base origin/nowhere not found. Fetch it or pass --base.')
        ->assertExitCode(2);

    expect(fn () => (new PrSize($this->repo, []))->measure('origin/nowhere'))->toThrow(UnknownBase::class);
});

it('refuses a base without a merge base', function (): void {
    git($this->repo, 'checkout', '-q', '--orphan', 'unrelated');
    put($this->repo, 'other.txt', "x\n");
    git($this->repo, 'add', '-A');
    git($this->repo, 'commit', '-q', '-m', 'chore: unrelated');

    $this->artisan('engineering:pr-size', ['--base' => 'main'])
        ->expectsOutput('Base main not found. Fetch it or pass --base.')
        ->assertExitCode(2);
});

it('takes the limits from options over config', function (): void {
    put($this->repo, 'app/One.php', numberedLines(20));
    git($this->repo, 'add', '-A');
    git($this->repo, 'commit', '-q', '-m', 'feat: one');

    $this->artisan('engineering:pr-size', ['--base' => 'main', '--lines' => '10', '--files' => '2'])
        ->expectsOutput('PR size: 20 lines, 1 files (limit 10 / 2).')
        ->assertExitCode(1);
});

it('refuses limits that are not positive integers', function (string $option, string $value): void {
    $this->artisan('engineering:pr-size', ['--base' => 'main', $option => $value])
        ->expectsOutput("The {$option} option must be a positive integer.")
        ->assertExitCode(2);
})->with([['--lines', '0'], ['--lines', 'abc'], ['--files', '-3']]);

it('prints English output whatever the locale', function (): void {
    app()->setLocale('ar');
    put($this->repo, 'app/Big.php', numberedLines(301));

    $this->artisan('engineering:pr-size', ['--base' => 'main'])
        ->expectsOutput('PR size: 301 lines, 1 files (limit 300 / 10).')
        ->expectsOutput('Too large: split this into smaller PRs.')
        ->assertExitCode(1);

    app()->setLocale('en');
});

it('fails with exit 2 when git fails after the base check', function (): void {
    put($this->repo, 'app/One.php', "x\n");
    git($this->repo, 'config', 'diff.renameLimit', 'not-a-number');

    $this->artisan('engineering:pr-size', ['--base' => 'main'])
        ->expectsOutputToContain('git failed: ')
        ->assertExitCode(2);

    expect(fn () => (new PrSize($this->repo, []))->measure('main'))->toThrow(GitFailed::class);
});

it('excludes nested lang json and lock files', function (): void {
    put($this->repo, 'lang/vendor/pkg/ar.json', numberedLines(50));
    put($this->repo, 'packages/x/composer.lock', numberedLines(50));
    put($this->repo, 'app/One.php', "x\n");

    $measured = (new PrSize($this->repo, ['*.lock', 'lang/*.json']))->measure('main');

    expect($measured['files'])->toBe(['app/One.php']);
});

it('counts an unstaged deletion by its deleted lines', function (): void {
    put($this->repo, 'app/Gone.php', numberedLines(12));
    git($this->repo, 'add', '-A');
    git($this->repo, 'commit', '-q', '-m', 'feat: gone');
    git($this->repo, 'branch', '-f', 'base', 'topic');
    unlink($this->repo.'/app/Gone.php');

    expect((new PrSize($this->repo, []))->measure('base'))->toBe(['lines' => 12, 'files' => ['app/Gone.php']]);
});

it('counts a staged rename with an edit once', function (): void {
    put($this->repo, 'app/Old.php', numberedLines(40));
    git($this->repo, 'add', '-A');
    git($this->repo, 'commit', '-q', '-m', 'feat: old');
    git($this->repo, 'branch', '-f', 'base', 'topic');
    git($this->repo, 'mv', 'app/Old.php', 'app/New.php');
    put($this->repo, 'app/New.php', numberedLines(40)."extra\n");
    git($this->repo, 'add', '-A');

    expect((new PrSize($this->repo, []))->measure('base'))->toBe(['lines' => 1, 'files' => ['app/New.php']]);
});

it('counts paths with spaces and unicode', function (): void {
    put($this->repo, 'app/with space.php', "a\n");
    put($this->repo, 'app/ملف.php', "b\n");
    put($this->repo, 'app/café.php', "c\n");
    git($this->repo, 'add', 'app/café.php');

    $measured = (new PrSize($this->repo, []))->measure('main');

    expect($measured['lines'])->toBe(3)
        ->and($measured['files'])->toEqualCanonicalizing(['app/with space.php', 'app/ملف.php', 'app/café.php']);
});

it('counts a large untracked file by streaming', function (): void {
    put($this->repo, 'big.log', str_repeat("line\n", 5000).'tail');

    expect((new PrSize($this->repo, []))->measure('main')['lines'])->toBe(5001);
});

it('does not count JS lock files or built assets', function (): void {
    put($this->repo, 'package-lock.json', numberedLines(500));
    put($this->repo, 'pnpm-lock.yaml', numberedLines(500));
    put($this->repo, 'yarn.lock', numberedLines(500));
    put($this->repo, 'public/build/assets/app.js', numberedLines(500));
    put($this->repo, 'public/build/manifest.json', numberedLines(5));
    put($this->repo, 'app/One.php', numberedLines(5));

    $this->artisan('engineering:pr-size', ['--base' => 'main'])
        ->expectsOutput('PR size: 5 lines, 1 files (limit 300 / 10).')
        ->assertExitCode(0);
});

it('compares with origin/main by default', function (): void {
    put($this->repo, 'app/One.php', numberedLines(20));
    git($this->repo, 'add', '-A');
    git($this->repo, 'commit', '-q', '-m', 'feat: one');
    git($this->repo, 'update-ref', 'refs/remotes/origin/main', 'topic');

    $this->artisan('engineering:pr-size')
        ->expectsOutput('PR size: 0 lines, 0 files (limit 300 / 10).')
        ->assertExitCode(0);
});

it('falls back to the remote default branch, then main, then master', function (): void {
    put($this->repo, 'app/One.php', numberedLines(20));
    git($this->repo, 'add', '-A');
    git($this->repo, 'commit', '-q', '-m', 'feat: one');

    $this->artisan('engineering:pr-size')->expectsOutput('PR size: 20 lines, 1 files (limit 300 / 10).')->assertExitCode(0);

    git($this->repo, 'branch', '-m', 'main', 'master');
    $this->artisan('engineering:pr-size')->expectsOutput('PR size: 20 lines, 1 files (limit 300 / 10).')->assertExitCode(0);

    git($this->repo, 'update-ref', 'refs/remotes/origin/develop', 'topic');
    git($this->repo, 'symbolic-ref', 'refs/remotes/origin/HEAD', 'refs/remotes/origin/develop');
    $this->artisan('engineering:pr-size')->expectsOutput('PR size: 0 lines, 0 files (limit 300 / 10).')->assertExitCode(0);
});

it('refuses when no default base exists', function (): void {
    git($this->repo, 'branch', '-m', 'main', 'trunk');

    $this->artisan('engineering:pr-size')
        ->expectsOutput('No base found: tried origin/main, origin/HEAD, main and master. Fetch one or pass --base.')
        ->assertExitCode(2);
});
