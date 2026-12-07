<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Data\BasketItemData;
use App\Modules\Orders\Models\BasketItem;
use Illuminate\Support\Facades\DB;

final class UpdateBasketItem
{
    public function handle(BasketItem $basketItem, BasketItemData $basketItemData): BasketItem
    {
        return DB::transaction(function () use ($basketItem, $basketItemData): BasketItem {
            $basketItem->update($basketItemData->toArray());

            return $basketItem->refresh();
        });
    }
}
