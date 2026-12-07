<?php

use Best\Blueprint\Governance\Manifest;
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

it('never overwrites a timestamped backup either', function () {
    projectFiles($this->root)->put('a.md', 'one');
    file_put_contents($this->root.'/a.md', 'mine');
    file_put_contents($this->root.'/a.md.bak', 'old backup');
    file_put_contents($this->root.'/a.md.bak.'.date('YmdHis'), 'taken');

    $line = projectFiles($this->root, true)->put('a.md', 'two');
    $taken = glob($this->root.'/a.md.bak.*');

    expect($taken)->toHaveCount(2)
        ->and(file_get_contents($this->root.'/a.md.bak'))->toBe('old backup')
        ->and(file_get_contents($this->root.'/a.md.bak.'.date('YmdHis')))->toBe('taken')
        ->and($line)->toStartWith('backed up a.md to a.md.bak.');
});

it('keeps a corrupt manifest as a backup and reports it', function () {
    mkdir($this->root.'/.ai');
    file_put_contents($this->root.'/.ai/manifest.json', '{not json');

    $files = projectFiles($this->root);

    expect($files->recovered())->toBe('.ai/manifest.json.bak')
        ->and(file_exists($this->root.'/.ai/manifest.json.bak'))->toBeFalse()
        ->and($files->put('a.md', 'one'))->toBe('created a.md')
        ->and(file_get_contents($this->root.'/.ai/manifest.json.bak'))->toBe('{not json');
});

it('leaves no temp files behind', function () {
    projectFiles($this->root)->put('a.md', 'one');
    projectFiles($this->root)->put('a.md', 'two');

    expect(array_values(array_diff(scandir($this->root), ['.', '..', '.ai'])))->toBe(['a.md']);
});

it('keeps the mode of an updated file and creates new files without the execute bit', function () {
    projectFiles($this->root)->put('a.md', 'one');
    chmod($this->root.'/a.md', 0644);

    projectFiles($this->root)->put('a.md', 'two');
    projectFiles($this->root)->put('b.md', 'new');

    clearstatcache();

    expect(fileperms($this->root.'/a.md') & 0777)->toBe(0644)
        ->and(fileperms($this->root.'/b.md') & 0777)->toBe(0666 & ~umask())
        ->and(fileperms($this->root.'/.ai/manifest.json') & 0111)->toBe(0);
});

it('prunes owned files under the prefixes that this run did not select', function () {
    $first = projectFiles($this->root);
    $first->put('.ai/guide/api.md', 'api');
    $first->put('.ai/guide/views.md', 'views');
    $first->put('.ai/guide/optional/modules.md', 'modules');
    $first->put('.ai/skills/build.md', 'skill');
    $first->put('.ai/guide/gone.md', 'gone');
    unlink($this->root.'/.ai/guide/gone.md');
    file_put_contents($this->root.'/.ai/guide/mine.md', 'not ours');

    $second = projectFiles($this->root);
    $second->put('.ai/guide/views.md', 'views');

    expect($second->prune(['.ai/guide/']))->toBe(['removed .ai/guide/api.md', 'removed .ai/guide/optional/modules.md'])
        ->and(file_exists($this->root.'/.ai/guide/api.md'))->toBeFalse()
        ->and(is_dir($this->root.'/.ai/guide/optional'))->toBeFalse()
        ->and(file_get_contents($this->root.'/.ai/guide/mine.md'))->toBe('not ours')
        ->and(file_get_contents($this->root.'/.ai/skills/build.md'))->toBe('skill')
        ->and((new Manifest(new Filesystem, $this->root))->paths())->toBe(['.ai/guide/views.md', '.ai/skills/build.md']);
});

it('keeps an edited file that is no longer used', function () {
    projectFiles($this->root)->put('.ai/guide/api.md', 'api');
    file_put_contents($this->root.'/.ai/guide/api.md', 'mine');

    expect(projectFiles($this->root)->prune(['.ai/guide/']))->toBe(['edit by hand: .ai/guide/api.md (no longer used)'])
        ->and(file_get_contents($this->root.'/.ai/guide/api.md'))->toBe('mine');
});

it('never prunes a file this run selected, even when it kept the edit', function () {
    projectFiles($this->root)->put('.ai/guide/api.md', 'api');
    file_put_contents($this->root.'/.ai/guide/api.md', 'mine');

    $files = projectFiles($this->root);

    expect($files->put('.ai/guide/api.md', 'new'))->toBe('kept (edited): .ai/guide/api.md')
        ->and($files->prune(['.ai/guide/']))->toBe([]);
});
