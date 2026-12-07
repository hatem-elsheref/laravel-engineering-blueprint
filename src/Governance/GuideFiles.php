<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Best\Blueprint\Support\Profile;
use Illuminate\Filesystem\Filesystem;

final class GuideFiles
{
    private const SKILLS = ['build-feature', 'review-change'];

    public function __construct(
        private readonly Filesystem $files,
        private readonly string $root,
        private readonly ProjectFiles $project,
    ) {}

    /** @return list<string> */
    public function write(GovernanceAnswers $answers, Profile $profile, bool $permissions): array
    {
        $topics = self::topics($answers->frontend, $profile, $permissions);
        $lines = [];

        foreach ($topics as $topic) {
            $lines[] = $this->project->put(".ai/guide/{$topic}", KitTemplate::source("guide/topics/{$topic}"));
        }

        foreach (self::SKILLS as $skill) {
            $skillText = KitTemplate::source("guide/skills/{$skill}/SKILL.md");
            $lines[] = $this->project->put(".ai/skills/{$skill}/SKILL.md", $skillText);

            if (in_array(Agent::Claude, $answers->agents, true)) {
                $lines[] = $this->project->put(".claude/skills/{$skill}/SKILL.md", $skillText);
            }
        }

        $lines[] = $this->markdown('AGENTS.md', KitTemplate::render(KitTemplate::source('guide/AGENTS.md'), [
            'topics' => KitTemplate::topics($topics),
            'checks' => KitTemplate::checks(),
        ]));

        foreach ($answers->agents as $agent) {
            foreach ($agent->adapters() as $path => $source) {
                $lines[] = str_ends_with($path, '.md')
                    ? $this->markdown($path, KitTemplate::source($source))
                    : $this->project->put($path, KitTemplate::source($source));
            }
        }

        return $lines;
    }

    /** @return list<string> paths under .ai/guide, in reading order */
    public static function topics(string $frontend, Profile $profile, bool $permissions): array
    {
        return array_map(fn (string $topic): string => $topic.'.md', array_values(array_filter([
            'structure', 'naming', 'routes-and-controllers', 'validation-and-authorization', 'database', 'performance',
            $frontend === 'api' ? 'api' : 'views',
            'security', 'testing', 'style', 'git',
            $profile->usesModules() ? 'optional/modules' : null,
            $profile->usesTenancy() ? 'optional/tenancy' : null,
            $profile->usesFeatures() ? 'optional/features-and-settings' : null,
            $permissions ? 'optional/permissions' : null,
        ])));
    }

    private function markdown(string $relative, string $contents): string
    {
        if (! $this->project->foreign($relative, $contents)) {
            return $this->project->put($relative, $contents);
        }

        $absolute = $this->root.'/'.$relative;
        $current = $this->files->get($absolute);
        $marked = MarkedBlock::apply($current, $contents);

        if ($marked === null) {
            return "edit by hand: {$relative} (blueprint markers are incomplete)";
        }

        if ($marked === $current) {
            return "unchanged {$relative}";
        }

        Write::atomic($this->files, $absolute, $marked);

        return "added the blueprint block to {$relative}";
    }
}
