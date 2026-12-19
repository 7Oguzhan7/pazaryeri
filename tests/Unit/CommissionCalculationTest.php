<?php

namespace Tests\Unit;

use App\Actions\Orders\CalculateCommissionAction;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CommissionCalculationTest extends TestCase
{
    private CalculateCommissionAction $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new CalculateCommissionAction;
    }

    public function test_calculates_electronics_eight_percent_category_commission(): void
    {
        $result = $this->calculator->handle([
            [
                'unitPrice' => '1000.00',
                'quantity' => 1,
                'commissionRate' => '8.00',
            ],
        ]);

        $this->assertSame('1000.00', $result['grossSubtotal']);
        $this->assertSame('80.00', $result['commissionAmount']);
        $this->assertSame('920.00', $result['sellerAmount']);
    }

    public function test_calculates_clothing_fifteen_percent_category_commission(): void
    {
        $result = $this->calculator->handle([
            [
                'unitPrice' => '400.00',
                'quantity' => 2,
                'commissionRate' => '15.00',
            ],
        ]);

        $this->assertSame('800.00', $result['grossSubtotal']);
        $this->assertSame('120.00', $result['commissionAmount']);
        $this->assertSame('680.00', $result['sellerAmount']);
    }

    public function test_sums_commissions_accurately_for_mixed_categories_in_single_sub_order(): void
    {
        // Aynı satıcıdan 1 Elektronik (%8 -> 40.00 TL) + 1 Giyim (%15 -> 45.00 TL) ürün alındığında
        $result = $this->calculator->handle([
            [
                'unitPrice' => '500.00',
                'quantity' => 1,
                'commissionRate' => '8.00',
            ],
            [
                'unitPrice' => '300.00',
                'quantity' => 1,
                'commissionRate' => '15.00',
            ],
        ]);

        $this->assertSame('800.00', $result['grossSubtotal']);
        $this->assertSame('85.00', $result['commissionAmount']);
        $this->assertSame('715.00', $result['sellerAmount']);
        $this->assertCount(2, $result['items']);
    }

    public function test_rounds_kurus_without_floating_point_drift_and_conserves_total(): void
    {
        // 199.90 TL * %8.50 = 16.9915 TL -> 16.99 TL komisyon, 182.91 TL satıcı net (Toplam: 199.90 TL)
        $result = $this->calculator->handle([
            [
                'unitPrice' => '199.90',
                'quantity' => 1,
                'commissionRate' => '8.50',
            ],
        ]);

        $this->assertSame('199.90', $result['grossSubtotal']);
        $this->assertSame('16.99', $result['commissionAmount']);
        $this->assertSame('182.91', $result['sellerAmount']);
    }

    public function test_handles_zero_percent_commission_and_empty_items(): void
    {
        $zeroRate = $this->calculator->handle([
            [
                'unitPrice' => '250.00',
                'quantity' => 2,
                'commissionRate' => '0.00',
            ],
        ]);

        $this->assertSame('500.00', $zeroRate['grossSubtotal']);
        $this->assertSame('0.00', $zeroRate['commissionAmount']);
        $this->assertSame('500.00', $zeroRate['sellerAmount']);

        $empty = $this->calculator->handle([]);
        $this->assertSame('0.00', $empty['grossSubtotal']);
        $this->assertSame('0.00', $empty['commissionAmount']);
        $this->assertSame('0.00', $empty['sellerAmount']);
    }

    public function test_rejects_commission_rate_above_hundred_percent(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->handle([
            [
                'unitPrice' => '100.00',
                'quantity' => 1,
                'commissionRate' => '120.00',
            ],
        ]);
    }
}
