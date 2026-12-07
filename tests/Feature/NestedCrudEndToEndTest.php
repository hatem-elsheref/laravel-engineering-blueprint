<?php

use App\Models\User;
use App\Modules\Sales\Models\Basket;
use App\Modules\Sales\Models\BasketItem;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    require_once __DIR__.'/../Fixtures/User.php';
    require_once __DIR__.'/../Fixtures/UserFactory.php';

    spl_autoload_register(function (string $class): void {
        $roots = ['App\\Modules\\' => app_path('Modules/'), 'Database\\Factories\\Sales\\' => database_path('factories/Sales/')];

        foreach ($roots as $prefix => $dir) {
            if (str_starts_with($class, $prefix)) {
                $file = $dir.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';

                if (is_file($file)) {
                    require_once $file;
                }
            }
        }
    });

    config()->set('blueprint.profile', 'modular');
    config()->set('blueprint.module_path', 'app/Modules');
    $this->providersPath = app()->getBootstrapProvidersPath();
    $this->providers = file_get_contents($this->providersPath);

    $this->artisan('make:module', ['name' => 'Sales', '--api' => true])->assertExitCode(0);
    $this->artisan('make:crud', [
        'module' => 'Sales',
        'entity' => 'Basket',
        '--open-policy' => true,
        '--fields' => 'reference:string',
    ])->assertExitCode(0);
    $this->artisan('make:nested-crud', [
        'module' => 'Sales',
        'parent' => 'Basket',
        'entity' => 'BasketItem',
        '--fields' => 'sku:string,quantity:int',
        '--open-policy' => true,
    ])->assertExitCode(0);

    $this->loadLaravelMigrations();

    foreach (['baskets', 'basket_items'] as $table) {
        $this->artisan('migrate', ['--path' => glob(database_path("migrations/*_create_{$table}_table.php"))[0], '--realpath' => true])->assertExitCode(0);
    }

    app()->register('App\Modules\Sales\Provider');
    $this->user = User::factory()->create();
    $this->basket = Basket::query()->create(['reference' => 'A-1']);
    $this->otherBasket = Basket::query()->create(['reference' => 'B-2']);
});

afterEach(function () {
    File::deleteDirectory(app_path('Modules'));
    File::cleanDirectory(database_path('migrations'));
    File::deleteDirectory(database_path('factories/Sales'));
    File::deleteDirectory(base_path('tests/Feature/Modules'));
    file_put_contents($this->providersPath, $this->providers);
});

it('creates a child under the parent from the route, ignoring a body foreign key', function () {
    $this->actingAs($this->user)
        ->postJson("/api/baskets/{$this->basket->id}/basket-items", ['sku' => 'X1', 'quantity' => 2, 'basket_id' => $this->otherBasket->id])
        ->assertCreated()
        ->assertJsonPath('data.sku', 'X1');

    $this->assertDatabaseHas('basket_items', ['sku' => 'X1', 'basket_id' => $this->basket->id]);
    $this->assertDatabaseMissing('basket_items', ['basket_id' => $this->otherBasket->id]);
});

it('lists only the parent children', function () {
    BasketItem::query()->create(['sku' => 'MINE', 'quantity' => 1, 'basket_id' => $this->basket->id]);
    BasketItem::query()->create(['sku' => 'OTHER', 'quantity' => 1, 'basket_id' => $this->otherBasket->id]);

    $this->actingAs($this->user)->getJson("/api/baskets/{$this->basket->id}/basket-items")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.sku', 'MINE');
});

it('shows, updates and deletes a child', function () {
    $line = BasketItem::query()->create(['sku' => 'S', 'quantity' => 1, 'basket_id' => $this->basket->id]);
    $url = "/api/baskets/{$this->basket->id}/basket-items/{$line->id}";

    $this->actingAs($this->user)->getJson($url)->assertOk()->assertJsonPath('data.id', $line->id);

    $this->putJson($url, ['sku' => 'T', 'quantity' => 4, 'basket_id' => $this->otherBasket->id])
        ->assertOk()
        ->assertJsonPath('data.sku', 'T');

    $this->assertDatabaseHas('basket_items', ['id' => $line->id, 'sku' => 'T', 'basket_id' => $this->basket->id]);

    $this->deleteJson($url)->assertNoContent();
    $this->assertDatabaseMissing('basket_items', ['id' => $line->id]);
});

it('returns 404 for a child requested under another parent', function () {
    $line = BasketItem::query()->create(['sku' => 'S', 'quantity' => 1, 'basket_id' => $this->basket->id]);
    $url = "/api/baskets/{$this->otherBasket->id}/basket-items/{$line->id}";

    $this->actingAs($this->user)->getJson($url)->assertNotFound();
    $this->putJson($url, ['sku' => 'T', 'quantity' => 4])->assertNotFound();
    $this->deleteJson($url)->assertNotFound();
    $this->assertDatabaseHas('basket_items', ['id' => $line->id, 'sku' => 'S']);
});

it('generates a factory whose rows satisfy the parent foreign key', function () {
    $factory = file_get_contents(database_path('factories/Sales/BasketItemFactory.php'));

    expect($factory)->toContain("'basket_id' => Basket::factory(),")
        ->and($factory)->toContain('use App\\Modules\\Sales\\Models\\Basket;');

    $line = BasketItem::factory()->create();

    expect($line->basket)->toBeInstanceOf(Basket::class);
});
