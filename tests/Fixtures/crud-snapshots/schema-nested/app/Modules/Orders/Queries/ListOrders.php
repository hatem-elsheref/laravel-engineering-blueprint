<?php

declare(strict_types=1);

namespace App\Modules\Orders\Queries;

use App\Modules\Orders\Models\Order;
use Best\Blueprint\Support\ListPerPage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

final class ListOrders
{
    /**
     * @return LengthAwarePaginator<int, Order>
     */
    public function handle(Request $request): LengthAwarePaginator
    {
        $query = Order::query();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return $query->latest('id')->paginate(ListPerPage::fromRequest($request));
    }
}
