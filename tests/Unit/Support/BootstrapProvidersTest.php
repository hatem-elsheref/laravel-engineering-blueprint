<?php

use Best\Blueprint\Support\BootstrapProviders;

beforeEach(function (): void {
    $this->path = sys_get_temp_dir().'/leb-providers-'.uniqid().'.php';
});

afterEach(function (): void {
    @unlink($this->path);
});

it('adds a provider and imports every class the way Pint writes them', function (): void {
    file_put_contents($this->path, "<?php\n\nuse App\\Providers\\AppServiceProvider;\n\nreturn [\n    AppServiceProvider::class,\n];\n");

    expect(BootstrapProviders::add('App\Modules\Shop\Provider', $this->path))->toBeTrue()
        ->and(file_get_contents($this->path))->toBe(<<<'PHP'
<?php

use App\Modules\Shop\Provider;
use App\Providers\AppServiceProvider;

return [
    Provider::class,
    AppServiceProvider::class,
];

PHP);
});

it('keeps the full name when the short name is already imported', function (): void {
    file_put_contents($this->path, "<?php\n\nreturn [\n    App\\Providers\\AppServiceProvider::class,\n];\n");

    BootstrapProviders::add('App\Modules\Shop\Provider', $this->path);
    BootstrapProviders::add('App\Modules\Billing\Provider', $this->path);
    BootstrapProviders::add('App\Modules\Billing\Provider', $this->path);

    expect(file_get_contents($this->path))->toBe(<<<'PHP'
<?php

use App\Modules\Billing\Provider;
use App\Providers\AppServiceProvider;

return [
    Provider::class,
    App\Modules\Shop\Provider::class,
    AppServiceProvider::class,
];

PHP);
});

it('leaves a class in the global namespace as it is', function (): void {
    file_put_contents($this->path, "<?php\n\nreturn [];\n");

    BootstrapProviders::add('TenancyProvider', $this->path);

    expect(file_get_contents($this->path))->toBe("<?php\n\nreturn [\n    TenancyProvider::class,\n];\n");
});

it('returns false when the file is missing', function (): void {
    expect(BootstrapProviders::add('App\Modules\Shop\Provider', $this->path))->toBeFalse()
        ->and(file_exists($this->path))->toBeFalse();
});

it('finds a provider whether it is imported or written in full', function (): void {
    file_put_contents($this->path, "<?php\n\nuse App\\Providers\\AppServiceProvider;\n\nreturn [\n    AppServiceProvider::class,\n    App\\Modules\\Shop\\Provider::class,\n];\n");

    expect(BootstrapProviders::has('App\Providers\AppServiceProvider', $this->path))->toBeTrue()
        ->and(BootstrapProviders::has('App\Modules\Shop\Provider', $this->path))->toBeTrue()
        ->and(BootstrapProviders::has('App\Modules\Billing\Provider', $this->path))->toBeFalse();
});

it('leaves the file alone when the provider is already registered', function (): void {
    $source = "<?php\n\n// Registered by hand.\nreturn [\n    App\\Providers\\AppServiceProvider::class,\n    ...require __DIR__.'/extra.php',\n];\n";
    file_put_contents($this->path, $source);
    file_put_contents(dirname($this->path).'/extra.php', "<?php\n\nreturn [App\\Modules\\Shop\\Provider::class];\n");

    try {
        expect(BootstrapProviders::add('App\Modules\Shop\Provider', $this->path))->toBeTrue()
            ->and(file_get_contents($this->path))->toBe($source);
    } finally {
        unlink(dirname($this->path).'/extra.php');
    }
});
