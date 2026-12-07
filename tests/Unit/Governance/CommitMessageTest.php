<?php

use Best\Blueprint\Governance\CommitMessage;

it('accepts a valid message', function (string $message) {
    expect(CommitMessage::errors($message))->toBe([]);
})->with([
    'plain subject' => "feat: add trip cancellation\n",
    'scoped subject' => "fix(api): keep the session locale\n",
    'subject and body' => "fix: keep the locale\n\nThe session lost it after login.\n",
    'trailers' => "feat: add trip cancellation\n\nCo-Authored-By: Someone With A Very Long Name Indeed <someone.with.a.long.name@example.com>\nSigned-off-by: Another Person With A Long Name <another.person.long@example.com>\n",
    'comment lines' => "feat: add trip cancellation\n# Please enter the commit message for your changes. Lines starting with '#' are ignored, and an empty message aborts the commit.\n",
    'scissors' => "feat: add trip cancellation\n\n# ------------------------ >8 ------------------------\n# Do not modify or remove the line above.\ndiff --git a/app/Very/Long/Path/That/Goes/On/And/On/Trip.php b/app/Very/Long/Path/Trip.php\nAdded stuff.\n",
    'merge' => "Merge branch 'feature/some-branch-with-a-long-name' into main of the repository.\n",
    'revert' => "Revert \"feat: add trip cancellation\"\n\nThis reverts commit 0123456789abcdef0123456789abcdef01234567.\n",
    'fixup' => "fixup! feat: add trip cancellation\n",
    'squash' => "squash! feat: add trip cancellation\n",
    'amend' => "amend! feat: add trip cancellation\n",
]);

it('rejects an invalid message', function (string $message, string $error) {
    expect(CommitMessage::errors($message))->toContain($error);
})->with([
    'no type' => ["Added stuff\n", 'Subject must look like "feat: add trip cancellation": a type (feat, fix, refactor, test, docs, chore, perf), an optional (scope), a colon and a space.'],
    'long subject' => ['feat: '.str_repeat('a', 67)."\n", 'Subject is longer than 72 characters.'],
    'trailing period' => ["feat: add trip cancellation.\n", 'Subject ends with a period.'],
    'no blank line' => ["feat: add trip cancellation\nThe body starts here.\n", 'Leave one blank line between the subject and the body.'],
    'long body line' => ["feat: add trip cancellation\n\n".str_repeat('b', 73)."\n", 'Line 3 is longer than 72 characters.'],
    'empty' => ["# only a comment\n\n", 'Commit message is empty.'],
    'trailer is not the subject' => ["Co-Authored-By: Someone <someone@example.com>\n", 'Subject must look like "feat: add trip cancellation": a type (feat, fix, refactor, test, docs, chore, perf), an optional (scope), a colon and a space.'],
]);

it('accepts a subject of exactly 72 characters', function () {
    expect(CommitMessage::errors('feat: '.str_repeat('a', 66)))->toBe([]);
});

it('checks the body lines before the trailers', function () {
    $message = "feat: add trip cancellation\n\n".str_repeat('b', 73)."\n\nCo-Authored-By: Someone <someone@example.com>\n";

    expect(CommitMessage::errors($message))->toBe(['Line 3 is longer than 72 characters.']);
});
