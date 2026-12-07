<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Orders\Models\Basket;
use App\Modules\Orders\Models\BasketItem;
use Best\Blueprint\Testing\ActsAsApiUser;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class, ActsAsApiUser::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->basket = Basket::factory()->create();
});

it('denies guests', function (): void {
    $basketItem = BasketItem::factory()->create();

    $this->getJson("/api/baskets/{$this->basket->id}/basket-items")->assertForbidden();
    $this->postJson("/api/baskets/{$this->basket->id}/basket-items", BasketItem::factory()->raw())->assertForbidden();
    $this->getJson("/api/baskets/{$this->basket->id}/basket-items/{$basketItem->id}")->assertForbidden();
    $this->putJson("/api/baskets/{$this->basket->id}/basket-items/{$basketItem->id}", BasketItem::factory()->raw())->assertForbidden();
    $this->deleteJson("/api/baskets/{$this->basket->id}/basket-items/{$basketItem->id}")->assertForbidden();
});

it('hides which basket-items exist from guests', function (): void {
    $this->getJson("/api/baskets/{$this->basket->id}/basket-items/999999")->assertForbidden();
    $this->actAsApiUser($this->user)->getJson("/api/baskets/{$this->basket->id}/basket-items/999999")->assertNotFound();
});

it('lists basket-items', function (): void {
    BasketItem::factory()->for($this->basket)->create();

    $this->actAsApiUser($this->user)->getJson("/api/baskets/{$this->basket->id}/basket-items")->assertOk()->assertJsonCount(1, 'data');
});

it('creates a basketItem', function (): void {
    $this->actAsApiUser($this->user)->postJson("/api/baskets/{$this->basket->id}/basket-items", BasketItem::factory()->raw())->assertCreated();

    expect(BasketItem::count())->toBe(1);
});

it('validates a basketItem', function (): void {
    $this->actAsApiUser($this->user)->postJson("/api/baskets/{$this->basket->id}/basket-items", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['sku', 'quantity']);
});

it('shows a basketItem', function (): void {
    $basketItem = BasketItem::factory()->for($this->basket)->create();

    $this->actAsApiUser($this->user)->getJson("/api/baskets/{$this->basket->id}/basket-items/{$basketItem->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $basketItem->id);
});

it('updates a basketItem', function (): void {
    $basketItem = BasketItem::factory()->for($this->basket)->create();

    $this->travel(1)->minutes();

    $this->actAsApiUser($this->user)->putJson("/api/baskets/{$this->basket->id}/basket-items/{$basketItem->id}", BasketItem::factory()->raw())->assertOk();

    expect($basketItem->fresh()->updated_at->gt($basketItem->updated_at))->toBeTrue();
});

it('deletes a basketItem', function (): void {
    $basketItem = BasketItem::factory()->for($this->basket)->create();

    $this->actAsApiUser($this->user)->deleteJson("/api/baskets/{$this->basket->id}/basket-items/{$basketItem->id}")->assertNoContent();

    expect(BasketItem::count())->toBe(0);
});
