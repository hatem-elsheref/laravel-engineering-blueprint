<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Models\Basket;
use Illuminate\Support\Facades\DB;

final class DeleteBasket
{
    public function handle(Basket $basket): void
    {
        DB::transaction(fn () => $basket->delete());
    }
}
