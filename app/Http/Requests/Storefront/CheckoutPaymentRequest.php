<?php

namespace App\Http\Requests\Storefront;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CheckoutPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Order::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $rawCard = (string) $this->input('card_number', '');
        $rawYear = trim((string) $this->input('expire_year', ''));

        if (strlen($rawYear) === 2 && ctype_digit($rawYear)) {
            $rawYear = '20'.$rawYear;
        }

        $this->merge([
            'card_number' => preg_replace('/\D+/', '', $rawCard) ?? '',
            'expire_month' => str_pad(trim((string) $this->input('expire_month', '')), 2, '0', STR_PAD_LEFT),
            'expire_year' => $rawYear,
            'cvc' => trim((string) $this->input('cvc', '')),
        ]);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'address_id' => [
                'required',
                'integer',
                Rule::exists('addresses', 'id')->where('user_id', $this->user()?->id ?? 0),
            ],
            'idempotency_key' => ['required', 'string', 'min:8', 'max:64'],
            'distance_sales_accepted' => ['accepted'],
            'card_holder_name' => ['required', 'string', 'min:3', 'max:100'],
            'card_number' => ['required', 'string', 'regex:/^\d{15,16}$/'],
            'expire_month' => ['required', 'string', 'regex:/^(0[1-9]|1[0-2])$/'],
            'expire_year' => ['required', 'string', 'regex:/^\d{4}$/'],
            'cvc' => ['required', 'string', 'regex:/^\d{3,4}$/'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $month = (int) $this->input('expire_month', 0);
            $year = (int) $this->input('expire_year', 0);

            if ($month >= 1 && $month <= 12 && $year >= 2000) {
                $currentYear = (int) now()->format('Y');
                $currentMonth = (int) now()->format('m');

                if ($year < $currentYear || ($year === $currentYear && $month < $currentMonth)) {
                    $validator->errors()->add('expire_year', 'Kartın son kullanma tarihi geçmiş olamaz.');
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'address_id.required' => 'Lütfen bir teslimat adresi seçin.',
            'address_id.exists' => 'Seçilen teslimat adresi hesabınıza ait değil.',
            'idempotency_key.required' => 'Ödeme güvenlik anahtarı eksik, sayfayı yenileyip tekrar deneyin.',
            'distance_sales_accepted.accepted' => 'Devam etmek için Mesafeli Satış Sözleşmesi’ni onaylamanız gerekmektedir.',
            'card_holder_name.required' => 'Kart üzerindeki ad soyad zorunludur.',
            'card_holder_name.min' => 'Kart üzerindeki ad soyad en az 3 karakter olmalıdır.',
            'card_number.required' => 'Kart numarası zorunludur.',
            'card_number.regex' => 'Kart numarası 15 veya 16 rakamdan oluşmalıdır.',
            'expire_month.required' => 'Son kullanma ayı zorunludur.',
            'expire_month.regex' => 'Geçerli bir son kullanma ayı seçin (01–12).',
            'expire_year.required' => 'Son kullanma yılı zorunludur.',
            'expire_year.regex' => 'Geçerli bir son kullanma yılı girin.',
            'cvc.required' => 'Güvenlik kodu (CVC) zorunludur.',
            'cvc.regex' => 'CVC kodu 3 veya 4 rakamdan oluşmalıdır.',
        ];
    }
}
