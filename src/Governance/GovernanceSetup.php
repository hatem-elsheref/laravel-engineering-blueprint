<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Best\Blueprint\Support\ConfigWriter;
use Best\Blueprint\Support\Profile;
use Illuminate\Filesystem\Filesystem;

final class GovernanceSetup
{
    public function __construct(private readonly Filesystem $files, private readonly ConfigWriter $config) {}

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
            ...$answers->frontend === 'api' ? (new CorsSetup($this->files, $root, $project))->run($answers) : [],
            ...$answers->gitHooks ? GitHooks::install($project, $root) : [],
            ...OldKit::report($root),
        ];
        $removed = $project->prune(self::prunable());
        $lines = [...$lines, ...$removed, ...$this->staleTopics($root, $removed)];

        RecordedAnswers::save($this->files, $root, $answers);

        return array_values(array_filter($lines, fn (string $line): bool => $line !== '' && ! str_starts_with($line, 'unchanged ')));
    }

    /**
     * @param  list<string>  $removed  prune's lines
     * @return list<string>
     */
    private function staleTopics(string $root, array $removed): array
    {
        $agents = $this->files->exists($root.'/AGENTS.md') ? $this->files->get($root.'/AGENTS.md') : '';
        $lines = [];

        foreach ($removed as $line) {
            $path = str_starts_with($line, 'removed .ai/guide/') ? substr($line, strlen('removed ')) : null;

            if ($path !== null && str_contains($agents, "`{$path}`")) {
                $lines[] = "edit by hand: AGENTS.md (lists {$path}, which was removed)";
            }
        }

        return $lines;
    }
}
