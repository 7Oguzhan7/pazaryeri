<?php

namespace App\Http\Requests\Seller;

use App\Enums\SubOrderStatus;
use App\Models\SubOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var SubOrder|null $subOrder */
        $subOrder = $this->route('subOrder');

        return $subOrder !== null && ($this->user()?->can('updateStatus', $subOrder) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cargo_company' => trim((string) $this->input('cargo_company', '')) ?: null,
            'tracking_number' => trim((string) $this->input('tracking_number', '')) ?: null,
        ]);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(SubOrderStatus::class)],
            'cargo_company' => [
                Rule::requiredIf(fn (): bool => $this->input('status') === SubOrderStatus::Shipped->value),
                'nullable',
                'string',
                'min:2',
                'max:100',
            ],
            'tracking_number' => [
                Rule::requiredIf(fn (): bool => $this->input('status') === SubOrderStatus::Shipped->value),
                'nullable',
                'string',
                'min:4',
                'max:100',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Lütfen yeni sipariş durumunu seçin.',
            'status.Illuminate\Validation\Rules\Enum' => 'Geçersiz bir alt sipariş durumu seçildi.',
            'cargo_company.required' => 'Siparişi kargoya verirken kargo firması seçilmesi zorunludur.',
            'cargo_company.min' => 'Kargo firması adı en az 2 karakter olmalıdır.',
            'tracking_number.required' => 'Siparişi kargoya verirken kargo takip numarası girilmesi zorunludur.',
            'tracking_number.min' => 'Kargo takip numarası en az 4 karakter olmalıdır.',
        ];
    }
}
