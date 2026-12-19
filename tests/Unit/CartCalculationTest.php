<?php

namespace Tests\Unit;

use App\Actions\Cart\CalculateCartTotalsAction;
use PHPUnit\Framework\TestCase;

class CartCalculationTest extends TestCase
{
    public function test_single_seller_below_threshold_adds_standard_shipping_fee(): void
    {
        $calculator = new CalculateCartTotalsAction;

        $result = $calculator->handle([
            [
                'id' => 1,
                'sellerId' => 10,
                'sellerName' => 'Teknoloji Mağazası',
                'unitPrice' => '120.50',
                'quantity' => 2,
            ],
        ]);

        $this->assertSame('241.00', $result['subtotal']);
        $this->assertSame('49.90', $result['shippingTotal']);
        $this->assertSame('0.00', $result['discountAmount']);
        $this->assertSame('290.90', $result['grandTotal']);
        $this->assertFalse($result['sellerGroups'][0]['hasFreeShipping']);
        $this->assertSame('59.00', $result['sellerGroups'][0]['remainingForFreeShipping']);
    }

    public function test_single_seller_at_or_above_300_tl_gets_free_shipping(): void
    {
        $calculator = new CalculateCartTotalsAction;

        $result = $calculator->handle([
            [
                'id' => 1,
                'sellerId' => 10,
                'sellerName' => 'Teknoloji Mağazası',
                'unitPrice' => '150.00',
                'quantity' => 2,
            ],
        ]);

        $this->assertSame('300.00', $result['subtotal']);
        $this->assertSame('0.00', $result['shippingTotal']);
        $this->assertSame('0.00', $result['discountAmount']);
        $this->assertSame('300.00', $result['grandTotal']);
        $this->assertTrue($result['sellerGroups'][0]['hasFreeShipping']);
    }

    public function test_multi_seller_cart_calculates_shipping_per_seller_independently(): void
    {
        $calculator = new CalculateCartTotalsAction;

        $result = $calculator->handle([
            [
                'id' => 1,
                'sellerId' => 10,
                'sellerName' => 'Mağaza A (Ücretsiz Kargo)',
                'unitPrice' => '350.00',
                'quantity' => 1,
            ],
            [
                'id' => 2,
                'sellerId' => 20,
                'sellerName' => 'Mağaza B (Ücretli Kargo)',
                'unitPrice' => '100.00',
                'quantity' => 2,
            ],
        ]);

        $this->assertCount(2, $result['sellerGroups']);
        $this->assertSame('0.00', $result['sellerGroups'][0]['shippingCost']);
        $this->assertSame('49.90', $result['sellerGroups'][1]['shippingCost']);
        $this->assertSame('550.00', $result['subtotal']);
        $this->assertSame('49.90', $result['shippingTotal']);
        $this->assertSame('599.90', $result['grandTotal']);
    }

    public function test_percentage_coupon_applies_exact_decimal_discount_on_subtotal(): void
    {
        $calculator = new CalculateCartTotalsAction;

        $result = $calculator->handle(
            [
                [
                    'id' => 1,
                    'sellerId' => 10,
                    'sellerName' => 'Moda Mağazası',
                    'unitPrice' => '250.00',
                    'quantity' => 1,
                ],
            ],
            [
                'code' => 'BAHAR20',
                'type' => 'yuzde',
                'value' => '20.00',
                'minTotal' => '200.00',
            ],
        );

        // Ara toplam: 250.00, Kargo: 49.90, İndirim (%20): 50.00 => Genel toplam: 249.90
        $this->assertSame('250.00', $result['subtotal']);
        $this->assertSame('49.90', $result['shippingTotal']);
        $this->assertSame('50.00', $result['discountAmount']);
        $this->assertSame('249.90', $result['grandTotal']);
    }

    public function test_fixed_amount_coupon_discount_is_capped_at_subtotal(): void
    {
        $calculator = new CalculateCartTotalsAction;

        $result = $calculator->handle(
            [
                [
                    'id' => 1,
                    'sellerId' => 10,
                    'sellerName' => 'Kozmetik Mağazası',
                    'unitPrice' => '80.00',
                    'quantity' => 1,
                ],
            ],
            [
                'code' => 'HEDİYE100',
                'type' => 'tutar',
                'value' => '100.00',
                'minTotal' => '0.00',
            ],
        );

        // 100 TL kupon 80 TL ara toplamı aşamaz; kargo ücreti korunur
        $this->assertSame('80.00', $result['subtotal']);
        $this->assertSame('80.00', $result['discountAmount']);
        $this->assertSame('49.90', $result['shippingTotal']);
        $this->assertSame('49.90', $result['grandTotal']);
    }

    public function test_coupon_below_minimum_subtotal_threshold_yields_zero_discount(): void
    {
        $calculator = new CalculateCartTotalsAction;

        $result = $calculator->handle(
            [
                [
                    'id' => 1,
                    'sellerId' => 10,
                    'sellerName' => 'Ev Mağazası',
                    'unitPrice' => '400.00',
                    'quantity' => 1,
                ],
            ],
            [
                'code' => 'HOSGELDIN100',
                'type' => 'tutar',
                'value' => '100.00',
                'minTotal' => '500.00',
            ],
        );

        $this->assertSame('400.00', $result['subtotal']);
        $this->assertSame('0.00', $result['discountAmount']);
        $this->assertSame('0.00', $result['shippingTotal']);
        $this->assertSame('400.00', $result['grandTotal']);
    }

    public function test_empty_cart_returns_zero_for_all_totals(): void
    {
        $calculator = new CalculateCartTotalsAction;

        $result = $calculator->handle([]);

        $this->assertSame(0, $result['cartCount']);
        $this->assertSame('0.00', $result['subtotal']);
        $this->assertSame('0.00', $result['shippingTotal']);
        $this->assertSame('0.00', $result['discountAmount']);
        $this->assertSame('0.00', $result['grandTotal']);
    }
}
