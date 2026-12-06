<?php

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $this->target = sys_get_temp_dir().'/leb-installer-'.uniqid();
    mkdir($this->target);
    touch($this->target.'/artisan');
});

afterEach(function () {
    (new Filesystem)->deleteDirectory($this->target);
});

function runInstaller(string $target, string ...$options): Process
{
    $process = new Process([__DIR__.'/../../bin/leb-install', $target, ...($options === [] ? ['--link-agents'] : $options)]);
    $process->run();

    return $process;
}

it('links cursor skills to real folders', function () {
    expect(runInstaller($this->target)->getExitCode())->toBe(0)
        ->and(is_file($this->target.'/.cursor/skills/leb-generate-crud/SKILL.md'))->toBeTrue()
        ->and(is_file($this->target.'/.cursor/skills/laravel-engineering/SKILL.md'))->toBeTrue();
});

it('removes the old kit/stubs folder on reinstall', function () {
    mkdir($this->target.'/laravel-engineering-blueprint/kit/stubs', 0777, true);
    touch($this->target.'/laravel-engineering-blueprint/kit/stubs/model.stub');

    expect(runInstaller($this->target)->getExitCode())->toBe(0)
        ->and(is_dir($this->target.'/laravel-engineering-blueprint/kit/stubs'))->toBeFalse()
        ->and(is_file($this->target.'/laravel-engineering-blueprint/stubs/model.stub'))->toBeTrue();
});

it('backs up real folders instead of deleting them', function () {
    mkdir($this->target.'/.cursor/skills/leb-generate-crud', 0777, true);
    file_put_contents($this->target.'/.cursor/skills/leb-generate-crud/mine.md', 'keep me');

    expect(runInstaller($this->target)->getExitCode())->toBe(0)
        ->and(file_get_contents($this->target.'/.cursor/skills/leb-generate-crud.bak/mine.md'))->toBe('keep me')
        ->and(is_file($this->target.'/.cursor/skills/leb-generate-crud/SKILL.md'))->toBeTrue();
});

it('keeps every older backup', function () {
    $skill = $this->target.'/.cursor/skills/leb-generate-crud';

    foreach (['first', 'second'] as $version) {
        // A real folder where the installer wants its link (the link from the previous run is removed).
        if (is_link($skill)) {
            unlink($skill);
        }

        mkdir($skill, 0777, true);
        file_put_contents($skill.'/mine.md', $version);

        expect(runInstaller($this->target)->getExitCode())->toBe(0);
    }

    $backups = array_map(fn (string $dir) => file_get_contents($dir.'/mine.md'), glob($skill.'.bak*'));
    sort($backups);

    expect($backups)->toBe(['first', 'second']);
});

it('backs up an edited cursor rule instead of overwriting it', function () {
    mkdir($this->target.'/.cursor/rules', 0777, true);
    file_put_contents($this->target.'/.cursor/rules/laravel-engineering.mdc', 'my edits');

    expect(runInstaller($this->target)->getExitCode())->toBe(0)
        ->and(file_get_contents($this->target.'/.cursor/rules/laravel-engineering.mdc.bak'))->toBe('my edits')
        ->and(file_get_contents($this->target.'/.cursor/rules/laravel-engineering.mdc'))
        ->toBe(file_get_contents(__DIR__.'/../../kit/rules/cursor/laravel-engineering.mdc'));

    // A second run finds the rule unchanged and leaves no new backup.
    expect(runInstaller($this->target)->getExitCode())->toBe(0)
        ->and(glob($this->target.'/.cursor/rules/laravel-engineering.mdc.bak*'))->toHaveCount(1);
});

it('refuses a folder that is not a laravel project unless forced', function () {
    unlink($this->target.'/artisan');

    $refused = runInstaller($this->target);

    expect($refused->getExitCode())->toBe(1)
        ->and($refused->getOutput().$refused->getErrorOutput())->toContain('does not look like a Laravel project')
        ->and(is_dir($this->target.'/laravel-engineering-blueprint'))->toBeFalse()
        ->and(runInstaller($this->target, '--force')->getExitCode())->toBe(0);
});

it('fails when copying the bundle fails', function () {
    // A file where the docs folder should go makes the copy fail.
    mkdir($this->target.'/laravel-engineering-blueprint');
    touch($this->target.'/laravel-engineering-blueprint/docs');

    $process = runInstaller($this->target);

    expect($process->getExitCode())->not->toBe(0)
        ->and($process->getOutput())->not->toContain('done.');
});

it('needs a value for --only and --skip', function () {
    $process = runInstaller($this->target, '--only');

    expect($process->getExitCode())->toBe(1)
        ->and($process->getOutput().$process->getErrorOutput())->toContain('--only needs a value');
});

it('prints dry-run actions as it goes and changes nothing', function () {
    $process = runInstaller($this->target, '--dry-run', '--link-agents');

    expect($process->getExitCode())->toBe(0)
        ->and($process->getOutput())->toContain('[dry-run] mkdir -p')
        ->and($process->getOutput())->toContain('done. Open '.$this->target.'/laravel-engineering-blueprint/docs/CONSTITUTION.md')
        ->and(is_dir($this->target.'/laravel-engineering-blueprint'))->toBeFalse()
        ->and(is_dir($this->target.'/.cursor'))->toBeFalse();
});
