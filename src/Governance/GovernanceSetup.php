<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Best\Blueprint\Support\ConfigWriter;
use Best\Blueprint\Support\Profile;
use Closure;
use Composer\InstalledVersions;
use Illuminate\Filesystem\Filesystem;

final class GovernanceSetup
{
    public const DEV_PACKAGES = 'Governance needs dev packages. Run: composer require --dev larastan/larastan:^3 pestphp/pest:^4';

    /** @var (Closure(string): bool)|null replaces Composer's lookup in tests */
    public static ?Closure $installed = null;

    public function __construct(private readonly Filesystem $files, private readonly ConfigWriter $config) {}

    public static function devPackagesMissing(): bool
    {
        $installed = self::$installed ?? fn (string $package): bool => InstalledVersions::isInstalled($package);

        return ! $installed('larastan/larastan') || ! $installed('pestphp/pest');
    }

    /**
     * Where a file from an earlier answer may be left behind. Never config/cors.php (removing it widens CORS)
     * or the commit-msg hook.
     *
     * @return list<string>
     */
    private static function prunable(): array
    {
        $adapters = array_merge(...array_map(fn (Agent $agent): array => array_keys($agent->adapters()), Agent::cases()));

        return ['.ai/guide/', '.claude/skills/', ...$adapters];
    }

    /** @return list<string> */
    public function run(GovernanceAnswers $answers, Profile $profile, bool $force, bool $permissions = false): array
    {
        $root = base_path();
        $project = new ProjectFiles($this->files, $root, $force);
        $recovered = $project->recovered();

        $lines = [
            ...$recovered === null ? [] : ["backed up an unreadable .ai/manifest.json to {$recovered}"],
            ...(new GuideFiles($this->files, $root, $project))->write($answers, $profile, $permissions),
            ...HookFiles::write($this->files, $root, $answers->agents),
            ...(new CheckFiles($this->files, $root, $project))->write($profile),
            $this->config->enableStrict(config_path('blueprint.php')),
            ...$answers->webUrls === [] ? [] : (new CorsSetup($this->files, $root, $project))->run($answers),
            ...$answers->gitHooks ? GitHooks::install($project, $root) : [],
            ...OldKit::report($root),
            ...$project->prune(self::prunable()),
        ];

        RecordedAnswers::save($this->files, $root, $answers);

        return array_values(array_filter($lines, fn (string $line): bool => $line !== '' && ! str_starts_with($line, 'unchanged ')));
    }
}
