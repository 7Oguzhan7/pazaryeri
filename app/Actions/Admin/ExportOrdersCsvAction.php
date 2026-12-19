<?php

namespace App\Actions\Admin;

use App\Actions\Orders\CalculateCommissionAction;
use App\Models\Order;
use App\Models\SubOrder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportOrdersCsvAction
{
    public function __construct(
        private readonly CalculateCommissionAction $money,
    ) {}

    public function handle(?string $paymentStatus = null, ?string $search = null): StreamedResponse
    {
        $query = Order::query()
            ->with([
                'user:id,name,email',
                'subOrders:id,order_id,status,commission_amount',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($paymentStatus !== null && $paymentStatus !== '') {
            $query->where('payment_status', $paymentStatus);
        }

        if ($search !== null && $search !== '') {
            $trimmed = trim($search);
            $query->where(function ($q) use ($trimmed): void {
                $q->where('order_number', 'like', "%{$trimmed}%")
                    ->orWhereHas('user', fn ($uq) => $uq
                        ->where('name', 'like', "%{$trimmed}%")
                        ->orWhere('email', 'like', "%{$trimmed}%"));
            });
        }

        $orders = $query->get();
        $filename = 'tiklaal-siparisler-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($orders): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // Excel'de Türkçe karakterlerin düzgün açılması için UTF-8 BOM
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Sipariş No',
                'Sipariş Tarihi',
                'Müşteri Adı',
                'Müşteri E-posta',
                'Teslimat İl / İlçe',
                'Alt Sipariş Sayısı',
                'Ara Toplam (TL)',
                'Kargo (TL)',
                'Kupon İndirimi (TL)',
                'Genel Toplam (TL)',
                'Platform Komisyonu (TL)',
                'Ödeme Durumu',
            ]);

            foreach ($orders as $order) {
                $commissionCents = 0;
                foreach ($order->subOrders as $subOrder) {
                    /** @var SubOrder $subOrder */
                    if (! in_array($subOrder->status, ['iptal', 'iade'], true)) {
                        $commissionCents += $this->money->amountToCents((string) $subOrder->commission_amount);
                    }
                }

                $city = $order->address['city'] ?? '';
                $district = $order->address['district'] ?? '';
                $region = trim($district.' / '.$city, ' /');

                fputcsv($handle, [
                    $order->order_number,
                    $order->created_at?->format('Y-m-d H:i:s') ?? '',
                    $order->user?->name ?? '—',
                    $order->user?->email ?? '—',
                    $region,
                    $order->subOrders->count(),
                    (string) $order->subtotal,
                    (string) $order->shipping,
                    (string) $order->discount,
                    (string) $order->total,
                    $this->money->formatCents($commissionCents),
                    $order->payment_status,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
