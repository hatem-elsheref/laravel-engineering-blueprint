<?php

declare(strict_types=1);

namespace Database\Factories\Orders;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
final class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'quantity' => 1,
            'tags' => [],
            'note' => fake()->words(3, true),
            'total' => fake()->randomFloat(2, 1, 1000),
            'status' => OrderStatus::Pending,
        ];
    }
}
