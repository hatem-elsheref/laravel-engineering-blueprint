<?php

use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

function guidePath(string $file = ''): string
{
    return dirname(__DIR__, 3).'/kit/guide/'.$file;
}

function adapterPath(string $file): string
{
    return dirname(__DIR__, 3).'/kit/adapters/'.$file;
}

/** @return list<string> */
function guideFiles(): array
{
    $topics = ['structure', 'naming', 'routes-and-controllers', 'validation-and-authorization', 'database',
        'performance', 'api', 'views', 'security', 'testing', 'style', 'git'];
    $optional = ['modules', 'tenancy', 'features-and-settings', 'permissions'];

    return [
        'AGENTS.md',
        ...array_map(fn (string $topic): string => "topics/{$topic}.md", $topics),
        ...array_map(fn (string $topic): string => "topics/optional/{$topic}.md", $optional),
        'skills/build-feature/SKILL.md',
        'skills/review-change/SKILL.md',
    ];
}

/** @return list<string> */
function adapterFiles(): array
{
    return ['CLAUDE.md', 'GEMINI.md', 'copilot-instructions.md', 'cursor-rule.mdc'];
}

/** @return list<string> */
function approvedExampleLines(string $markdown): array
{
    preg_match_all('/^```\w*\n(.*?)^```/ms', $markdown, $blocks);

    $lines = [];

    foreach ($blocks[1] as $block) {
        $approved = true;

        foreach (explode("\n", $block) as $line) {
            $approved = match (true) {
                str_contains($line, '✅') => true,
                str_contains($line, '❌') => false,
                default => $approved,
            };

            if ($approved) {
                $lines[] = $line;
            }
        }
    }

    return $lines;
}

it('keeps every file under its ceiling', function (string $file) {
    $ceiling = match (true) {
        $file === 'AGENTS.md' => 150,
        str_starts_with($file, 'skills/') => 100,
        default => 120,
    };

    expect(guidePath($file))->toBeFile()
        ->and(count(file(guidePath($file))))->toBeLessThanOrEqual($ceiling);
})->with(guideFiles());

it('ships no guide file that is not listed', function () {
    $shipped = collect(File::allFiles(guidePath()))
        ->map(fn (SplFileInfo $file): string => $file->getRelativePathname())
        ->sort()
        ->values()
        ->all();

    expect($shipped)->toBe(collect(guideFiles())->sort()->values()->all());
});

it('cuts each topic file from its code standard section', function () {
    $standard = file_get_contents(dirname(__DIR__, 3).'/docs/CODE-STANDARD.md');

    preg_match_all('/^## [^\n]*\(`([^`]+\.md)`\)\n(.*?)(?=^---$|\z)/ms', $standard, $sections, PREG_SET_ORDER);

    expect($sections)->toHaveCount(16);

    foreach ($sections as [, $file, $body]) {
        $topic = preg_replace('/\A# .*\n/', '', file_get_contents(guidePath("topics/{$file}")));

        expect(trim($topic))->toBe(trim($body), "topics/{$file} differs from CODE-STANDARD.md");
    }
});

it('lists every topic file in AGENTS.md', function () {
    $agents = file_get_contents(guidePath('AGENTS.md'));

    expect($agents)->toContain('{{ topics }}')->toContain('{{ checks }}');

    foreach (glob(guidePath('topics/*.md')) as $topic) {
        $name = basename($topic);

        if (in_array($name, ['api.md', 'views.md'], true)) {
            continue;
        }

        expect($agents)->toContain("`{$name}`");
    }
});

it('renders no placeholder but topics and checks', function (string $file) {
    preg_match_all('/\{\{\s*[\w.]+\s*\}\}/', file_get_contents($file), $matches);

    $expected = str_ends_with($file, 'guide/AGENTS.md') ? ['{{ topics }}', '{{ checks }}'] : [];

    expect($matches[0])->toBe($expected);
})->with(fn () => [
    ...array_map(guidePath(...), guideFiles()),
    ...array_map(adapterPath(...), adapterFiles()),
]);

it('has no generic names in approved example code and no emoji anywhere', function (string $file) {
    $markdown = file_get_contents(guidePath($file));
    $approved = implode("\n", approvedExampleLines($markdown));

    expect($approved)->not->toMatch('/\$data\b|\$result\b|Helper|Manager|Util/')
        ->and(str_replace(['✅', '❌'], '', $markdown))
        ->not->toMatch('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}]/u');
})->with(guideFiles());

it('adapters point to AGENTS.md', function (string $file) {
    $adapter = file_get_contents(adapterPath($file));

    expect($adapter)->toContain('AGENTS.md');

    preg_match_all('/`([^`\s]*[\/.][^`\s]*)`/', $adapter, $paths);

    foreach ($paths[1] as $path) {
        expect($path === 'AGENTS.md' || str_starts_with($path, '.ai/'))->toBeTrue("{$file} points to {$path}");
    }
})->with(adapterFiles());

it('keeps CLAUDE.md to the import and one line', function () {
    $lines = array_values(array_filter(file(adapterPath('CLAUDE.md'), FILE_IGNORE_NEW_LINES)));

    expect($lines)->toHaveCount(2)
        ->and($lines[0])->toBe('@AGENTS.md');
});

it('always applies the cursor rule', function () {
    expect(file_get_contents(adapterPath('cursor-rule.mdc')))
        ->toStartWith("---\n")
        ->toContain("\nalwaysApply: true\n");
});

it('keeps the finish rule in step with GOVERNANCE.md', function () {
    $governance = file_get_contents(dirname(__DIR__, 3).'/docs/GOVERNANCE.md');

    expect(preg_match('/^The guide\'s finish rule.*: `([^`]+)`$/m', $governance, $rule))->toBe(1)
        ->and($rule[1])->toContain('report them to the user')
        ->and(file_get_contents(guidePath('AGENTS.md')))->toContain("- {$rule[1]}\n")
        ->and(file_get_contents(guidePath('skills/build-feature/SKILL.md')))->toContain("- {$rule[1]}\n");
});
