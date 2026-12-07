<?php

declare(strict_types=1);

namespace Best\Blueprint\Governance;

final class PhpunitSuite
{
    /** Adds the tests/Arch testsuite; null when the file has no single `<testsuites>` block to add it to. */
    public static function add(string $xml): ?string
    {
        if (substr_count($xml, '</testsuites>') !== 1 || preg_match('/^([ \t]*)<\/testsuites>/m', $xml, $closing, PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }

        if (str_contains($xml, '<directory>tests/Arch</directory>')) {
            return $xml;
        }

        $outer = $closing[1][0];
        $step = preg_match('/^([ \t]*)<testsuite[\s>]/m', $xml, $suite) === 1 && strlen($suite[1]) > strlen($outer)
            ? substr($suite[1], strlen($outer))
            : (str_contains($outer, "\t") ? "\t" : '    ');
        $eol = str_contains($xml, "\r\n") ? "\r\n" : "\n";

        $block = $outer.$step.'<testsuite name="Arch">'.$eol
            .$outer.$step.$step.'<directory>tests/Arch</directory>'.$eol
            .$outer.$step.'</testsuite>'.$eol;

        return substr_replace($xml, $block, $closing[0][1], 0);
    }
}
