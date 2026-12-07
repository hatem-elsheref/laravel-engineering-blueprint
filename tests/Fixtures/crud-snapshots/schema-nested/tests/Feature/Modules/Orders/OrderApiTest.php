<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Orders\Models\Order;
use Best\Blueprint\Testing\ActsAsApiUser;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class, ActsAsApiUser::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
});

it('denies guests', function (): void {
    $order = Order::factory()->create();

    $this->getJson('/api/orders')->assertForbidden();
    $this->postJson('/api/orders', Order::factory()->raw())->assertForbidden();
    $this->getJson("/api/orders/{$order->id}")->assertForbidden();
    $this->putJson("/api/orders/{$order->id}", Order::factory()->raw())->assertForbidden();
    $this->deleteJson("/api/orders/{$order->id}")->assertForbidden();
});

it('denies authenticated users until OrderPolicy allows access', function (): void {
    Order::factory()->create();

    $this->actAsApiUser($this->user)->getJson('/api/orders')->assertForbidden();
    $this->actAsApiUser($this->user)->postJson('/api/orders', Order::factory()->raw())->assertForbidden();
});

it('hides which orders exist from guests', function (): void {
    $this->getJson('/api/orders/999999')->assertForbidden();
    $this->actAsApiUser($this->user)->getJson('/api/orders/999999')->assertNotFound();
});
