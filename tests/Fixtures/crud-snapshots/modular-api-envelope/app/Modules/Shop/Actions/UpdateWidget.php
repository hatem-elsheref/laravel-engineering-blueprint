<?php

declare(strict_types=1);

namespace App\Modules\Shop\Actions;

use App\Modules\Shop\Data\WidgetData;
use App\Modules\Shop\Models\Widget;
use Illuminate\Support\Facades\DB;

final class UpdateWidget
{
    public function handle(Widget $widget, WidgetData $widgetData): Widget
    {
        return DB::transaction(function () use ($widget, $widgetData): Widget {
            $widget->update($widgetData->toArray());

            return $widget->refresh();
        });
    }
}
