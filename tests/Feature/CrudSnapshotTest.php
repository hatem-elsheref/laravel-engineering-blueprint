<?php

use Illuminate\Support\Facades\File;

// make:crud without --permissions must keep producing exactly this output (tests/Fixtures/crud-snapshots).
beforeEach(function () {
    config()->set('blueprint.profile', 'saas');
    config()->set('blueprint.module_path', 'app/Modules');
    $this->providersPath = app()->getBootstrapProvidersPath();
    $this->providers = file_get_contents($this->providersPath);
});

afterEach(function () {
    File::deleteDirectory(app_path('Modules'));
    File::cleanDirectory(database_path('migrations'));
    File::deleteDirectory(database_path('factories/Shop'));
    File::deleteDirectory(database_path('factories/Orders'));
    File::deleteDirectory(resource_path('views/shop'));
    File::deleteDirectory(resource_path('views/layouts'));
    File::deleteDirectory(base_path('tests/Feature/Modules'));
    file_put_contents($this->providersPath, $this->providers);
});

it('generates the same api and web crud as before', function () {
    $before = crudOutputFiles();

    $this->artisan('make:module', ['name' => 'Shop', '--api' => true, '--web' => true])->assertExitCode(0);
    $this->artisan('make:crud', [
        'module' => 'Shop',
        'entity' => 'PurchaseOrder',
        '--fields' => 'name:string,quantity:int,price:?float,active:bool,tags:array,shippedAt:?Carbon\CarbonImmutable',
        '--api' => true,
        '--web' => true,
    ])->assertExitCode(0);

    assertCrudSnapshot('saas', $before);
});

it('generates the same schema and nested crud as before', function () {
    $before = crudOutputFiles();

    // As in an app, generated models autoload, so a foreign key gets Parent::factory().
    $autoload = function (string $class): void {
        $roots = ['App\\Modules\\Orders\\' => app_path('Modules/Orders/'), 'Database\\Factories\\Orders\\' => database_path('factories/Orders/')];

        foreach ($roots as $prefix => $dir) {
            $file = $dir.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';

            if (str_starts_with($class, $prefix) && is_file($file)) {
                require_once $file;
            }
        }
    };
    spl_autoload_register($autoload);

    $this->artisan('make:module', ['name' => 'Orders', '--api' => true])->assertExitCode(0);
    $this->artisan('make:crud', [
        'module' => 'Orders',
        'entity' => 'Order',
        '--schema' => dirname(__DIR__, 2).'/schemas/examples/orders/order.yaml',
    ])->assertExitCode(0);
    $this->artisan('make:crud', [
        'module' => 'Orders',
        'entity' => 'Basket',
        '--fields' => 'reference:string',
        '--open-policy' => true,
        '--api-envelope' => true,
    ])->assertExitCode(0);
    $this->artisan('make:nested-crud', [
        'module' => 'Orders',
        'parent' => 'Basket',
        'entity' => 'BasketItem',
        '--fields' => 'sku:string,quantity:int,notes:?array',
        '--open-policy' => true,
        '--api-envelope' => true,
    ])->assertExitCode(0);

    spl_autoload_unregister($autoload);

    assertCrudSnapshot('schema-nested', $before);
});
