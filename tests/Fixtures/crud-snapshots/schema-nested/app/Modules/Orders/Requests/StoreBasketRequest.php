<?php

declare(strict_types=1);

namespace App\Modules\Orders\Requests;

use App\Modules\Orders\Models\Basket;
use Illuminate\Foundation\Http\FormRequest;

final class StoreBasketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Basket::class) ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:255'],
        ];
    }
}
