<?php

namespace App\Http\Requests\Admin;

use App\Models\Brand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreBrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $rawSlug = filled($this->input('slug'))
            ? (string) $this->input('slug')
            : (string) $this->input('name');

        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'slug' => Str::slug($rawSlug),
            'logo' => trim((string) $this->input('logo', '')) ?: null,
        ]);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Brand|null $brand */
        $brand = $this->route('brand');

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => [
                'required',
                'string',
                'max:150',
                Rule::unique('brands', 'slug')->ignore($brand?->id),
            ],
            'logo' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Marka adı zorunludur.',
            'name.min' => 'Marka adı en az 2 karakter olmalıdır.',
            'slug.required' => 'Marka kısa adresi (slug) zorunludur.',
            'slug.unique' => 'Bu marka kısa adresi zaten kullanılıyor.',
        ];
    }
}
