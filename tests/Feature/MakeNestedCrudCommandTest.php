<?php

use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    config()->set('blueprint.profile', 'modular');
    config()->set('blueprint.module_path', 'app/Modules');
    $this->providersPath = app()->getBootstrapProvidersPath();
    $this->providers = file_get_contents($this->providersPath);
    $this->artisan('make:module', ['name' => 'Orders', '--api' => true])->assertExitCode(0);
    $this->artisan('make:crud', [
        'module' => 'Orders',
        'entity' => 'Order',
        '--open-policy' => true,
    ])->assertExitCode(0);
});

afterEach(function (): void {
    File::deleteDirectory(app_path('Modules'));
    File::cleanDirectory(database_path('migrations'));
    File::deleteDirectory(database_path('factories/Orders'));
    File::deleteDirectory(base_path('tests/Feature/Modules'));
    file_put_contents($this->providersPath, $this->providers);
});

it('registers nested api routes and scopes the list query', function (): void {
    $this->artisan('make:nested-crud', [
        'module' => 'Orders',
        'parent' => 'Order',
        'entity' => 'OrderLine',
        '--fields' => 'sku:string,quantity:int',
        '--open-policy' => true,
    ])->assertExitCode(0);

    $routes = file_get_contents(app_path('Modules/Orders/routes/api.php'));
    $query = file_get_contents(app_path('Modules/Orders/Queries/ListOrderLines.php'));

    expect($routes)->toContain("Route::apiResource('orders.order-lines'")
        ->and($routes)->toContain("->names('api.orders.order-lines')")
        ->and($query)->toContain("\$parent = \$request->route('order');")
        ->and($query)->toContain("->where('order_id', \$parent instanceof Model ? \$parent->getKey() : \$parent)")
        ->and($query)->toContain('use Illuminate\Database\Eloquent\Model;');
});

it('takes the parent key from the route and guards child actions', function (): void {
    $this->artisan('make:nested-crud', [
        'module' => 'Orders',
        'parent' => 'Order',
        'entity' => 'OrderLine',
        '--fields' => 'sku:string',
        '--open-policy' => true,
    ])->assertExitCode(0);

    $controller = file_get_contents(app_path('Modules/Orders/Controllers/OrderLineController.php'));
    $store = file_get_contents(app_path('Modules/Orders/Requests/StoreOrderLineRequest.php'));
    $update = file_get_contents(app_path('Modules/Orders/Requests/UpdateOrderLineRequest.php'));
    $test = file_get_contents(base_path('tests/Feature/Modules/Orders/OrderLineApiTest.php'));

    expect($controller)->toContain('public function show(Order $order, OrderLine $orderLine)')
        ->and($controller)->toContain('abort_unless($orderLine->order()->is($order), 404);')
        ->and(substr_count($controller, 'abort_unless('))->toBe(3)
        ->and($store)->toContain("\$this->merge(['order_id' =>")
        ->and($update)->toContain("\$this->merge(['order_id' =>")
        ->and($test)->toContain('"/api/orders/{$this->order->id}/order-lines"')
        ->and($test)->toContain('$this->order = Order::factory()->create();')
        ->and($test)->toContain('OrderLine::factory()->for($this->order)->create()')
        ->and($test)->not->toContain("'/api/order-lines")
        ->and($test)->not->toContain("'order_id'");
});

it('refuses --owned with --nested-under', function (): void {
    $this->artisan('make:crud', [
        'module' => 'Orders',
        'entity' => 'OrderLine',
        '--api' => true,
        '--nested-under' => 'Order',
        '--permissions' => true,
        '--owned' => true,
        '--fields' => 'sku:string',
    ])->expectsOutputToContain('--nested-under cannot be combined with --owned')->assertExitCode(1);

    expect(app_path('Modules/Orders/Models/OrderLine.php'))->not->toBeFile();
});

it('refuses a published request stub without the nested placeholder', function (): void {
    File::ensureDirectoryExists(base_path('stubs/blueprint'));
    $stub = str_replace('{{ prepareForValidation }}', '', file_get_contents(__DIR__.'/../../stubs/request.stub'));
    file_put_contents(base_path('stubs/blueprint/request.stub'), $stub);

    try {
        $this->artisan('make:nested-crud', [
            'module' => 'Orders',
            'parent' => 'Order',
            'entity' => 'OrderLine',
            '--fields' => 'sku:string',
            '--open-policy' => true,
        ])->expectsOutputToContain('{{ prepareForValidation }}')->assertExitCode(1);
    } finally {
        File::deleteDirectory(base_path('stubs/blueprint'));
    }

    expect(app_path('Modules/Orders/Models/OrderLine.php'))->not->toBeFile();
});
