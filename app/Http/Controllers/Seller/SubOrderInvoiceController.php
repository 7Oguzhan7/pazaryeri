<?php

namespace App\Http\Controllers\Seller;

use App\Actions\Seller\GenerateSubOrderInvoicePdfAction;
use App\Http\Controllers\Controller;
use App\Models\SubOrder;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SubOrderInvoiceController extends Controller
{
    public function __invoke(SubOrder $subOrder, GenerateSubOrderInvoicePdfAction $pdfGenerator): Response
    {
        Gate::authorize('view', $subOrder);

        $binary = $pdfGenerator->handle($subOrder);
        $fileName = sprintf('fatura-%s.pdf', $subOrder->sub_order_number);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }
}
