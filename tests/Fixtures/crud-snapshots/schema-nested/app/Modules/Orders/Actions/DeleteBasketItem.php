<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Models\BasketItem;
use Illuminate\Support\Facades\DB;

final class DeleteBasketItem
{
    public function handle(BasketItem $basketItem): void
    {
        DB::transaction(fn () => $basketItem->delete());
    }
}
