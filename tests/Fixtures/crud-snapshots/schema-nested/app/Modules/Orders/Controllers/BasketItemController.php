<?php

declare(strict_types=1);

namespace App\Modules\Orders\Controllers;

use App\Modules\Orders\Actions\CreateBasketItem;
use App\Modules\Orders\Actions\DeleteBasketItem;
use App\Modules\Orders\Actions\UpdateBasketItem;
use App\Modules\Orders\Data\BasketItemData;
use App\Modules\Orders\Models\Basket;
use App\Modules\Orders\Models\BasketItem;
use App\Modules\Orders\Queries\ListBasketItems;
use App\Modules\Orders\Requests\StoreBasketItemRequest;
use App\Modules\Orders\Requests\UpdateBasketItemRequest;
use App\Modules\Orders\Resources\BasketItemResource;
use Best\Blueprint\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

final class BasketItemController
{
    public function index(Basket $basket, Request $request, ListBasketItems $query): JsonResponse
    {
        Gate::authorize('viewAny', BasketItem::class);

        return ApiResponse::collection(BasketItemResource::collection($query->handle($request)));
    }

    public function store(Basket $basket, StoreBasketItemRequest $request, CreateBasketItem $action): JsonResponse
    {
        $basketItem = $action->handle(BasketItemData::fromRequest($request));

        return ApiResponse::created(new BasketItemResource($basketItem));
    }

    public function show(Basket $basket, BasketItem $basketItem): JsonResponse
    {
        Gate::authorize('view', $basketItem);
        abort_unless($basketItem->basket()->is($basket), 404);

        return ApiResponse::resource(new BasketItemResource($basketItem));
    }

    public function update(Basket $basket, UpdateBasketItemRequest $request, BasketItem $basketItem, UpdateBasketItem $action): JsonResponse
    {
        abort_unless($basketItem->basket()->is($basket), 404);

        return ApiResponse::resource(new BasketItemResource($action->handle($basketItem, BasketItemData::fromRequest($request))));
    }

    public function destroy(Basket $basket, BasketItem $basketItem, DeleteBasketItem $action): Response
    {
        Gate::authorize('delete', $basketItem);
        abort_unless($basketItem->basket()->is($basket), 404);

        $action->handle($basketItem);

        return response()->noContent();
    }
}
