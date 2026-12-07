<?php

use Best\Blueprint\Governance\PhpVersion;

it('takes the lowest allowed minor, never below the package minimum', function (?string $constraint, string $version) {
    expect(PhpVersion::lowest($constraint))->toBe($version);
})->with([
    'missing' => [null, '8.3'],
    'caret' => ['^8.4', '8.4'],
    'below the package' => ['^8.2', '8.3'],
    'range' => ['>=8.4 <9.0', '8.4'],
    'spaced upper bound' => ['>=8.3 < 8.5', '8.3'],
    'upper bound below the lower' => ['>=8.5 <= 8.4.99 || >=8.5', '8.5'],
    'either' => ['^8.5 || ^8.4', '8.4'],
    'tilde patch' => ['~8.5.1', '8.5'],
    'wildcard' => ['8.4.*', '8.4'],
    'garbage' => ['latest', '8.3'],
]);
