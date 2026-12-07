<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Process\Process;

beforeEach(function () {
    config()->set('blueprint.profile', 'modular');
    config()->set('blueprint.module_path', 'app/Modules');
    $this->providersPath = app()->getBootstrapProvidersPath();
    $this->providers = file_get_contents($this->providersPath);
    $this->artisan('make:module', ['name' => 'Orders', '--api' => true, '--web' => true])->assertExitCode(0);
});

afterEach(function () {
    File::deleteDirectory(app_path('Modules'));
    File::cleanDirectory(database_path('migrations'));
    File::deleteDirectory(database_path('factories/Orders'));
    File::deleteDirectory(base_path('tests/Feature/Modules'));
    File::deleteDirectory(resource_path('views/orders'));
    File::deleteDirectory(resource_path('views/layouts'));
    File::deleteDirectory(base_path('stubs'));
    file_put_contents($this->providersPath, $this->providers);
});

const WEB_FIELDS = 'name:string,quantity:int,note:?string';

function webFiles(): array
{
    return [
        'app/Modules/Orders/Controllers/OrderPageController.php',
        'resources/views/orders/orders/index.blade.php',
        'resources/views/orders/orders/create.blade.php',
        'resources/views/orders/orders/edit.blade.php',
        'resources/views/orders/orders/show.blade.php',
        'resources/views/orders/orders/_form.blade.php',
        'tests/Feature/Modules/Orders/OrderWebTest.php',
    ];
}

function apiOnlyFiles(): array
{
    return [
        'app/Modules/Orders/Controllers/OrderController.php',
        'app/Modules/Orders/Resources/OrderResource.php',
        'tests/Feature/Modules/Orders/OrderApiTest.php',
    ];
}

it('writes the right files for each side', function (array $flags, bool $web, bool $api) {
    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--fields' => WEB_FIELDS] + $flags)->assertExitCode(0);

    expect(file_exists(app_path('Modules/Orders/Models/Order.php')))->toBeTrue();

    foreach (webFiles() as $file) {
        expect(file_exists(base_path($file)))->toBe($web, $file);
    }

    foreach (apiOnlyFiles() as $file) {
        expect(file_exists(base_path($file)))->toBe($api, $file);
    }
})->with([
    'default is api' => [[], false, true],
    'api' => [['--api' => true], false, true],
    'web' => [['--web' => true], true, false],
    'both' => [['--api' => true, '--web' => true], true, true],
]);

it('matches the web golden files', function (string $fixture, string $path) {
    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--fields' => WEB_FIELDS, '--web' => true])->assertExitCode(0);

    expect(file_get_contents(base_path($path)))->toBe(file_get_contents(__DIR__.'/../Fixtures/crud/'.$fixture));
})->with([
    ['OrderPageController.php', 'app/Modules/Orders/Controllers/OrderPageController.php'],
    ['_form.blade.php', 'resources/views/orders/orders/_form.blade.php'],
]);

it('wires the web route', function () {
    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--web' => true])
        ->expectsOutputToContain('added route to app/Modules/Orders/routes/web.php')
        ->assertExitCode(0);

    expect(file_get_contents(app_path('Modules/Orders/routes/web.php')))
        ->toContain("use App\\Modules\\Orders\\Controllers\\OrderPageController;\n")
        ->toEndWith("Route::resource('orders', OrderPageController::class)\n    ->missing(fn (\$request) => abort(\$request->user() === null ? 403 : 404));\n");
});

it('creates the layout once', function () {
    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--web' => true])
        ->expectsOutputToContain('created resources/views/layouts/blueprint.blade.php')
        ->assertExitCode(0);
    file_put_contents(resource_path('views/layouts/blueprint.blade.php'), 'custom');

    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Invoice', '--web' => true])->assertExitCode(0);

    expect(file_get_contents(resource_path('views/layouts/blueprint.blade.php')))->toBe('custom');
});

it('generates valid php and blade', function () {
    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--web' => true, '--api' => true, '--fields' => WEB_FIELDS.',price:?float,active:bool,tags:array,shippedAt:?Carbon\CarbonImmutable'])->assertExitCode(0);

    foreach (['app/Modules/Orders/Controllers/OrderPageController.php', 'tests/Feature/Modules/Orders/OrderWebTest.php', 'app/Modules/Orders/routes/web.php'] as $file) {
        $lint = new Process([PHP_BINARY, '-l', base_path($file)]);
        $lint->run();
        expect($lint->getExitCode())->toBe(0, $file.$lint->getOutput());
    }

    foreach (glob(resource_path('views/orders/orders/*.blade.php')) as $view) {
        $compiled = Blade::compileString(file_get_contents($view));
        $lint = new Process([PHP_BINARY, '-l']);
        $lint->setInput($compiled);
        $lint->run();
        expect($lint->getExitCode())->toBe(0, $view.$lint->getOutput());
    }
});

it('adds web pages to an existing api crud', function () {
    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--fields' => WEB_FIELDS])->assertExitCode(0);
    $model = file_get_contents(app_path('Modules/Orders/Models/Order.php'));

    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--fields' => WEB_FIELDS, '--web' => true])
        ->expectsOutputToContain('added web pages to the existing Order CRUD')
        ->assertExitCode(0);

    expect(file_get_contents(app_path('Modules/Orders/Models/Order.php')))->toBe($model)
        ->and(glob(database_path('migrations/*_create_orders_table.php')))->toHaveCount(1);

    foreach (webFiles() as $file) {
        expect(file_exists(base_path($file)))->toBeTrue($file);
    }
});

it('adds the api to an existing web crud', function () {
    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--web' => true])->assertExitCode(0);

    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--api' => true])
        ->expectsOutputToContain('added the API to the existing Order CRUD')
        ->assertExitCode(0);

    foreach (apiOnlyFiles() as $file) {
        expect(file_exists(base_path($file)))->toBeTrue($file);
    }
});

it('refuses a side that already exists', function () {
    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--web' => true])->assertExitCode(0);

    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--web' => true])
        ->expectsOutputToContain('"app/Modules/Orders/Controllers/OrderPageController.php" already exists.')
        ->assertExitCode(1);
});

it('refuses --web without web routes', function () {
    $this->artisan('make:module', ['name' => 'Billing', '--api' => true])->assertExitCode(0);

    $this->artisan('make:crud', ['module' => 'Billing', 'entity' => 'Invoice', '--web' => true])
        ->expectsOutputToContain('Module "Billing" has no routes/web.php. Create app/Modules/Billing/routes/web.php and load it in app/Modules/Billing/Provider.php the way make:module --web does, then re-run.')
        ->assertExitCode(1);

    expect(is_dir(app_path('Modules/Billing/Models')))->toBeFalse();
    File::deleteDirectory(database_path('factories/Billing'));
});

it('refuses a taken web route name', function () {
    Route::get('/old', fn () => 'x')->name('orders.index');
    app('router')->getRoutes()->refreshNameLookups();

    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--web' => true])
        ->expectsOutputToContain('Route name "orders.index" is already used')
        ->assertExitCode(1);

    expect(is_dir(app_path('Modules/Orders/Models')))->toBeFalse();
});

it('words the note for web-only cruds', function () {
    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--web' => true])
        ->expectsOutputToContain('Note: OrderPolicy denies all actions until you implement it')
        ->doesntExpectOutputToContain('token APIs')
        ->assertExitCode(0);
});

it('names the form helper after module and entity', function () {
    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'OrderItem', '--web' => true])->assertExitCode(0);

    expect(file_get_contents(base_path('tests/Feature/Modules/Orders/OrderItemWebTest.php')))->toContain('function ordersOrderItemFormInput(')
        ->and(file_get_contents(app_path('Modules/Orders/Controllers/OrderItemPageController.php')))->toContain("__(':item created.', ['item' => __('Order Item')])");
});

it('clears a cached route list', function () {
    file_put_contents(app()->getCachedRoutesPath(), '<?php');

    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--web' => true])
        ->expectsOutputToContain('cleared route cache')
        ->assertExitCode(0);

    expect(file_exists(app()->getCachedRoutesPath()))->toBeFalse();
});

it('refuses uncountable names for web pages', function () {
    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'News', '--web' => true])
        ->expectsOutputToContain('Entity "News" has the same singular and plural form, which the web pages cannot tell apart. Choose another name (e.g. Article).')
        ->assertExitCode(1);
});

it('reuses the existing fields when adding a side', function () {
    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--fields' => WEB_FIELDS.',shippedAt:?Carbon\CarbonImmutable'])->assertExitCode(0);

    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--web' => true])
        ->expectsOutputToContain('using the existing fields: name:string,quantity:int,note:?string,shippedAt:?Carbon\CarbonImmutable')
        ->assertExitCode(0);

    expect(file_get_contents(resource_path('views/orders/orders/_form.blade.php')))->toContain('name="quantity"')->toContain('name="shipped_at"');
});

it('refuses different fields when adding a side', function () {
    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--fields' => WEB_FIELDS])->assertExitCode(0);

    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--web' => true, '--fields' => 'title:string'])
        ->expectsOutputToContain("--fields doesn't match the existing Order CRUD (name:string,quantity:int,note:?string). Leave --fields out to reuse them.")
        ->assertExitCode(1);
});

it('adds the entity and field names to other languages', function () {
    config()->set('blueprint.locales', ['en', 'ar']);
    File::ensureDirectoryExists(lang_path());
    file_put_contents(lang_path('ar.json'), json_encode(['Order' => 'طلب']));

    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--web' => true, '--fields' => WEB_FIELDS])
        ->expectsOutputToContain('added 4 strings to lang/ar.json — translate them')
        ->assertExitCode(0);

    expect(json_decode(file_get_contents(lang_path('ar.json')), true))->toBe([
        'Order' => 'طلب', 'Orders' => 'Orders', 'Name' => 'Name', 'Quantity' => 'Quantity', 'Note' => 'Note',
    ]);

    File::delete(lang_path('ar.json'));
});

it('keeps a language file it cannot read instead of overwriting it', function () {
    config()->set('blueprint.locales', ['en', 'ar']);
    File::ensureDirectoryExists(lang_path());
    $broken = "{\n    \"Order\": \"طلب\",\n}\n";
    file_put_contents(lang_path('ar.json'), $broken);

    try {
        $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--web' => true, '--fields' => WEB_FIELDS])
            ->expectsOutputToContain('lang/ar.json is not valid JSON')
            ->assertExitCode(0);

        expect(file_get_contents(lang_path('ar.json')))->toBe($broken);
    } finally {
        File::delete(lang_path('ar.json'));
    }
});

it('uses only translated strings in the pages', function () {
    $this->artisan('make:crud', ['module' => 'Orders', 'entity' => 'Order', '--web' => true, '--fields' => WEB_FIELDS])->assertExitCode(0);

    foreach (glob(resource_path('views/orders/orders/*.blade.php')) as $view) {
        $text = preg_replace(['/\{\{.*?\}\}/s', '/@\w+\s*(\((?:[^()]|(?1))*\))?/', '/<[^>]+>/'], '', file_get_contents($view));

        expect(trim(preg_replace('/\s+/', ' ', $text)))->toBe('', basename($view));
    }
});
