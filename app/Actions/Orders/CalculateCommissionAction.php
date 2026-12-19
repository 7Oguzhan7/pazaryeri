<?php

namespace App\Actions\Orders;

use InvalidArgumentException;

class CalculateCommissionAction
{
    /**
     * Computes kuruş-exact gross subtotal, category-based platform commission, and net seller payout
     * for a sub-order's items without floating-point storage errors.
     *
     * @param  array<int, array{
     *     unitPrice: string|int|float,
     *     quantity: int,
     *     commissionRate: string|int|float
     * }>  $items
     * @return array{
     *     grossSubtotal: string,
     *     commissionAmount: string,
     *     sellerAmount: string,
     *     items: list<array{
     *         lineGross: string,
     *         commissionRate: string,
     *         commissionAmount: string,
     *         sellerNetAmount: string
     *     }>
     * }
     */
    public function handle(array $items): array
    {
        $totalGrossCents = 0;
        $totalCommissionCents = 0;
        $lineBreakdowns = [];

        foreach ($items as $item) {
            $quantity = (int) ($item['quantity'] ?? 0);
            if ($quantity <= 0) {
                continue;
            }

            $unitPriceCents = $this->amountToCents((string) ($item['unitPrice'] ?? '0.00'));
            $rateBasisPoints = $this->rateToBasisPoints((string) ($item['commissionRate'] ?? '0.00'));

            $lineGrossCents = $unitPriceCents * $quantity;
            $lineCommissionCents = (int) round(($lineGrossCents * $rateBasisPoints) / 10000);
            $lineCommissionCents = min($lineGrossCents, max(0, $lineCommissionCents));
            $lineNetCents = $lineGrossCents - $lineCommissionCents;

            $totalGrossCents += $lineGrossCents;
            $totalCommissionCents += $lineCommissionCents;

            $lineBreakdowns[] = [
                'lineGross' => $this->formatCents($lineGrossCents),
                'commissionRate' => $this->formatCents($rateBasisPoints),
                'commissionAmount' => $this->formatCents($lineCommissionCents),
                'sellerNetAmount' => $this->formatCents($lineNetCents),
            ];
        }

        $totalSellerCents = max(0, $totalGrossCents - $totalCommissionCents);

        return [
            'grossSubtotal' => $this->formatCents($totalGrossCents),
            'commissionAmount' => $this->formatCents($totalCommissionCents),
            'sellerAmount' => $this->formatCents($totalSellerCents),
            'items' => $lineBreakdowns,
        ];
    }

    public function amountToCents(string $amount): int
    {
        $normalized = str_replace(',', '.', trim($amount));

        if ($normalized === '' || ! is_numeric($normalized)) {
            throw new InvalidArgumentException("Geçersiz parasal tutar: {$amount}");
        }

        $negative = str_starts_with($normalized, '-');
        if ($negative || str_starts_with($normalized, '+')) {
            $normalized = substr($normalized, 1);
        }

        $parts = explode('.', $normalized, 2);
        $whole = (int) ($parts[0] === '' ? '0' : $parts[0]);
        $fractionRaw = $parts[1] ?? '00';
        $fractionPadded = str_pad(substr($fractionRaw, 0, 3), 3, '0');
        $cents = (int) substr($fractionPadded, 0, 2);
        $thirdDigit = (int) ($fractionPadded[2] ?? '0');

        if ($thirdDigit >= 5) {
            $cents++;
        }

        $total = ($whole * 100) + $cents;

        if ($negative && $total > 0) {
            throw new InvalidArgumentException("Komisyon hesabında negatif tutar kullanılamaz: {$amount}");
        }

        return $total;
    }

    public function rateToBasisPoints(string $rate): int
    {
        $bps = $this->amountToCents($rate);

        if ($bps < 0 || $bps > 10000) {
            throw new InvalidArgumentException("Komisyon oranı %0 ile %100 arasında olmalıdır: {$rate}");
        }

        return $bps;
    }

    public function formatCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $abs = abs($cents);

        return sprintf('%s%d.%02d', $sign, intdiv($abs, 100), $abs % 100);
    }
}
