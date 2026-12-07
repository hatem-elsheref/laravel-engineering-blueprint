<?php

use Best\Blueprint\Governance\ProjectFiles;
use Illuminate\Filesystem\Filesystem;

beforeEach(function () {
    $this->root = sys_get_temp_dir().'/leb-project-files-'.uniqid();
    mkdir($this->root, 0777, true);
});

afterEach(function () {
    (new Filesystem)->deleteDirectory($this->root);
});

function projectFiles(string $root, bool $force = false): ProjectFiles
{
    return new ProjectFiles(new Filesystem, $root, $force);
}

it('creates a new file, then reports identical content as unchanged', function () {
    expect(projectFiles($this->root)->put('.ai/guide/a.md', 'one'))->toBe('created .ai/guide/a.md')
        ->and(file_get_contents($this->root.'/.ai/guide/a.md'))->toBe('one')
        ->and(projectFiles($this->root)->put('.ai/guide/a.md', 'one'))->toBe('unchanged .ai/guide/a.md');
});

it('updates an owned file that was not edited', function () {
    projectFiles($this->root)->put('a.md', 'one');

    expect(projectFiles($this->root)->put('a.md', 'two'))->toBe('updated a.md')
        ->and(file_get_contents($this->root.'/a.md'))->toBe('two');
});

it('keeps an edited file without force', function () {
    projectFiles($this->root)->put('a.md', 'one');
    file_put_contents($this->root.'/a.md', 'mine');

    expect(projectFiles($this->root)->put('a.md', 'two'))->toBe('kept (edited): a.md')
        ->and(file_get_contents($this->root.'/a.md'))->toBe('mine');
});

it('backs up an edited file with force and never overwrites an earlier backup', function () {
    projectFiles($this->root)->put('a.md', 'one');
    file_put_contents($this->root.'/a.md', 'mine');

    expect(projectFiles($this->root, true)->put('a.md', 'two'))->toBe('backed up a.md to a.md.bak, updated a.md')
        ->and(file_get_contents($this->root.'/a.md.bak'))->toBe('mine')
        ->and(file_get_contents($this->root.'/a.md'))->toBe('two');

    file_put_contents($this->root.'/a.md', 'mine again');
    $line = projectFiles($this->root, true)->put('a.md', 'three');

    expect($line)->toMatch('/^backed up a\.md to a\.md\.bak\.\d{14}, updated a\.md$/')
        ->and(file_get_contents($this->root.'/a.md.bak'))->toBe('mine');
});

it('leaves a file it does not own untouched, even with force', function () {
    file_put_contents($this->root.'/a.md', 'theirs');

    expect(projectFiles($this->root, true)->put('a.md', 'two'))->toBe('exists (not ours): a.md')
        ->and(file_get_contents($this->root.'/a.md'))->toBe('theirs')
        ->and(file_exists($this->root.'/a.md.bak'))->toBeFalse();
});

it('shares the manifest between instances and never records the manifest itself', function () {
    projectFiles($this->root)->put('a.md', 'one');
    projectFiles($this->root)->put('b.md', 'two');

    $files = json_decode(file_get_contents($this->root.'/.ai/manifest.json'), true)['files'];

    expect(array_keys($files))->toBe(['a.md', 'b.md']);
});
