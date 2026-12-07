<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

use Illuminate\Console\OutputStyle;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

final class DirtyCheck
{
    private const SHOWN_LINES = 60;

    /** The last 60 lines of a failing `engineering:check --dirty`, or null when no PHP changed or it passed. */
    public static function failure(string $root): ?string
    {
        try {
            if (ChangedFiles::php($root) === []) {
                return null;
            }
        } catch (GitFailed) {
            return null;
        }

        $input = new ArrayInput(['--dirty' => true]);
        $input->setInteractive(false);
        $checkOutput = new BufferedOutput;

        if (Artisan::all()['engineering:check']->run($input, new OutputStyle($input, $checkOutput)) === 0) {
            return null;
        }

        $lines = preg_split('/\r?\n/', trim($checkOutput->fetch())) ?: [];

        return implode("\n", array_slice($lines, -self::SHOWN_LINES));
    }
}
