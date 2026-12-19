<?php

namespace App\Actions\Seller;

use App\Models\OrderItem;
use App\Models\SubOrder;

class GenerateSubOrderInvoicePdfAction
{
    /**
     * Generates a valid, zero-dependency PDF 1.4 invoice binary for a seller's SubOrder.
     */
    public function handle(SubOrder $subOrder): string
    {
        $subOrder->loadMissing(['order.user', 'seller', 'items']);

        $order = $subOrder->order;
        $seller = $subOrder->seller;
        $address = is_array($order?->address) ? $order->address : [];

        $lines = [
            'TIKLAAL PAZARYERI - SATICI E-FATURA BELGESI',
            '======================================================================',
            sprintf('Fatura / Alt Siparis No : %s', $subOrder->sub_order_number),
            sprintf('Ana Siparis No          : %s', $order?->order_number ?? '-'),
            sprintf('Fatura Tarihi           : %s', ($subOrder->created_at ?? now())->format('d.m.Y H:i')),
            sprintf('Durum                   : %s', $subOrder->status),
            '----------------------------------------------------------------------',
            'SATICI BILGILERI',
            sprintf('Magaza Adi : %s', $this->ascii($seller?->store_name ?? '-')),
            sprintf('Vergi No   : %s', $seller?->tax_number ?? '-'),
            sprintf('IBAN       : %s', $seller?->iban ?? '-'),
            '----------------------------------------------------------------------',
            'ALICI / TESLIMAT BILGILERI',
            sprintf('Musteri    : %s', $this->ascii($address['recipient_name'] ?? $order?->user?->name ?? '-')),
            sprintf('Il / Ilce  : %s / %s', $this->ascii($address['city'] ?? '-'), $this->ascii($address['district'] ?? '-')),
            sprintf('Adres      : %s', $this->ascii($address['full_address'] ?? '-')),
            '----------------------------------------------------------------------',
            'SIPARIS KALEMLERI',
        ];

        foreach ($subOrder->items as $index => $item) {
            /** @var OrderItem $item */
            $lineTotal = number_format(((float) $item->price) * $item->quantity, 2, '.', '');
            $lines[] = sprintf(
                '%d. %s | %d x %s TL = %s TL',
                $index + 1,
                $this->ascii(mb_substr($item->product_name, 0, 42)),
                $item->quantity,
                number_format((float) $item->price, 2, '.', ''),
                $lineTotal,
            );
        }

        $lines[] = '----------------------------------------------------------------------';
        $lines[] = sprintf('Ara Toplam           : %s TL', number_format((float) $subOrder->subtotal, 2, '.', ''));
        $lines[] = sprintf('Kargo Ucreti         : %s TL', number_format((float) $subOrder->shipping_cost, 2, '.', ''));
        $lines[] = sprintf('Platform Komisyonu   : -%s TL', number_format((float) $subOrder->commission_amount, 2, '.', ''));
        $lines[] = sprintf('Satici Net Hakedisi  : %s TL', number_format((float) $subOrder->seller_amount, 2, '.', ''));
        $lines[] = '======================================================================';
        $lines[] = 'Bu belge TiklaAl Pazaryeri sistemi tarafindan elektronik olarak uretilmistir.';

        return $this->buildPdfBinary($lines);
    }

    /**
     * @param  list<string>  $lines
     */
    private function buildPdfBinary(array $lines): string
    {
        $contentCommands = ["BT\n/F1 10 Tf\n45 785 Td\n15 TL"];
        foreach ($lines as $index => $line) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $contentCommands[] = $index === 0 ? "({$escaped}) Tj" : "T* ({$escaped}) Tj";
        }
        $contentCommands[] = 'ET';
        $stream = implode("\n", $contentCommands);

        $objects = [
            1 => '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj',
            2 => '2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj',
            3 => '3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >> endobj',
            4 => '4 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Courier >> endobj',
            5 => sprintf("5 0 obj << /Length %d >> stream\n%s\nendstream endobj", strlen($stream), $stream),
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $body."\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= sprintf("xref\n0 %d\n0000000000 65535 f \n", count($objects) + 1);
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= sprintf(
            "trailer << /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF",
            count($objects) + 1,
            $xrefOffset,
        );

        return $pdf;
    }

    private function ascii(string $text): string
    {
        return strtr($text, [
            'ç' => 'c', 'Ç' => 'C',
            'ğ' => 'g', 'Ğ' => 'G',
            'ı' => 'i', 'İ' => 'I',
            'ö' => 'o', 'Ö' => 'O',
            'ş' => 's', 'Ş' => 'S',
            'ü' => 'u', 'Ü' => 'U',
        ]);
    }
}
