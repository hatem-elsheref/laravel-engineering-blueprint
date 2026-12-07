<?php

declare(strict_types=1);

namespace Best\Blueprint\Console;

use Best\Blueprint\Governance\PrSize;
use Best\Blueprint\Governance\UnknownBase;
use Illuminate\Console\Command;

class PrSizeCommand extends Command
{
    protected $signature = 'engineering:pr-size
        {--base=origin/main : Branch or ref the PR will merge into}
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

        $base = (string) $this->option('base');

        try {
            $size = (new PrSize(base_path(), (array) config('blueprint.pr_size.exclude', [])))->measure($base);
        } catch (UnknownBase) {
            $this->error(__('Base :ref not found. Fetch it or pass --base.', ['ref' => $base]));

            return 2;
        }

        $this->line(__('PR size: :lines lines, :files files (limit :line_limit / :file_limit).', [
            'lines' => $size['lines'],
            'files' => count($size['files']),
            'line_limit' => $lineLimit,
            'file_limit' => $fileLimit,
        ]));

        if ($size['lines'] <= $lineLimit && count($size['files']) <= $fileLimit) {
            return self::SUCCESS;
        }

        $this->line(__('Too large: split this into smaller PRs.'));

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
            $this->error(__('The --:option option must be a positive integer.', ['option' => $name]));

            return null;
        }

        return (int) $given;
    }
}
