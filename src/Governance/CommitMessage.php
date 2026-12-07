<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class CommitMessage
{
    private const SUBJECT = '/^(feat|fix|refactor|test|docs|chore|perf)(\([a-z0-9-]+\))?: \S.*$/';

    private const GIT_SUBJECTS = ['Merge ', 'Revert "', 'fixup! ', 'squash! ', 'amend! '];

    private const TRAILER = '/^(Co-Authored-By|Signed-off-by):/i';

    private const LIMIT = 72;

    /** @return list<string> */
    public static function errors(string $message): array
    {
        $lines = self::lines($message);

        if ($lines === []) {
            return ['Commit message is empty.'];
        }

        $subject = $lines[0];

        foreach (self::GIT_SUBJECTS as $prefix) {
            if (str_starts_with($subject, $prefix)) {
                return [];
            }
        }

        $errors = [];

        if (preg_match(self::SUBJECT, $subject) !== 1) {
            $errors[] = 'Subject must look like "feat: add trip cancellation": a type (feat, fix, refactor, test, docs, chore, perf), an optional (scope), a colon and a space.';
        }

        if (mb_strlen($subject) > self::LIMIT) {
            $errors[] = 'Subject is longer than 72 characters.';
        }

        if (str_ends_with($subject, '.')) {
            $errors[] = 'Subject ends with a period.';
        }

        if (isset($lines[1]) && trim($lines[1]) !== '') {
            $errors[] = 'Leave one blank line between the subject and the body.';
        }

        foreach (array_slice($lines, 1, preserve_keys: true) as $index => $line) {
            if (mb_strlen($line) > self::LIMIT) {
                $errors[] = sprintf('Line %d is longer than 72 characters.', $index + 1);
            }
        }

        return $errors;
    }

    /** @return list<string> */
    private static function lines(string $message): array
    {
        $lines = [];

        foreach (preg_split('/\r?\n/', $message) ?: [] as $line) {
            if (preg_match('/^# -+ >8 -+$/', $line) === 1) {
                break;
            }

            if (! str_starts_with($line, '#')) {
                $lines[] = rtrim($line);
            }
        }

        while ($lines !== [] && trim($lines[0]) === '') {
            array_shift($lines);
        }

        while (count($lines) > 1 && self::droppable($lines[count($lines) - 1])) {
            array_pop($lines);
        }

        return $lines;
    }

    private static function droppable(string $line): bool
    {
        return trim($line) === '' || preg_match(self::TRAILER, $line) === 1;
    }
}
