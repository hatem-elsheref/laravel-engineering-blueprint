<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Models\Order;
use Illuminate\Support\Facades\DB;

final class DeleteOrder
{
    public function handle(Order $order): void
    {
        DB::transaction(fn () => $order->delete());
    }
}
