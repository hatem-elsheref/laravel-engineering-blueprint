<?php

declare(strict_types=1);

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\Finder\Finder;

// Runs before Laravel boots, so app_path() is not available here.
$appPath = dirname(__DIR__, 2).'/app';

$modules = array_map(
    fn (string $directory): string => 'App\\Modules\\'.basename($directory),
    glob($appPath.'/Modules/*', GLOB_ONLYDIR) ?: [],
);

$layer = fn (string $app, string $module): array => [
    'App\\'.$app,
    ...array_map(fn (string $namespace): string => $namespace.'\\'.$module, $modules),
];

// The laravel preset expects controllers, requests and models under App\Http and App\Models;
// module code is covered by the rules below instead.
arch()->preset()->laravel()->ignoring('App\Modules');

arch()->preset()->security();

arch('no debug calls')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();

// Only PSR-4 code is scanned, so config/ files may still call env().
arch('env() only in config files')
    ->expect('env')
    ->not->toBeUsed();

// One test per namespace: with several targets, not->toUse() fails only when every target uses the class.
foreach ($layer('Http\Controllers', 'Controllers') as $controllers) {
    arch("{$controllers} does not query the database")
        ->expect($controllers)
        ->not->toUse([
            'Illuminate\Support\Facades\DB',
            'Illuminate\Database\Eloquent\Builder',
            'Illuminate\Database\Query\Builder',
        ]);
}

// Two of the laravel preset's rules, for the module code it skips.
foreach ($modules as $module) {
    arch("{$module} controllers have only resource methods")
        ->expect($module.'\\Controllers')
        ->not->toHavePublicMethodsBesides(['__construct', '__invoke', 'index', 'show', 'create', 'store', 'edit', 'update', 'destroy', 'middleware']);

    arch("{$module} mailables are queued")
        ->expect($module.'\\Mail')
        ->classes()
        ->toImplement(ShouldQueue::class);
}

arch('requests are form requests')
    ->expect($layer('Http\Requests', 'Requests'))
    ->classes()
    ->toExtend(FormRequest::class);

arch('actions are final')
    ->expect($layer('Actions', 'Actions'))
    ->classes()
    ->toBeFinal();

arch('jobs are final and queued')
    ->expect($layer('Jobs', 'Jobs'))
    ->classes()
    ->toBeFinal()
    ->toImplement(ShouldQueue::class);

test('models stay guarded', function () use ($appPath) {
    $unguarded = Finder::create()->files()->in($appPath)->name('*.php')->contains('/\bunguard(ed)?\s*\(|\$guarded\s*=\s*\[\s*\]/');

    expect(array_keys(iterator_to_array($unguarded)))->toBe([]);
});
