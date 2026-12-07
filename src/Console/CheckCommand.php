<?php

declare(strict_types=1);

namespace Best\Blueprint\Console;

use Best\Blueprint\Governance\ChangedFiles;
use Best\Blueprint\Governance\GitFailed;
use Illuminate\Console\Command;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Console\Output\OutputInterface;

class CheckCommand extends Command
{
    private const BUDGET = 120;

    protected $signature = 'engineering:check
        {--dirty : Check only the changed files: Pint, Larastan on changed PHP files, pest --dirty}';

    protected $description = 'Run the project checks (composer check), or only those for the changed files';

    private float $startedAt;

    public function handle(): int
    {
        $this->startedAt = microtime(true);

        try {
            foreach ($this->steps() as $step) {
                $exitCode = $this->runStep($step);

                if ($exitCode !== 0) {
                    return $exitCode;
                }
            }
        } catch (GitFailed $failure) {
            $this->line('git failed: '.$failure->getMessage());

            return self::FAILURE;
        } catch (ProcessTimedOutException $timeout) {
            $this->writeOutput($timeout->result);

            return $this->timedOut();
        }

        return self::SUCCESS;
    }

    /** @return list<list<string>> */
    private function steps(): array
    {
        if (! $this->option('dirty')) {
            return [['composer', 'check']];
        }

        $files = ChangedFiles::php(base_path());
        $steps = [['vendor/bin/pint', '--test', '--dirty']];

        if ($files !== []) {
            $steps[] = ['vendor/bin/phpstan', 'analyse', '--no-progress', '--', ...$files];
        }

        $steps[] = ['vendor/bin/pest', '--dirty'];

        return $steps;
    }

    /** @param list<string> $command */
    private function runStep(array $command): int
    {
        $pending = Process::path(base_path())->forever();

        if ($this->option('dirty')) {
            $left = (int) ceil(self::BUDGET - (microtime(true) - $this->startedAt));

            if ($left < 1) {
                return $this->timedOut();
            }

            $pending->timeout($left);
        }

        $process = $pending->run($command);
        $this->writeOutput($process);

        return $process->exitCode() ?? 1;
    }

    private function writeOutput(ProcessResult $process): void
    {
        $this->output->write($process->output().$process->errorOutput(), false, OutputInterface::OUTPUT_RAW);
    }

    private function timedOut(): int
    {
        $this->line('Check timed out after '.self::BUDGET.' s.');

        return self::FAILURE;
    }
}
