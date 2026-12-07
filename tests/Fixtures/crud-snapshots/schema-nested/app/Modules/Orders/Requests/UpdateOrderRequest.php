<?php

declare(strict_types=1);

namespace App\Modules\Orders\Requests;

use App\Modules\Orders\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('order')) ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', 'min:2', Rule::unique('orders', 'name')->ignore($this->route('order'))],
            'quantity' => ['required', 'integer', 'between:-2147483648,2147483647'],
            'tags' => ['present', 'array', 'max:100'],
            'tags.*' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:65535'],
            'total' => ['required', 'numeric', 'between:-9999999999.99,9999999999.99'],
            'status' => ['required', 'string', Rule::enum(OrderStatus::class)],
        ];
    }
}
