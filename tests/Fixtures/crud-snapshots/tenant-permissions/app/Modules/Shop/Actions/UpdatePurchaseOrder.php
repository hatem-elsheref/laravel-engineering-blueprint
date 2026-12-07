<?php

declare(strict_types=1);

namespace App\Modules\Shop\Actions;

use App\Modules\Shop\Data\PurchaseOrderData;
use App\Modules\Shop\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;

final class UpdatePurchaseOrder
{
    public function handle(PurchaseOrder $purchaseOrder, PurchaseOrderData $purchaseOrderData): PurchaseOrder
    {
        return DB::transaction(function () use ($purchaseOrder, $purchaseOrderData): PurchaseOrder {
            $purchaseOrder->update($purchaseOrderData->toArray());

            return $purchaseOrder->refresh();
        });
    }
}
