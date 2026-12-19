<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('q')->toString());
        $statusFilter = $request->string('durum')->toString();

        $query = Product::query()
            ->with([
                'seller:id,store_name,slug',
                'category:id,name,commission_rate',
                'brand:id,name',
                'variants:id,product_id,price,discount_price,stock',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhereHas('seller', fn ($sq) => $sq->where('store_name', 'like', "%{$search}%"));
            });
        }

        if (in_array($statusFilter, ['aktif', 'pasif', 'onay_bekliyor'], true)) {
            $query->where('status', $statusFilter);
        }

        $products = $query
            ->paginate(20)
            ->withQueryString()
            ->through(function (Product $product): array {
                $minPrice = $product->variants->min(fn ($v) => (float) $v->active_price) ?? 0.0;

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'status' => $product->status,
                    'sellerName' => $product->seller?->store_name ?? '—',
                    'sellerSlug' => $product->seller?->slug,
                    'categoryName' => $product->category?->name ?? '—',
                    'commissionRate' => (string) ($product->category?->commission_rate ?? '10.00'),
                    'brandName' => $product->brand?->name,
                    'minPrice' => number_format($minPrice, 2, '.', ''),
                    'totalStock' => (int) $product->variants->sum('stock'),
                    'variantCount' => $product->variants->count(),
                ];
            });

        return Inertia::render('Admin/Products/Index', [
            'filters' => [
                'q' => $search,
                'durum' => $statusFilter,
            ],
            'products' => $products,
        ]);
    }

    public function updateStatus(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['aktif', 'pasif'])],
        ]);

        $product->update(['status' => $validated['status']]);

        return back()->with('status', 'admin-product-status-updated');
    }
}
