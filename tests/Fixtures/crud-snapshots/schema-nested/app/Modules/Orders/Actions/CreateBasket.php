<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Data\BasketData;
use App\Modules\Orders\Models\Basket;
use Illuminate\Support\Facades\DB;

final class CreateBasket
{
    public function handle(BasketData $basketData): Basket
    {
        return DB::transaction(fn (): Basket => Basket::create($basketData->toArray()));
    }
}
