<?php

declare(strict_types=1);

namespace App\Modules\Orders\Queries;

use App\Modules\Orders\Models\BasketItem;
use Best\Blueprint\Support\ListPerPage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class ListBasketItems
{
    /**
     * @return LengthAwarePaginator<int, BasketItem>
     */
    public function handle(Request $request): LengthAwarePaginator
    {
        $query = BasketItem::query();

        $parent = $request->route('basket');
        $query->where('basket_id', $parent instanceof Model ? $parent->getKey() : $parent);

        return $query->latest('id')->paginate(ListPerPage::fromRequest($request));
    }
}
