<?php

declare(strict_types=1);

namespace App\Modules\Shop\Actions;

use App\Models\User;
use App\Modules\Shop\Data\WidgetData;
use App\Modules\Shop\Models\Widget;
use Illuminate\Support\Facades\DB;

final class CreateWidget
{
    /**
     * The owner is the signed-in user, never request input.
     */
    public function handle(WidgetData $widgetData, User $owner): Widget
    {
        return DB::transaction(function () use ($widgetData, $owner): Widget {
            $widget = new Widget($widgetData->toArray());
            $widget->user()->associate($owner);
            $widget->save();

            return $widget;
        });
    }
}
