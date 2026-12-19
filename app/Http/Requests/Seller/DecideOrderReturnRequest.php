<?php

namespace App\Http\Requests\Seller;

use App\Enums\ReturnStatus;
use App\Models\OrderReturn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideOrderReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var OrderReturn|null $orderReturn */
        $orderReturn = $this->route('orderReturn');

        return $orderReturn !== null && ($this->user()?->can('decide', $orderReturn) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'seller_note' => trim((string) $this->input('seller_note', '')) ?: null,
        ]);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([ReturnStatus::Approved->value, ReturnStatus::Rejected->value]),
            ],
            'seller_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Lütfen iade kararını (Onayla veya Reddet) seçin.',
            'status.in' => 'İade talebi yalnızca onaylanabilir veya reddedilebilir.',
            'seller_note.max' => 'Satıcı açıklama notu en fazla 500 karakter olabilir.',
        ];
    }
}
