<?php

namespace App\Http\Requests\Account;

use App\Models\OrderItem;
use App\Models\OrderReturn;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var OrderItem|null $orderItem */
        $orderItem = $this->route('orderItem');

        return $orderItem !== null
            && ($this->user()?->can('create', [OrderReturn::class, $orderItem]) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reason' => trim((string) $this->input('reason', '')),
        ]);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Lütfen iade talebinizin nedenini açıklayın.',
            'reason.min' => 'İade nedeni en az 10 karakter olmalıdır.',
            'reason.max' => 'İade nedeni en fazla 1000 karakter olabilir.',
        ];
    }
}
