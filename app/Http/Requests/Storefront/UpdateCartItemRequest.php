<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() === null || $this->user()->canShop();
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantity.required' => 'Ürün adedi zorunludur.',
            'quantity.integer' => 'Ürün adedi tam sayı olmalıdır.',
            'quantity.min' => 'Ürün adedi en az 1 olmalıdır.',
            'quantity.max' => 'Tek seferde en fazla 99 adet seçebilirsiniz.',
        ];
    }
}
