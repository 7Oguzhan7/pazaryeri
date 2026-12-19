<?php

namespace App\Http\Requests\Storefront;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;

class StoreProductReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return $product !== null
            && ($this->user()?->can('create', [Review::class, $product]) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'comment' => trim((string) $this->input('comment', '')) ?: null,
        ]);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'order_item_id' => ['nullable', 'integer', 'exists:order_items,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'order_item_id.exists' => 'Değerlendirmek istediğiniz sipariş kalemi bulunamadı.',
            'rating.required' => 'Lütfen 1 ile 5 yıldız arasında bir puan seçin.',
            'rating.integer' => 'Puan değeri tam sayı olmalıdır.',
            'rating.min' => 'Puan en az 1 yıldız olmalıdır.',
            'rating.max' => 'Puan en fazla 5 yıldız olabilir.',
            'comment.required' => 'Lütfen ürün hakkındaki yorumunuzu yazın.',
            'comment.min' => 'Yorumunuz en az 5 karakter olmalıdır.',
            'comment.max' => 'Yorumunuz en fazla 1000 karakter olabilir.',
        ];
    }
}
