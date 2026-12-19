<?php

namespace App\Actions\Cart;

use App\Models\Coupon;
use Illuminate\Validation\ValidationException;

class ValidateCouponAction
{
    public function handle(string $rawCode, string $cartSubtotal): Coupon
    {
        $code = mb_strtoupper(trim($rawCode), 'UTF-8');

        $coupon = Coupon::query()
            ->whereRaw('UPPER(code) = ?', [$code])
            ->first();

        if (! $coupon) {
            throw ValidationException::withMessages([
                'code' => 'Geçersiz kupon kodu girdiniz.',
            ]);
        }

        $this->assertValidForSubtotal($coupon, $cartSubtotal);

        return $coupon;
    }

    public function assertValidForSubtotal(Coupon $coupon, string $cartSubtotal): void
    {
        if ($coupon->starts_at && now()->lt($coupon->starts_at)) {
            throw ValidationException::withMessages([
                'code' => 'Bu kupon henüz kullanıma açılmamıştır.',
            ]);
        }

        if ($coupon->ends_at && now()->gt($coupon->ends_at)) {
            throw ValidationException::withMessages([
                'code' => 'Bu kuponun kullanım süresi dolmuştur.',
            ]);
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw ValidationException::withMessages([
                'code' => 'Bu kuponun kullanım sınırı dolmuştur.',
            ]);
        }

        $calculator = new CalculateCartTotalsAction;
        $subtotalCents = $calculator->amountToCents($cartSubtotal);
        $minTotalCents = $calculator->amountToCents((string) $coupon->min_total);

        if ($minTotalCents > 0 && $subtotalCents < $minTotalCents) {
            $formattedMin = number_format((float) $coupon->min_total, 2, ',', '.');

            throw ValidationException::withMessages([
                'code' => "Bu kuponu uygulamak için sepet ara toplamı en az {$formattedMin} TL olmalıdır.",
            ]);
        }
    }
}
