<?php

namespace App\Http\Controllers\Seller;

use App\Actions\Seller\SubmitSellerApplicationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\StoreSellerApplicationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationController extends Controller
{
    public function create(Request $request): Response
    {
        $user = $request->user();
        $user->loadMissing('seller');
        $seller = $user->seller;

        return Inertia::render('Seller/Application', [
            'application' => $seller
                ? [
                    'storeName' => $seller->store_name,
                    'status' => $seller->status,
                    'taxNumber' => $seller->tax_number,
                    'iban' => $seller->iban,
                ]
                : null,
        ]);
    }

    public function store(
        StoreSellerApplicationRequest $request,
        SubmitSellerApplicationAction $submitApplication,
    ): RedirectResponse {
        $submitApplication->handle($request->user(), $request->validated());

        return redirect()
            ->route('seller.application.create')
            ->with('status', 'seller-application-submitted');
    }
}
