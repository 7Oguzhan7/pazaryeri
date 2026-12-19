<?php

namespace App\Http\Requests\Account;

use App\Models\Address;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        $address = $this->route('address');

        return $address instanceof Address
            ? ($this->user()?->can('update', $address) ?? false)
            : ($this->user()?->can('create', Address::class) ?? false);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var array<string, list<string>> $locations */
        $locations = config('locations', []);
        $cities = array_keys($locations);
        $selectedCity = (string) $this->input('city', '');
        $districtsForCity = $locations[$selectedCity] ?? [];

        return [
            'title' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', Rule::in($cities)],
            'district' => ['required', 'string', Rule::in($districtsForCity)],
            'full_address' => ['required', 'string', 'min:10', 'max:500'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Adres başlığı zorunludur (ör. Ev, İş).',
            'title.max' => 'Adres başlığı en fazla 100 karakter olabilir.',
            'city.required' => 'Lütfen bir il seçin.',
            'city.in' => 'Seçilen il geçerli değil.',
            'district.required' => 'Lütfen bir ilçe seçin.',
            'district.in' => 'Seçilen ilçe, seçtiğiniz ile ait değil.',
            'full_address.required' => 'Açık adres alanı zorunludur.',
            'full_address.min' => 'Açık adres en az 10 karakter olmalıdır.',
            'full_address.max' => 'Açık adres en fazla 500 karakter olabilir.',
        ];
    }
}
