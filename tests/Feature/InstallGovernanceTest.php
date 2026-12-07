<?php

use Best\Blueprint\Governance\DevPackages;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Testing\PendingCommand;

beforeEach(function () {
    File::delete(config_path('blueprint.php'));
    config()->set('blueprint.profile', null);
    file_put_contents(base_path('phpunit.xml'), laravelPhpunitXml());
});

afterEach(function () {
    File::delete([config_path('blueprint.php'), ...glob(config_path('blueprint.php.bak*'))]);
    File::deleteDirectory(app_path('Shared'));
    File::cleanDirectory(database_path('migrations'));
});

function governanceInstall(array $options = []): PendingCommand
{
    return test()->artisan('engineering:install', $options + ['--profile' => 'basic', '--no-interaction' => true]);
}

function laravelPhpunitXml(): string
{
    return <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
>
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/Unit</directory>
        </testsuite>
        <testsuite name="Feature">
            <directory>tests/Feature</directory>
        </testsuite>
    </testsuites>
</phpunit>

XML;
}

it('installs the guide, checks and adapters for the chosen agents only', function () {
    governanceInstall(['--agents' => 'claude,gemini'])
        ->expectsOutputToContain('created AGENTS.md')
        ->expectsOutputToContain('✓ Governance (agents: claude, gemini)')
        ->assertExitCode(0);

    foreach (['AGENTS.md', 'CLAUDE.md', 'GEMINI.md', '.claude/settings.json', '.ai/manifest.json',
        '.ai/guide/structure.md', '.ai/guide/views.md', '.ai/skills/build-feature/SKILL.md',
        '.claude/skills/build-feature/SKILL.md', '.claude/skills/review-change/SKILL.md',
        'tests/Arch/StandardTest.php', 'phpstan.neon', 'pint.json', '.github/workflows/blueprint.yml',
        '.github/pull_request_template.md'] as $path) {
        expect(base_path($path))->toBeFile();
    }

    foreach (['.cursor', '.github/copilot-instructions.md', '.ai/guide/api.md', '.ai/guide/optional'] as $path) {
        expect(file_exists(base_path($path)))->toBeFalse($path);
    }

    $agents = file_get_contents(base_path('AGENTS.md'));
    $composer = json_decode(file_get_contents(base_path('composer.json')), true);

    expect($agents)->toContain("- `.ai/guide/structure.md`\n")
        ->toContain("- `.ai/guide/views.md`\n")
        ->not->toContain('api.md`')
        ->toContain("```bash\ncomposer check\ncomposer pr-size\n```")
        ->not->toContain('{{')
        ->and(count(file(base_path('AGENTS.md'))))->toBeLessThanOrEqual(150)
        ->and($composer['scripts']['check:dirty'])->toBe('@php artisan engineering:check --dirty')
        ->and($composer['scripts']['pr-size'])->toBe('@php artisan engineering:pr-size')
        ->and($composer['scripts'])->toHaveKey('check')
        ->and(file_get_contents(base_path('.gitignore')))->toContain(".ai/.stop-blocks\n")
        ->and(file_get_contents(base_path('phpunit.xml')))->toContain("        <testsuite name=\"Arch\">\n            <directory>tests/Arch</directory>\n        </testsuite>\n    </testsuites>")
        ->and(file_get_contents(base_path('phpstan.neon')))->not->toContain('{{')->not->toContain('module-boundaries')
        ->and(file_get_contents(base_path('.github/workflows/blueprint.yml')))->toContain('${{ github.base_ref }}')
        ->and(file_get_contents(config_path('blueprint.php')))->toContain("'strict' => true,")
        ->and(file_get_contents(base_path('.claude/skills/build-feature/SKILL.md')))
        ->toBe(file_get_contents(base_path('.ai/skills/build-feature/SKILL.md')));
});

it('installs governance with the basic profile and nothing else', function () {
    governanceInstall()->assertExitCode(0);

    expect(is_dir(app_path('Modules')))->toBeFalse()
        ->and(is_dir(app_path('Shared')))->toBeFalse()
        ->and(glob(database_path('migrations/*')))->toBe([])
        ->and(is_dir(base_path('.cursor')))->toBeTrue()
        ->and(base_path('.cursor/rules/laravel-standard.mdc'))->toBeFile()
        ->and(base_path('.cursor/hooks.json'))->toBeFile();
});

it('adds the module topic and phpstan rules for a profile with modules', function () {
    governanceInstall(['--profile' => 'modular'])->assertExitCode(0);

    expect(base_path('.ai/guide/optional/modules.md'))->toBeFile()
        ->and(file_get_contents(base_path('AGENTS.md')))->toContain("- `.ai/guide/optional/modules.md`\n")
        ->and(file_get_contents(base_path('phpstan.neon')))
        ->toContain("includes:\n    - vendor/larastan/larastan/extension.neon\n    - vendor/best/laravel-engineering-blueprint/phpstan/blueprint-module-boundaries.neon\n\n");
});

it('keeps a Boost AGENTS.md and settings.json and adds our block and hooks once on two runs', function () {
    file_put_contents(base_path('AGENTS.md'), "<laravel-boost-guidelines>\nBoost rules\n</laravel-boost-guidelines>\n");
    File::ensureDirectoryExists(base_path('.claude'));
    file_put_contents(base_path('.claude/settings.json'), json_encode(['hooks' => ['Stop' => [
        ['hooks' => [['type' => 'command', 'command' => 'boost stop']]],
    ]]], JSON_PRETTY_PRINT)."\n");

    governanceInstall()->assertExitCode(0);
    $once = [file_get_contents(base_path('AGENTS.md')), file_get_contents(base_path('.claude/settings.json'))];
    governanceInstall()->assertExitCode(0);

    $agents = file_get_contents(base_path('AGENTS.md'));
    $settings = file_get_contents(base_path('.claude/settings.json'));

    expect($agents)->toStartWith("<laravel-boost-guidelines>\nBoost rules\n</laravel-boost-guidelines>\n")
        ->and(substr_count($agents, '<!-- blueprint:start -->'))->toBe(1)
        ->and($agents)->toContain('# Code standard')
        ->and($settings)->toContain('boost stop')
        ->and(substr_count($settings, 'php \\"$CLAUDE_PROJECT_DIR\\"/artisan engineering:hook stop'))->toBe(1)
        ->and(substr_count($settings, 'php \\"$CLAUDE_PROJECT_DIR\\"/artisan engineering:hook format'))->toBe(1)
        ->and([$agents, $settings])->toBe($once);
});

it('asks for a manual edit when the blueprint markers are incomplete', function () {
    $foreign = "# Ours\n<!-- blueprint:start -->\nhalf a block\n";
    file_put_contents(base_path('AGENTS.md'), $foreign);

    governanceInstall()
        ->expectsOutputToContain('edit by hand: AGENTS.md (blueprint markers are incomplete)')
        ->assertExitCode(0);

    expect(file_get_contents(base_path('AGENTS.md')))->toBe($foreign);
});

it('keeps an edited guide file and backs it up with --force', function () {
    governanceInstall()->assertExitCode(0);
    file_put_contents(base_path('.ai/guide/style.md'), "mine\n");

    governanceInstall()->expectsOutputToContain('kept (edited): .ai/guide/style.md')->assertExitCode(0);
    expect(file_get_contents(base_path('.ai/guide/style.md')))->toBe("mine\n");

    governanceInstall(['--force' => true])
        ->expectsOutputToContain('backed up .ai/guide/style.md to .ai/guide/style.md.bak, updated .ai/guide/style.md')
        ->assertExitCode(0);

    expect(file_get_contents(base_path('.ai/guide/style.md.bak')))->toBe("mine\n")
        ->and(file_get_contents(base_path('.ai/guide/style.md')))->not->toBe("mine\n");
});

it('refuses without larastan and writes nothing', function () {
    app()->instance(DevPackages::class, new DevPackages(fn (string $package): bool => $package !== 'larastan/larastan'));

    governanceInstall()
        ->expectsOutputToContain('Governance needs dev packages. Run: composer require --dev larastan/larastan:^3 pestphp/pest:^4')
        ->expectsOutputToContain('Nothing was changed.')
        ->assertExitCode(1);

    expect(file_exists(config_path('blueprint.php')))->toBeFalse()
        ->and(file_exists(base_path('.ai')))->toBeFalse()
        ->and(file_exists(base_path('AGENTS.md')))->toBeFalse();
});

it('writes cors only for the api frontend with credentials on the same root domain', function (array $options, ?string $credentials) {
    File::delete(config_path('cors.php'));
    config()->set('app.url', 'https://api.example.com');

    governanceInstall($options)->assertExitCode(0);

    if ($credentials === null) {
        expect(file_exists(config_path('cors.php')))->toBeFalse();

        return;
    }

    expect(file_get_contents(config_path('cors.php')))->toContain("'supports_credentials' => {$credentials},")
        ->and(file_get_contents(base_path('.env.example')))->toContain('CORS_ALLOWED_ORIGINS='.$options['--web-url'][0])
        ->and(base_path('.ai/guide/api.md'))->toBeFile()
        ->and(file_exists(base_path('.ai/guide/views.md')))->toBeFalse();
})->with([
    'blade' => [['--frontend' => 'blade'], null],
    'same root domain' => [['--frontend' => 'api', '--web-url' => ['https://app.example.com']], 'true'],
    'other domain' => [['--frontend' => 'api', '--web-url' => ['https://shop.other.com']], 'false'],
]);

it('writes cors with no allowed origins for the api frontend without web urls', function () {
    File::delete(config_path('cors.php'));

    governanceInstall(['--frontend' => 'api'])->expectsOutputToContain('created config/cors.php')->assertExitCode(0);

    expect(file_get_contents(config_path('cors.php')))->toContain("'supports_credentials' => false,")
        ->and(file_get_contents(base_path('.env.example')))->not->toContain('CORS_ALLOWED_ORIGINS');

    file_put_contents(config_path('cors.php'), "<?php\n\nreturn [];\n");
    File::delete(base_path('.ai/manifest.json'));

    governanceInstall(['--frontend' => 'api'])
        ->expectsOutputToContain('edit by hand: config/cors.php (paths api/*, sanctum/csrf-cookie; origins from CORS_ALLOWED_ORIGINS; supports_credentials false)')
        ->assertExitCode(0);

    expect(file_get_contents(config_path('cors.php')))->toBe("<?php\n\nreturn [];\n");
});

it('refuses bad answers before writing anything', function (array $options, string $error) {
    governanceInstall($options)
        ->expectsOutputToContain($error)
        ->expectsOutputToContain('Nothing was changed.')
        ->assertExitCode(1);

    expect(file_exists(config_path('blueprint.php')))->toBeFalse()
        ->and(file_exists(base_path('.ai')))->toBeFalse();
})->with([
    'agent' => [['--agents' => 'claude,vim'], 'Unknown agent "vim"'],
    'frontend' => [['--frontend' => 'spa'], 'Unknown frontend "spa"'],
    'http url' => [['--frontend' => 'api', '--web-url' => ['http://app.example.com']], '"http://app.example.com" is not a valid URL'],
    'wildcard url' => [['--frontend' => 'api', '--web-url' => ['https://*.example.com']], '"https://*.example.com" is not a valid URL'],
    'comma with a bad part' => [['--frontend' => 'api', '--web-url' => ['https://a.com,ftp://b.com']], '"ftp://b.com" is not a valid URL'],
]);

it('uses the recorded answers on a non-interactive re-run', function () {
    governanceInstall(['--agents' => 'codex', '--frontend' => 'api'])->assertExitCode(0);

    governanceInstall()->expectsOutputToContain('✓ Governance (agents: codex)')->assertExitCode(0);

    expect(file_exists(base_path('.ai/guide/views.md')))->toBeFalse();
});

it('reports an old kit', function () {
    File::ensureDirectoryExists(base_path('laravel-engineering-blueprint/kit/skills/leb-generate-crud'));
    File::ensureDirectoryExists(base_path('.cursor/skills'));
    symlink('../../laravel-engineering-blueprint/kit/skills/leb-generate-crud', base_path('.cursor/skills/leb-generate-crud'));

    governanceInstall()
        ->expectsOutputToContain('Old kit found: delete laravel-engineering-blueprint/, .cursor/skills/leb-generate-crud.')
        ->assertExitCode(0);

    expect(is_link(base_path('.cursor/skills/leb-generate-crud')))->toBeTrue();
});

it('writes the commit-msg hook but leaves git config alone outside a git repository', function () {
    governanceInstall()
        ->expectsOutputToContain('created .githooks/commit-msg')
        ->expectsOutputToContain('Not a git repository: run git config core.hooksPath .githooks after git init.')
        ->assertExitCode(0);

    expect(fileperms(base_path('.githooks/commit-msg')) & 0777)->toBe(0755);

    File::deleteDirectory(base_path('.githooks'));
    governanceInstall(['--no-git-hooks' => true])->assertExitCode(0);

    expect(file_exists(base_path('.githooks')))->toBeFalse();
});

it('asks to edit phpunit.xml by hand when it is missing', function () {
    File::delete(base_path('phpunit.xml'));

    governanceInstall()
        ->expectsOutputToContain('edit by hand: phpunit.xml (add the tests/Arch testsuite)')
        ->assertExitCode(0);
});

it('sets the CI php version from composer.json', function () {
    $composer = json_decode(file_get_contents(base_path('composer.json')), true);
    $composer['require']['php'] = '^8.4';
    file_put_contents(base_path('composer.json'), json_encode($composer, JSON_PRETTY_PRINT)."\n");

    governanceInstall()->assertExitCode(0);

    expect(file_get_contents(base_path('.github/workflows/blueprint.yml')))->toContain("php-version: '8.4'");
});

it('points git at the hooks in a git repository and keeps a hooks path already set', function () {
    $git = fn (string ...$arguments): string => trim(Process::path(base_path())->run(['git', ...$arguments])->throw()->output());
    $git('init', '--quiet');

    governanceInstall()->expectsOutputToContain('set git config core.hooksPath .githooks')->assertExitCode(0);
    expect($git('config', '--get', 'core.hooksPath'))->toBe('.githooks');

    $git('config', 'core.hooksPath', '.husky');
    governanceInstall()
        ->expectsOutputToContain('edit by hand: git config core.hooksPath is .husky; run .githooks/commit-msg from it')
        ->assertExitCode(0);
    expect($git('config', '--get', 'core.hooksPath'))->toBe('.husky');
});

it('removes the guide and adapter files an earlier answer wrote', function () {
    governanceInstall(['--frontend' => 'api', '--agents' => 'claude,cursor'])->assertExitCode(0);

    governanceInstall(['--frontend' => 'blade', '--agents' => 'claude'])
        ->expectsOutputToContain('removed .ai/guide/api.md')
        ->expectsOutputToContain('removed .cursor/rules/laravel-standard.mdc')
        ->doesntExpectOutputToContain('edit by hand: AGENTS.md')
        ->assertExitCode(0);

    expect(file_exists(base_path('.ai/guide/api.md')))->toBeFalse()
        ->and(file_exists(base_path('.cursor/rules')))->toBeFalse()
        ->and(base_path('.ai/guide/views.md'))->toBeFile()
        ->and(base_path('.cursor/hooks.json'))->toBeFile();
});

it('keeps an edited file that an earlier answer wrote', function () {
    governanceInstall(['--frontend' => 'api'])->assertExitCode(0);
    file_put_contents(base_path('.ai/guide/api.md'), "mine\n");
    file_put_contents(base_path('.ai/guide/notes.md'), "not ours\n");

    governanceInstall(['--frontend' => 'blade'])
        ->expectsOutputToContain('edit by hand: .ai/guide/api.md (no longer used)')
        ->assertExitCode(0);

    expect(file_get_contents(base_path('.ai/guide/api.md')))->toBe("mine\n")
        ->and(file_get_contents(base_path('.ai/guide/notes.md')))->toBe("not ours\n");
});

it('asks to edit an edited AGENTS.md that lists a removed topic', function () {
    governanceInstall(['--frontend' => 'api'])->assertExitCode(0);
    file_put_contents(base_path('AGENTS.md'), file_get_contents(base_path('AGENTS.md'))."\nOur notes.\n");

    governanceInstall(['--frontend' => 'blade'])
        ->expectsOutputToContain('kept (edited): AGENTS.md')
        ->expectsOutputToContain('removed .ai/guide/api.md')
        ->expectsOutputToContain('edit by hand: AGENTS.md (lists .ai/guide/api.md, which was removed)')
        ->assertExitCode(0);
});

it('leaves git config alone when .git/hooks holds hooks', function () {
    $git = fn (string ...$arguments) => Process::path(base_path())->run(['git', ...$arguments]);
    $git('init', '--quiet')->throw();
    file_put_contents(base_path('.git/hooks/pre-commit'), "#!/bin/sh\nexit 0\n");

    governanceInstall()
        ->expectsOutputToContain('created .githooks/commit-msg')
        ->expectsOutputToContain('edit by hand: .git/hooks has hooks; add .githooks/commit-msg to your hook manager')
        ->doesntExpectOutputToContain('set git config core.hooksPath')
        ->assertExitCode(0);

    expect(trim($git('config', '--get', 'core.hooksPath')->output()))->toBe('');
});

it('splits comma-separated web urls into origins', function () {
    File::delete(config_path('cors.php'));

    governanceInstall(['--frontend' => 'api', '--web-url' => ['https://a.com,https://b.com']])->assertExitCode(0);

    expect(file_get_contents(base_path('.env.example')))->toContain("CORS_ALLOWED_ORIGINS=https://a.com,https://b.com\n");
});

it('leaves foreign files the installer cannot merge to the developer', function () {
    $composer = json_decode(file_get_contents(base_path('composer.json')), true);
    $composer['scripts']['check'] = 'phpunit';
    file_put_contents(base_path('composer.json'), json_encode($composer, JSON_PRETTY_PRINT)."\n");
    file_put_contents(base_path('.env'), "CORS_ALLOWED_ORIGINS=https://old.example.com\n");
    $laravelCors = file_get_contents(config_path('cors.php'));

    governanceInstall(['--frontend' => 'api', '--web-url' => ['https://app.example.com']])
        ->expectsOutputToContain('edit by hand: composer.json scripts.check')
        ->expectsOutputToContain('edit by hand: .env CORS_ALLOWED_ORIGINS (have https://old.example.com, answered https://app.example.com)')
        ->expectsOutputToContain('edit by hand: config/cors.php (paths api/*, sanctum/csrf-cookie; origins from CORS_ALLOWED_ORIGINS; supports_credentials false)')
        ->assertExitCode(0);

    expect(json_decode(file_get_contents(base_path('composer.json')), true)['scripts']['check'])->toBe('phpunit')
        ->and(file_get_contents(base_path('.env')))->toBe("CORS_ALLOWED_ORIGINS=https://old.example.com\n")
        ->and(file_get_contents(config_path('cors.php')))->toBe($laravelCors);
});

it('merges our hooks into a foreign cursor hooks file', function () {
    File::ensureDirectoryExists(base_path('.cursor'));
    file_put_contents(base_path('.cursor/hooks.json'), json_encode(['version' => 1, 'hooks' => [
        'stop' => [['command' => 'npm run lint']],
    ]], JSON_PRETTY_PRINT)."\n");

    governanceInstall()->expectsOutputToContain('added hooks to .cursor/hooks.json')->assertExitCode(0);

    $hooks = json_decode(file_get_contents(base_path('.cursor/hooks.json')), true)['hooks'];

    expect(array_column($hooks['stop'], 'command'))->toBe(['npm run lint', 'php artisan engineering:hook stop --agent=cursor'])
        ->and(array_column($hooks['afterFileEdit'], 'command'))->toBe(['php artisan engineering:hook format --agent=cursor']);
});

it('leaves a commit-msg hook it did not write alone, mode included', function () {
    File::ensureDirectoryExists(base_path('.githooks'));
    file_put_contents(base_path('.githooks/commit-msg'), "#!/bin/sh\nexit 0\n");
    chmod(base_path('.githooks/commit-msg'), 0644);

    governanceInstall()->expectsOutputToContain('exists (not ours): .githooks/commit-msg')->assertExitCode(0);

    clearstatcache();
    expect(fileperms(base_path('.githooks/commit-msg')) & 0777)->toBe(0644);
});
