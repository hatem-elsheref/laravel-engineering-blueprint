<?php

declare(strict_types=1);

namespace App\Modules\Orders\Data;

use App\Modules\Orders\Requests\StoreBasketRequest;
use App\Modules\Orders\Requests\UpdateBasketRequest;

final readonly class BasketData
{
    public function __construct(
        public string $reference,
    ) {}

    public static function fromRequest(StoreBasketRequest|UpdateBasketRequest $request): self
    {
        return new self(
            reference: $request->string('reference')->toString(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'reference' => $this->reference,
        ];
    }
}
