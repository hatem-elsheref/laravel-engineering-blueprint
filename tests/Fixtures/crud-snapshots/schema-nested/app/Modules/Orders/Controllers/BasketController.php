<?php

declare(strict_types=1);

namespace App\Modules\Orders\Controllers;

use App\Modules\Orders\Actions\CreateBasket;
use App\Modules\Orders\Actions\DeleteBasket;
use App\Modules\Orders\Actions\UpdateBasket;
use App\Modules\Orders\Data\BasketData;
use App\Modules\Orders\Models\Basket;
use App\Modules\Orders\Queries\ListBaskets;
use App\Modules\Orders\Requests\StoreBasketRequest;
use App\Modules\Orders\Requests\UpdateBasketRequest;
use App\Modules\Orders\Resources\BasketResource;
use Best\Blueprint\Http\ApiResponse;
use Best\Blueprint\Support\ListPerPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

final class BasketController
{
    public function index(Request $request, ListBaskets $query): JsonResponse
    {
        Gate::authorize('viewAny', Basket::class);

        return ApiResponse::collection(BasketResource::collection($query->handle(ListPerPage::fromRequest($request))));
    }

    public function store(StoreBasketRequest $request, CreateBasket $action): JsonResponse
    {
        $basket = $action->handle(BasketData::fromRequest($request));

        return ApiResponse::created(new BasketResource($basket));
    }

    public function show(Basket $basket): JsonResponse
    {
        Gate::authorize('view', $basket);

        return ApiResponse::resource(new BasketResource($basket));
    }

    public function update(UpdateBasketRequest $request, Basket $basket, UpdateBasket $action): JsonResponse
    {
        return ApiResponse::resource(new BasketResource($action->handle($basket, BasketData::fromRequest($request))));
    }

    public function destroy(Basket $basket, DeleteBasket $action): Response
    {
        Gate::authorize('delete', $basket);

        $action->handle($basket);

        return response()->noContent();
    }
}
