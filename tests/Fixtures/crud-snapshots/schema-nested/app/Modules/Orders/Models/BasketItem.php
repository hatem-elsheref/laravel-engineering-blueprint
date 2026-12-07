<?php

declare(strict_types=1);

namespace App\Modules\Orders\Models;

use Database\Factories\Orders\BasketItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class BasketItem extends Model
{
    /** @use HasFactory<BasketItemFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sku',
        'quantity',
        'notes',
        'basket_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'notes' => 'array',
            'basket_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Basket, $this>
     */
    public function basket(): BelongsTo
    {
        return $this->belongsTo(Basket::class);
    }

    protected static function newFactory(): BasketItemFactory
    {
        return BasketItemFactory::new();
    }
}
