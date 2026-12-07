<?php

declare(strict_types=1);

namespace Best\Blueprint\Console;

use Best\Blueprint\Governance\GitFailed;
use Best\Blueprint\Governance\PrSize;
use Best\Blueprint\Governance\UnknownBase;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class PrSizeCommand extends Command
{
    protected $signature = 'engineering:pr-size
        {--base= : Branch or ref the PR will merge into (default origin/main, else origin/HEAD, main or master)}
        {--lines= : Line limit (default blueprint.pr_size.lines)}
        {--files= : File limit (default blueprint.pr_size.files)}';

    protected $description = 'Check that the change against the base is small enough to review';

    public function handle(): int
    {
        $lineLimit = $this->limit('lines');
        $fileLimit = $this->limit('files');

        if ($lineLimit === null || $fileLimit === null) {
            return 2;
        }

        $prSize = new PrSize(base_path(), (array) config('blueprint.pr_size.exclude', []));
        $base = $this->option('base') ?? $prSize->defaultBase();

        if ($base === null) {
            $this->error('No base found: tried '.Str::of(implode(', ', PrSize::defaultBases()))->replaceLast(', ', ' and ').'. Fetch one or pass --base.');

            return 2;
        }

        try {
            $size = $prSize->measure((string) $base);
        } catch (UnknownBase) {
            $this->error("Base {$base} not found. Fetch it or pass --base.");

            return 2;
        } catch (GitFailed $failure) {
            $this->error('git failed: '.$failure->getMessage());

            return 2;
        }

        $this->line(sprintf('PR size: %d lines, %d files (limit %d / %d).', $size['lines'], count($size['files']), $lineLimit, $fileLimit));

        if ($size['lines'] <= $lineLimit && count($size['files']) <= $fileLimit) {
            return self::SUCCESS;
        }

        $this->line('Too large: split this into smaller PRs.');

        foreach ($size['files'] as $path) {
            $this->line('  '.$path);
        }

        return self::FAILURE;
    }

    private function limit(string $name): ?int
    {
        $given = $this->option($name);

        if ($given === null) {
            return (int) config('blueprint.pr_size.'.$name);
        }

        if (! ctype_digit((string) $given) || (int) $given < 1) {
            $this->error("The --{$name} option must be a positive integer.");

            return null;
        }

        return (int) $given;
    }
}
