<?php

declare(strict_types=1);

namespace Best\Blueprint\Console\Concerns;

use Best\Blueprint\Governance\Agent;
use Best\Blueprint\Governance\GovernanceAnswers;
use Best\Blueprint\Governance\RecordedAnswers;
use InvalidArgumentException;

trait AsksGovernance
{
    /**
     * The governance answers from the flags, then the questions, then the recorded answers or the defaults.
     * Null after printing a refusal.
     */
    private function governanceAnswers(): ?GovernanceAnswers
    {
        $recorded = RecordedAnswers::read(base_path());
        $interactive = $this->input->isInteractive();

        try {
            $gitHooks = $this->gitHooksAnswer($recorded['git_hooks'] ?? true, $interactive);

            $agents = $this->option('agents') ?? ($interactive
                ? (string) $this->ask('Which agents does the team use? ('.implode(', ', Agent::values()).')', implode(',', $recorded['agents'] ?? ['claude', 'cursor']))
                : implode(',', $recorded['agents'] ?? ['claude', 'cursor']));

            $frontend = $this->option('frontend') ?? ($interactive
                ? (string) $this->choice('Blade pages, or an API for a separate frontend or mobile app?', GovernanceAnswers::FRONTENDS, $recorded['frontend'] ?? 'blade')
                : $recorded['frontend'] ?? 'blade');

            $webUrls = self::commaList(implode(',', (array) $this->option('web-url')))
                ?: $this->recordedWebUrls($frontend, $recorded['web_urls'] ?? [], $interactive);

            return GovernanceAnswers::make(self::commaList($agents), $frontend, $webUrls, $gitHooks);
        } catch (InvalidArgumentException $refused) {
            $this->error($refused->getMessage());
            $this->line('Nothing was changed.');

            return null;
        }
    }

    private function gitHooksAnswer(bool $recorded, bool $interactive): bool
    {
        if ($this->option('git-hooks') && $this->option('no-git-hooks')) {
            throw new InvalidArgumentException('Choose --git-hooks or --no-git-hooks, not both.');
        }

        return match (true) {
            (bool) $this->option('git-hooks') => true,
            (bool) $this->option('no-git-hooks') => false,
            $interactive => $this->confirm('Install git hooks? This sets core.hooksPath in the local git config.', $recorded),
            default => $recorded,
        };
    }

    /**
     * @param  list<string>  $recorded
     * @return list<string>
     */
    private function recordedWebUrls(string $frontend, array $recorded, bool $interactive): array
    {
        if ($frontend !== 'api') {
            return [];
        }

        return $interactive
            ? self::commaList((string) $this->ask('Web frontend origins, comma-separated (empty for none)', implode(',', $recorded)))
            : $recorded;
    }

    /** @return list<string> */
    private static function commaList(string $answer): array
    {
        return array_values(array_filter(array_map('trim', explode(',', strtolower($answer)))));
    }
}
