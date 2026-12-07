<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Data\BasketItemData;
use App\Modules\Orders\Models\BasketItem;
use Illuminate\Support\Facades\DB;

final class CreateBasketItem
{
    public function handle(BasketItemData $basketItemData): BasketItem
    {
        return DB::transaction(fn (): BasketItem => BasketItem::create($basketItemData->toArray()));
    }
}
