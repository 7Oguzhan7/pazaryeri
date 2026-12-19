<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) $this->input('title', '')),
            'image' => trim((string) $this->input('image', '')),
            'url' => trim((string) $this->input('url', '')) ?: null,
            'sort' => (int) $this->input('sort', 0),
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'image' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'string', 'max:255'],
            'sort' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Banner başlığı zorunludur.',
            'title.min' => 'Banner başlığı en az 3 karakter olmalıdır.',
            'image.required' => 'Banner görsel yolu veya şablonu zorunludur.',
        ];
    }
}
