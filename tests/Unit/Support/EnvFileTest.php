<?php

use Best\Blueprint\Support\EnvFile;
use Illuminate\Filesystem\Filesystem;

beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/leb-env-'.uniqid();
    mkdir($this->dir);
    $this->path = $this->dir.'/.env';
    $this->env = new EnvFile(new Filesystem);
});

afterEach(function () {
    (new Filesystem)->deleteDirectory($this->dir);
});

it('fills laravel placeholders and adds missing keys', function () {
    file_put_contents($this->path, "APP_NAME=Demo\nAPP_URL=http://localhost\nSESSION_DOMAIN=null\nEMPTY=\n");

    $lines = $this->env->merge($this->path, ['APP_URL' => 'https://api.example.com', 'SESSION_DOMAIN' => '.example.com', 'EMPTY' => 'x', 'FRONTEND_URL' => 'https://app.example.com']);

    expect(file_get_contents($this->path))->toBe("APP_NAME=Demo\nAPP_URL=https://api.example.com\nSESSION_DOMAIN=.example.com\nEMPTY=x\nFRONTEND_URL=https://app.example.com\n")
        ->and($lines)->toBe(['added APP_URL', 'added SESSION_DOMAIN', 'added EMPTY', 'added FRONTEND_URL']);
});

it('never rewrites a real value', function () {
    file_put_contents($this->path, "APP_URL=https://old.example.com\n");

    $lines = $this->env->merge($this->path, ['APP_URL' => 'https://api.example.com']);

    expect(file_get_contents($this->path))->toBe("APP_URL=https://old.example.com\n")
        ->and($lines)->toBe(['edit by hand: .env APP_URL (have https://old.example.com, answered https://api.example.com)']);
});

it('stays quiet when the value already matches', function () {
    file_put_contents($this->path, "APP_URL=https://api.example.com\n");

    expect($this->env->merge($this->path, ['APP_URL' => 'https://api.example.com']))->toBe([]);
});

it('does nothing when the file is missing', function () {
    expect($this->env->merge($this->path, ['A' => 'b']))->toBe([])
        ->and(file_exists($this->path))->toBeFalse();
});

it('quotes values with spaces only when needed', function () {
    file_put_contents($this->path, "A=1\n");

    $this->env->merge($this->path, ['CORS_ALLOWED_ORIGINS' => 'a,b', 'SPACED' => 'two words']);

    expect(file_get_contents($this->path))->toContain("CORS_ALLOWED_ORIGINS=a,b\n")->toContain("SPACED=\"two words\"\n");
});

it('adds a newline before appending when the file lacks one', function () {
    file_put_contents($this->path, 'A=1');

    $this->env->merge($this->path, ['B' => '2']);

    expect(file_get_contents($this->path))->toBe("A=1\nB=2\n");
});

it('keeps CRLF line endings', function () {
    file_put_contents($this->path, "A=1\r\nAPP_URL=http://localhost\r\n");

    $this->env->merge($this->path, ['APP_URL' => 'https://api.x.com', 'B' => '2']);

    expect(file_get_contents($this->path))->toBe("A=1\r\nAPP_URL=https://api.x.com\r\nB=2\r\n");
});

it('reads spaced and exported keys', function () {
    file_put_contents($this->path, "APP_URL = https://api.x.com\nexport SESSION_DOMAIN=null\nexport KEEP=old\n");

    $lines = $this->env->merge($this->path, ['APP_URL' => 'https://api.x.com', 'SESSION_DOMAIN' => '.x.com', 'KEEP' => 'new']);

    expect(file_get_contents($this->path))->toBe("APP_URL = https://api.x.com\nexport SESSION_DOMAIN=.x.com\nexport KEEP=old\n")
        ->and($lines)->toBe(['added SESSION_DOMAIN', 'edit by hand: .env KEEP (have old, answered new)']);
});

it('does not touch the file when nothing changed', function () {
    file_put_contents($this->path, "A=1\n");
    $time = filemtime($this->path);
    touch($this->path, $time - 100);
    clearstatcache();

    $this->env->merge($this->path, ['A' => '1']);
    clearstatcache();

    expect(filemtime($this->path))->toBe($time - 100);
});
