<?php

declare(strict_types=1);

namespace App\Modules\Orders\Models;

use Database\Factories\Orders\BasketFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class Basket extends Model
{
    /** @use HasFactory<BasketFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'reference',
    ];

    protected static function newFactory(): BasketFactory
    {
        return BasketFactory::new();
    }
}
