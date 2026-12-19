<?php

namespace App\Actions\Checkout;

class IyzicoInstallmentCalculatorAction
{
    /**
     * iyzico Sandbox banka/kart ailesi bazlı taksit oranları (%).
     *
     * @var array<string, array{bank: string, color: string, rates: array<int, float>}>
     */
    private const CARD_FAMILIES = [
        'Bonus' => [
            'bank' => 'Garanti BBVA',
            'color' => '#10b981',
            'rates' => [1 => 0.0, 2 => 0.0, 3 => 0.0, 6 => 6.5, 9 => 10.5, 12 => 14.5],
        ],
        'Axess' => [
            'bank' => 'Akbank',
            'color' => '#f59e0b',
            'rates' => [1 => 0.0, 2 => 0.0, 3 => 0.0, 6 => 6.9, 9 => 11.0, 12 => 15.0],
        ],
        'World' => [
            'bank' => 'Yapı Kredi',
            'color' => '#7c3aed',
            'rates' => [1 => 0.0, 2 => 0.0, 3 => 0.0, 6 => 6.2, 9 => 10.2, 12 => 14.2],
        ],
        'Maximum' => [
            'bank' => 'İş Bankası',
            'color' => '#ec4899',
            'rates' => [1 => 0.0, 2 => 0.0, 3 => 0.0, 6 => 6.8, 9 => 10.8, 12 => 14.8],
        ],
    ];

    /**
     * @return list<array{
     *     cardFamily: string,
     *     bankName: string,
     *     accentColor: string,
     *     options: list<array{installmentNumber: int, monthlyPrice: string, totalPrice: string, interestRate: float}>
     * }>
     */
    public function handle(string|float $price): array
    {
        $baseKurus = (int) round(((float) $price) * 100);

        if ($baseKurus <= 0) {
            return [];
        }

        $result = [];

        foreach (self::CARD_FAMILIES as $family => $config) {
            $options = [];

            foreach ($config['rates'] as $count => $rate) {
                $totalKurus = (int) round($baseKurus * (1 + ($rate / 100)));
                $monthlyKurus = (int) round($totalKurus / $count);

                $options[] = [
                    'installmentNumber' => $count,
                    'monthlyPrice' => number_format($monthlyKurus / 100, 2, '.', ''),
                    'totalPrice' => number_format($totalKurus / 100, 2, '.', ''),
                    'interestRate' => $rate,
                ];
            }

            $result[] = [
                'cardFamily' => $family,
                'bankName' => $config['bank'],
                'accentColor' => $config['color'],
                'options' => $options,
            ];
        }

        return $result;
    }
}
