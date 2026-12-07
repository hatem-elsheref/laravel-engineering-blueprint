<?php

declare(strict_types=1);

namespace App\Modules\Orders\Data;

use App\Modules\Orders\Requests\StoreBasketItemRequest;
use App\Modules\Orders\Requests\UpdateBasketItemRequest;

final readonly class BasketItemData
{
    /**
     * @param  list<string>|null  $notes
     */
    public function __construct(
        public string $sku,
        public int $quantity,
        public ?array $notes,
        public int $basketId,
    ) {}

    public static function fromRequest(StoreBasketItemRequest|UpdateBasketItemRequest $request): self
    {
        return new self(
            sku: $request->string('sku')->toString(),
            quantity: $request->integer('quantity'),
            notes: $request->validated('notes') === null ? null : array_values(array_filter((array) $request->validated('notes'), fn ($value) => $value !== null && $value !== '')),
            basketId: $request->integer('basket_id'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'sku' => $this->sku,
            'quantity' => $this->quantity,
            'notes' => $this->notes,
            'basket_id' => $this->basketId,
        ];
    }
}
