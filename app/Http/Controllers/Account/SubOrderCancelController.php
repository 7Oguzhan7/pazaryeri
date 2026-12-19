<?php

namespace App\Http\Controllers\Account;

use App\Actions\Orders\TransitionSubOrderStatusAction;
use App\Enums\SubOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\SubOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SubOrderCancelController extends Controller
{
    public function __invoke(
        Request $request,
        SubOrder $subOrder,
        TransitionSubOrderStatusAction $transition,
    ): RedirectResponse {
        Gate::authorize('cancelByCustomer', $subOrder);

        if ($subOrder->statusEnum() !== SubOrderStatus::PendingApproval) {
            throw ValidationException::withMessages([
                'status' => 'Yalnızca henüz hazırlanmaya başlamamış (“Onay Bekliyor” durumundaki) siparişler iptal edilebilir. Teslim edilen ürünler için 14 gün içinde iade talebi açabilirsiniz.',
            ]);
        }

        $transition->handle(
            subOrder: $subOrder,
            targetStatus: SubOrderStatus::Cancelled,
        );

        return back()->with('status', 'sub-order-cancelled');
    }
}
