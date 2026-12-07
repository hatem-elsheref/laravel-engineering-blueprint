<?php

declare(strict_types=1);

namespace App\Modules\Orders\Queries;

use App\Modules\Orders\Models\Basket;
use Best\Blueprint\Support\ListPerPage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ListBaskets
{
    /**
     * @return LengthAwarePaginator<int, Basket>
     */
    public function handle(?int $perPage = null): LengthAwarePaginator
    {
        $query = Basket::query();

        return $query->latest('id')->paginate(ListPerPage::resolve($perPage));
    }
}
