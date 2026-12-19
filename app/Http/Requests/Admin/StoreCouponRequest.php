<?php

namespace App\Http\Requests\Admin;

use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper(trim((string) $this->input('code', ''))),
            'min_total' => filled($this->input('min_total')) ? $this->input('min_total') : '0.00',
            'starts_at' => filled($this->input('starts_at')) ? $this->input('starts_at') : null,
            'ends_at' => filled($this->input('ends_at')) ? $this->input('ends_at') : null,
            'usage_limit' => filled($this->input('usage_limit')) ? (int) $this->input('usage_limit') : null,
        ]);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Coupon|null $coupon */
        $coupon = $this->route('coupon');

        return [
            'code' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('coupons', 'code')->ignore($coupon?->id),
            ],
            'type' => ['required', 'string', Rule::in(['yuzde', 'tutar'])],
            'value' => [
                'required',
                'numeric',
                'gt:0',
                $this->input('type') === 'yuzde' ? 'max:100' : 'max:1000000',
            ],
            'min_total' => ['required', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kupon kodu zorunludur.',
            'code.regex' => 'Kupon kodu yalnızca büyük harf, rakam, tire ve alt çizgi içerebilir.',
            'code.unique' => 'Bu kupon kodu sistemde zaten kayıtlı.',
            'type.in' => 'Kupon tipi yüzde veya tutar olmalıdır.',
            'value.required' => 'İndirim değeri zorunludur.',
            'value.gt' => 'İndirim değeri 0’dan büyük olmalıdır.',
            'value.max' => 'Yüzde indirim kuponu en fazla %100 olabilir.',
            'ends_at.after_or_equal' => 'Bitiş tarihi başlangıç tarihinden önce olamaz.',
        ];
    }
}
