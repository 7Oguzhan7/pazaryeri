<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ExportOrdersCsvAction;
use App\Actions\Orders\CalculateCommissionAction;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SubOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(Request $request, CalculateCommissionAction $money): Response
    {
        $paymentStatus = $request->string('odeme')->toString();
        $search = trim($request->string('q')->toString());

        $query = Order::query()
            ->with([
                'user:id,name,email',
                'subOrders.seller:id,store_name',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (in_array($paymentStatus, ['odendi', 'bekliyor', 'basarisiz', 'iade_edildi'], true)) {
            $query->where('payment_status', $paymentStatus);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $paidTotalCents = 0;
        foreach (Order::query()->where('payment_status', 'odendi')->pluck('total') as $paidTotal) {
            $paidTotalCents += $money->amountToCents((string) $paidTotal);
        }

        $orders = $query
            ->paginate(20)
            ->withQueryString()
            ->through(function (Order $order) use ($money): array {
                $commissionCents = 0;
                foreach ($order->subOrders as $subOrder) {
                    if (! in_array($subOrder->status, ['iptal', 'iade'], true)) {
                        $commissionCents += $money->amountToCents((string) $subOrder->commission_amount);
                    }
                }

                return [
                    'id' => $order->id,
                    'orderNumber' => $order->order_number,
                    'customerName' => $order->user?->name ?? '—',
                    'customerEmail' => $order->user?->email ?? '—',
                    'city' => $order->address['city'] ?? '',
                    'district' => $order->address['district'] ?? '',
                    'subOrderCount' => $order->subOrders->count(),
                    'subtotal' => (string) $order->subtotal,
                    'shipping' => (string) $order->shipping,
                    'discount' => (string) $order->discount,
                    'total' => (string) $order->total,
                    'commissionTotal' => $money->formatCents($commissionCents),
                    'paymentStatus' => $order->payment_status,
                    'createdAt' => $order->created_at?->format('d.m.Y H:i'),
                    'stores' => $order->subOrders->map(fn (SubOrder $sub): array => [
                        'subOrderNumber' => $sub->sub_order_number,
                        'sellerName' => $sub->seller?->store_name ?? '—',
                        'status' => $sub->status,
                    ])->all(),
                ];
            });

        return Inertia::render('Admin/Orders/Index', [
            'filters' => [
                'odeme' => $paymentStatus,
                'q' => $search,
            ],
            'paidOrdersRevenue' => $money->formatCents($paidTotalCents),
            'orders' => $orders,
        ]);
    }

    public function show(Order $order): Response
    {
        $order->load([
            'user:id,name,email,phone',
            'payments',
            'subOrders.seller:id,store_name,slug',
            'subOrders.items.returnRequest',
        ]);

        return Inertia::render('Admin/Orders/Show', [
            'order' => [
                'id' => $order->id,
                'orderNumber' => $order->order_number,
                'createdAt' => $order->created_at?->format('d.m.Y H:i'),
                'paymentStatus' => $order->payment_status,
                'couponCode' => $order->coupon_code,
                'subtotal' => (string) $order->subtotal,
                'shipping' => (string) $order->shipping,
                'discount' => (string) $order->discount,
                'total' => (string) $order->total,
                'customerName' => $order->user?->name ?? '—',
                'customerEmail' => $order->user?->email ?? '—',
                'address' => $order->address,
                'subOrders' => $order->subOrders->map(fn (SubOrder $sub): array => [
                    'id' => $sub->id,
                    'subOrderNumber' => $sub->sub_order_number,
                    'sellerName' => $sub->seller?->store_name ?? '—',
                    'status' => $sub->status,
                    'statusLabel' => $sub->statusEnum()->label(),
                    'subtotal' => (string) $sub->subtotal,
                    'shippingCost' => (string) $sub->shipping_cost,
                    'commissionAmount' => (string) $sub->commission_amount,
                    'sellerAmount' => (string) $sub->seller_amount,
                    'cargoCompany' => $sub->cargo_company,
                    'trackingNumber' => $sub->tracking_number,
                    'items' => $sub->items->map(fn (OrderItem $item): array => [
                        'id' => $item->id,
                        'productName' => $item->product_name,
                        'price' => (string) $item->price,
                        'quantity' => $item->quantity,
                        'lineTotal' => number_format(((float) $item->price) * $item->quantity, 2, '.', ''),
                        'returnStatus' => $item->returnRequest?->statusEnum()->label(),
                    ])->all(),
                ])->all(),
            ],
        ]);
    }

    public function export(Request $request, ExportOrdersCsvAction $exporter): StreamedResponse
    {
        return $exporter->handle(
            paymentStatus: $request->string('odeme')->toString() ?: null,
            search: $request->string('q')->toString() ?: null,
        );
    }
}
