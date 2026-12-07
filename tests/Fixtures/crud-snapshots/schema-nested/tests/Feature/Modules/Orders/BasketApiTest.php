<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Orders\Models\Basket;
use Best\Blueprint\Testing\ActsAsApiUser;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class, ActsAsApiUser::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
});

it('denies guests', function (): void {
    $basket = Basket::factory()->create();

    $this->getJson('/api/baskets')->assertForbidden();
    $this->postJson('/api/baskets', Basket::factory()->raw())->assertForbidden();
    $this->getJson("/api/baskets/{$basket->id}")->assertForbidden();
    $this->putJson("/api/baskets/{$basket->id}", Basket::factory()->raw())->assertForbidden();
    $this->deleteJson("/api/baskets/{$basket->id}")->assertForbidden();
});

it('hides which baskets exist from guests', function (): void {
    $this->getJson('/api/baskets/999999')->assertForbidden();
    $this->actAsApiUser($this->user)->getJson('/api/baskets/999999')->assertNotFound();
});

it('lists baskets', function (): void {
    Basket::factory()->create();

    $this->actAsApiUser($this->user)->getJson('/api/baskets')->assertOk()->assertJsonCount(1, 'data');
});

it('creates a basket', function (): void {
    $this->actAsApiUser($this->user)->postJson('/api/baskets', Basket::factory()->raw())->assertCreated();

    expect(Basket::count())->toBe(1);
});

it('validates a basket', function (): void {
    $this->actAsApiUser($this->user)->postJson('/api/baskets', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['reference']);
});

it('shows a basket', function (): void {
    $basket = Basket::factory()->create();

    $this->actAsApiUser($this->user)->getJson("/api/baskets/{$basket->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $basket->id);
});

it('updates a basket', function (): void {
    $basket = Basket::factory()->create();

    $this->travel(1)->minutes();

    $this->actAsApiUser($this->user)->putJson("/api/baskets/{$basket->id}", Basket::factory()->raw())->assertOk();

    expect($basket->fresh()->updated_at->gt($basket->updated_at))->toBeTrue();
});

it('deletes a basket', function (): void {
    $basket = Basket::factory()->create();

    $this->actAsApiUser($this->user)->deleteJson("/api/baskets/{$basket->id}")->assertNoContent();

    expect(Basket::count())->toBe(0);
});
