<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Data\BasketData;
use App\Modules\Orders\Models\Basket;
use Illuminate\Support\Facades\DB;

final class UpdateBasket
{
    public function handle(Basket $basket, BasketData $basketData): Basket
    {
        return DB::transaction(function () use ($basket, $basketData): Basket {
            $basket->update($basketData->toArray());

            return $basket->refresh();
        });
    }
}
