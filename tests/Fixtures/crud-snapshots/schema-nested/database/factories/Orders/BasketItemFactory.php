<?php

declare(strict_types=1);

namespace Database\Factories\Orders;

use App\Modules\Orders\Models\Basket;
use App\Modules\Orders\Models\BasketItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BasketItem>
 */
final class BasketItemFactory extends Factory
{
    protected $model = BasketItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => fake()->words(3, true),
            'quantity' => fake()->numberBetween(1, 100),
            'notes' => [],
            'basket_id' => Basket::factory(),
        ];
    }
}
