<?php

declare(strict_types=1);

namespace App\Modules\Orders\Data;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Requests\StoreOrderRequest;
use App\Modules\Orders\Requests\UpdateOrderRequest;

final readonly class OrderData
{
    /**
     * @param  list<string>  $tags
     */
    public function __construct(
        public string $name,
        public int $quantity,
        public array $tags,
        public ?string $note,
        public float $total,
        public OrderStatus $status,
    ) {}

    public static function fromRequest(StoreOrderRequest|UpdateOrderRequest $request): self
    {
        return new self(
            name: $request->string('name')->toString(),
            quantity: $request->integer('quantity'),
            tags: array_values(array_filter((array) $request->validated('tags'), fn ($value) => $value !== null && $value !== '')),
            note: $request->validated('note') === null ? null : $request->string('note')->toString(),
            total: $request->float('total'),
            status: OrderStatus::from((string) $request->string('status')),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'quantity' => $this->quantity,
            'tags' => $this->tags,
            'note' => $this->note,
            'total' => $this->total,
            'status' => $this->status,
        ];
    }
}
