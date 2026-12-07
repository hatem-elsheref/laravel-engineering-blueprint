<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Data\OrderData;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Facades\DB;

final class CreateOrder
{
    public function handle(OrderData $orderData): Order
    {
        return DB::transaction(fn (): Order => Order::create($orderData->toArray()));
    }
}
