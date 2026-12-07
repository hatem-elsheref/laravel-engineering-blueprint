<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Process;

final class Git
{
    public function __construct(private readonly string $root) {}

    /**
     * @param  list<string>  $arguments
     *
     * @throws GitFailed with git's first error line
     */
    public function run(array $arguments): string
    {
        $process = $this->process($arguments);

        if ($process->failed()) {
            throw new GitFailed(trim(strtok(trim($process->errorOutput()), "\n") ?: 'exit '.$process->exitCode()));
        }

        return $process->output();
    }

    /** @param  list<string>  $arguments */
    public function output(array $arguments): ?string
    {
        $process = $this->process($arguments);

        return $process->successful() ? $process->output() : null;
    }

    /** @param  list<string>  $arguments */
    private function process(array $arguments): ProcessResult
    {
        return Process::path($this->root)->run(['git', ...$arguments]);
    }
}
