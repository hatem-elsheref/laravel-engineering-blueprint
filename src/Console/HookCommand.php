<?php

declare(strict_types=1);

namespace Best\Blueprint\Console;

use Best\Blueprint\Governance\CommitMessage;
use Best\Blueprint\Governance\DirtyCheck;
use Best\Blueprint\Governance\EditedFile;
use Best\Blueprint\Governance\Stdin;
use Best\Blueprint\Governance\StopGate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

class HookCommand extends Command
{
    private const AGENTS = ['claude', 'cursor'];

    private const EVENTS = ['stop', 'format', 'commit-msg'];

    protected $signature = 'engineering:hook
        {event : stop, format or commit-msg}
        {file? : Commit message file, for commit-msg}
        {--agent=claude : claude or cursor}';

    protected $description = 'Run an agent or git hook: stop, format or commit-msg';

    public function handle(Stdin $stdin): int
    {
        $agent = (string) $this->option('agent');
        $event = (string) $this->argument('event');

        if (! in_array($agent, self::AGENTS, true) || ! in_array($event, self::EVENTS, true)) {
            $this->stderr('Usage: engineering:hook stop|format|commit-msg [file] [--agent=claude|cursor]');

            return self::FAILURE;
        }

        return match ($event) {
            'stop' => $this->stop($agent, $stdin->json()),
            'format' => $this->format($agent, $stdin->json()),
            default => $this->commitMessage(),
        };
    }

    /** @param array<string, mixed> $input */
    private function stop(string $agent, array $input): int
    {
        $gate = new StopGate(base_path('.ai/.stop-blocks'));

        if ($agent === 'claude' && ($input['stop_hook_active'] ?? false) !== true) {
            $gate->reset();
        }

        $failure = DirtyCheck::failure(base_path());

        if ($gate->decide($failure === null)) {
            return $this->allowStop($agent, $failure);
        }

        $message = ltrim($failure."\n\nFix these, then finish.");

        if ($agent === 'cursor') {
            $this->json(['followup_message' => $message]);

            return self::SUCCESS;
        }

        $this->stderr($message);

        return 2;
    }

    private function allowStop(string $agent, ?string $failure = null): int
    {
        if ($agent === 'cursor') {
            $this->output->writeln('{}', OutputInterface::OUTPUT_RAW);
        } elseif ($failure !== null) {
            $this->json(['systemMessage' => "Checks still failing after 3 blocked stops. The agent stopped anyway:\n{$failure}"]);
        }

        return self::SUCCESS;
    }

    /** @param array<string, string> $answer */
    private function json(array $answer): void
    {
        $this->output->writeln((string) json_encode($answer, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), OutputInterface::OUTPUT_RAW);
    }

    /** @param array<string, mixed> $input */
    private function format(string $agent, array $input): int
    {
        $file = EditedFile::phpInside(data_get($input, $agent === 'cursor' ? 'file_path' : 'tool_input.file_path'), base_path());

        if ($file === null) {
            return self::SUCCESS;
        }

        try {
            Process::path(base_path())->run(['vendor/bin/pint', $file]);
        } catch (Throwable) {
        }

        return self::SUCCESS;
    }

    private function commitMessage(): int
    {
        $file = (string) $this->argument('file');

        if ($file === '' || ! is_file($file)) {
            $this->stderr("Commit message file not found: {$file}");

            return self::FAILURE;
        }

        $errors = CommitMessage::errors((string) file_get_contents($file));

        foreach ($errors as $error) {
            $this->stderr($error);
        }

        return $errors === [] ? self::SUCCESS : self::FAILURE;
    }

    private function stderr(string $text): void
    {
        $this->output->getErrorStyle()->writeln(explode("\n", $text), OutputInterface::OUTPUT_RAW);
    }
}
