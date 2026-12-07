<?php

declare(strict_types=1);

namespace App\Modules\Orders\Requests;

use App\Modules\Orders\Models\BasketItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

final class StoreBasketItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', BasketItem::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $parent = $this->route('basket');

        $this->merge(['basket_id' => $parent instanceof Model ? $parent->getKey() : $parent]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'between:-2147483648,2147483647'],
            'notes' => ['nullable', 'array', 'max:100'],
            'notes.*' => ['nullable', 'string', 'max:255'],
            'basket_id' => ['required', 'integer', 'between:-2147483648,2147483647'],
        ];
    }
}
