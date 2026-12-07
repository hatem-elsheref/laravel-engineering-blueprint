<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Best\Blueprint\Support\Profile;
use Illuminate\Filesystem\Filesystem;

final class CheckFiles
{
    private const SCRIPTS = [
        'check' => ['pint --test', 'phpstan analyse --no-progress --memory-limit=1G', 'pest --parallel'],
        'check:dirty' => '@php artisan engineering:check --dirty',
        'pr-size' => '@php artisan engineering:pr-size',
    ];

    private const MODULE_RULES = '    - vendor/best/laravel-engineering-blueprint/phpstan/blueprint-module-boundaries.neon';

    private const STOP_BLOCKS = '.ai/.stop-blocks';

    public function __construct(
        private readonly Filesystem $files,
        private readonly string $root,
        private readonly ProjectFiles $project,
    ) {}

    /** @return list<string> */
    public function write(Profile $profile): array
    {
        $composer = $this->read('composer.json');
        $workflow = str_replace(
            "php-version: '8.3'",
            "php-version: '".PhpVersion::fromComposer($composer ?? '')."'",
            KitTemplate::source('checks/blueprint.yml'),
        );

        return [
            $this->project->put('tests/Arch/StandardTest.php', KitTemplate::source('checks/StandardTest.php')),
            $this->phpstan($profile),
            $this->project->put('pint.json', KitTemplate::source('checks/pint.json')),
            $this->project->put('.github/workflows/blueprint.yml', $workflow),
            $this->project->put('.github/pull_request_template.md', KitTemplate::source('checks/pull_request_template.md')),
            ...$this->composerScripts($composer),
            $this->phpunit(),
            $this->gitignore(),
        ];
    }

    private function phpstan(Profile $profile): string
    {
        if (! $this->files->exists($this->root.'/phpstan.neon') && $this->files->exists($this->root.'/phpstan.neon.dist')) {
            return 'edit by hand: phpstan.neon.dist (include vendor/larastan/larastan/extension.neon, level 6, paths [app])';
        }

        return $this->project->put('phpstan.neon', KitTemplate::render(KitTemplate::source('checks/phpstan.neon'), [
            'moduleRules' => $profile->usesModules() ? self::MODULE_RULES : '',
        ]));
    }

    /** @return list<string> */
    private function composerScripts(?string $composer): array
    {
        if ($composer === null) {
            return ['edit by hand: composer.json (not found; add the check, check:dirty and pr-size scripts)'];
        }

        [$updated, $lines] = ComposerScripts::add($composer, self::SCRIPTS);

        if ($updated !== $composer) {
            Write::atomic($this->files, $this->root.'/composer.json', $updated);
        }

        return array_map(fn (string $line): string => str_replace('added scripts.', 'added composer.json scripts.', $line), $lines);
    }

    private function phpunit(): string
    {
        $xml = $this->read('phpunit.xml');
        $edited = $xml === null ? null : PhpunitSuite::add($xml);

        if ($edited === null) {
            return 'edit by hand: phpunit.xml (add the tests/Arch testsuite)';
        }

        if ($edited === $xml) {
            return 'unchanged phpunit.xml';
        }

        Write::atomic($this->files, $this->root.'/phpunit.xml', $edited);

        return 'added the tests/Arch testsuite to phpunit.xml';
    }

    private function gitignore(): string
    {
        $ignore = $this->read('.gitignore') ?? '';
        $listed = preg_match('/^\/?'.preg_quote(self::STOP_BLOCKS, '/').'\s*$/m', $ignore) === 1;

        if ($listed) {
            return 'unchanged .gitignore';
        }

        $eol = str_contains($ignore, "\r\n") ? "\r\n" : "\n";
        $separator = $ignore === '' || str_ends_with($ignore, "\n") ? '' : $eol;
        Write::atomic($this->files, $this->root.'/.gitignore', $ignore.$separator.self::STOP_BLOCKS.$eol);

        return 'added '.self::STOP_BLOCKS.' to .gitignore';
    }

    private function read(string $relative): ?string
    {
        return $this->files->exists($this->root.'/'.$relative) ? $this->files->get($this->root.'/'.$relative) : null;
    }
}
