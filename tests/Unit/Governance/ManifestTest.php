<?php

use Best\Blueprint\Governance\Manifest;
use Illuminate\Filesystem\Filesystem;

beforeEach(function () {
    $this->root = sys_get_temp_dir().'/leb-manifest-'.uniqid();
    mkdir($this->root, 0777, true);
});

afterEach(function () {
    (new Filesystem)->deleteDirectory($this->root);
});

it('tracks ownership and edits by sha256', function () {
    file_put_contents($this->root.'/a.md', 'one');
    $manifest = new Manifest(new Filesystem, $this->root);
    $manifest->record('a.md', 'one');
    $manifest->save();

    $reloaded = new Manifest(new Filesystem, $this->root);

    expect($reloaded->owns('a.md'))->toBeTrue()
        ->and($reloaded->owns('b.md'))->toBeFalse()
        ->and($reloaded->edited('a.md'))->toBeFalse();

    file_put_contents($this->root.'/a.md', 'two');

    expect($reloaded->edited('a.md'))->toBeTrue();
});

it('saves sorted pretty json', function () {
    $manifest = new Manifest(new Filesystem, $this->root);
    $manifest->record('z/last.md', 'z');
    $manifest->record('a/first.md', 'a');
    $manifest->save();

    $saved = file_get_contents($this->root.'/.ai/manifest.json');

    expect(array_keys(json_decode($saved, true)['files']))->toBe(['a/first.md', 'z/last.md'])
        ->and($saved)->toContain("\n    ");
});

it('treats scalar json as corrupt', function () {
    mkdir($this->root.'/.ai');
    file_put_contents($this->root.'/.ai/manifest.json', '42');

    $manifest = new Manifest(new Filesystem, $this->root);

    expect($manifest->owns('a.md'))->toBeFalse()
        ->and($manifest->recovered())->toBe('.ai/manifest.json.bak');
});

it('lists and forgets owned paths', function () {
    $manifest = new Manifest(new Filesystem, $this->root);
    $manifest->record('b.md', 'two');
    $manifest->record('a.md', 'one');
    $manifest->forget('b.md');
    $manifest->save();

    expect((new Manifest(new Filesystem, $this->root))->paths())->toBe(['a.md']);
});
