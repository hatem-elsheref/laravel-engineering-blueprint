<?php

use Best\Blueprint\Governance\PhpunitSuite;

it('adds the Arch suite in the file\'s own indentation', function (string $indent) {
    $xml = str_replace('    ', $indent, "<phpunit>\n    <testsuites>\n        <testsuite name=\"Unit\">\n            <directory>tests/Unit</directory>\n        </testsuite>\n    </testsuites>\n    <source/>\n</phpunit>\n");

    $edited = PhpunitSuite::add($xml);

    expect($edited)->toBe(str_replace('    ', $indent, "<phpunit>\n    <testsuites>\n        <testsuite name=\"Unit\">\n            <directory>tests/Unit</directory>\n        </testsuite>\n        <testsuite name=\"Arch\">\n            <directory>tests/Arch</directory>\n        </testsuite>\n    </testsuites>\n    <source/>\n</phpunit>\n"))
        ->and(PhpunitSuite::add($edited))->toBe($edited);
})->with(['spaces' => '    ', 'tabs' => "\t"]);

it('leaves a file it cannot read alone', function (string $xml) {
    expect(PhpunitSuite::add($xml))->toBeNull();
})->with([
    'no testsuites' => ["<phpunit>\n</phpunit>\n"],
    'empty testsuites' => ["<phpunit>\n    <testsuites/>\n</phpunit>\n"],
    'two blocks' => ["<testsuites>\n</testsuites>\n<testsuites>\n</testsuites>\n"],
]);
