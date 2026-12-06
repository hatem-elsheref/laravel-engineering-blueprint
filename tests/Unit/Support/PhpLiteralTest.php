<?php

use Best\Blueprint\Support\PhpLiteral;

it('renders a single-quoted literal that evaluates back to the same string', function (string $value): void {
    expect(eval('return '.PhpLiteral::singleQuoted($value).';'))->toBe($value);
})->with([
    'plain' => ['^[A-Z0-9]+$'],
    'regex class' => ['^\d+$'],
    'quote' => ["it's"],
    'backslash before quote' => ["x\\'y"],
    'double backslash' => ['a\\\\b'],
    'trailing backslash' => ['end\\'],
    'escaped slash' => ['a\/b'],
    'empty' => [''],
    'unicode' => ['ünï\d'],
]);

it('leaves a backslash before an ordinary character as written', function (): void {
    expect(PhpLiteral::singleQuoted('^\d+$'))->toBe("'^\\d+$'");
});
