<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Data\OrderData;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Facades\DB;

final class UpdateOrder
{
    public function handle(Order $order, OrderData $orderData): Order
    {
        return DB::transaction(function () use ($order, $orderData): Order {
            $order->update($orderData->toArray());

            return $order->refresh();
        });
    }
}
