<?php

namespace App\Http\Controllers\Account;

use App\Actions\Account\DeleteAddressAction;
use App\Actions\Account\SaveAddressAction;
use App\Actions\Account\SetDefaultAddressAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StoreAddressRequest;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AddressController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Address::class);

        $addresses = $request->user()
            ->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Address $address): array => [
                'id' => $address->id,
                'title' => $address->title,
                'city' => $address->city,
                'district' => $address->district,
                'fullAddress' => $address->full_address,
                'isDefault' => $address->is_default,
            ])
            ->all();

        return Inertia::render('Account/Addresses', [
            'addresses' => $addresses,
            'locations' => config('locations', []),
        ]);
    }

    public function store(StoreAddressRequest $request, SaveAddressAction $saveAddress): RedirectResponse
    {
        $saveAddress->create($request->user(), $request->validated());

        if ($request->boolean('return_to_checkout')) {
            return to_route('checkout.show')->with('status', 'address-created');
        }

        return to_route('account.addresses.index')->with('status', 'address-created');
    }

    public function update(
        StoreAddressRequest $request,
        Address $address,
        SaveAddressAction $saveAddress,
    ): RedirectResponse {
        $saveAddress->update($request->user(), $address, $request->validated());

        return to_route('account.addresses.index')->with('status', 'address-updated');
    }

    public function setDefault(
        Request $request,
        Address $address,
        SetDefaultAddressAction $setDefaultAddress,
    ): RedirectResponse {
        Gate::authorize('update', $address);
        $setDefaultAddress->handle($request->user(), $address);

        return to_route('account.addresses.index')->with('status', 'address-default-updated');
    }

    public function destroy(
        Request $request,
        Address $address,
        DeleteAddressAction $deleteAddress,
    ): RedirectResponse {
        Gate::authorize('delete', $address);
        $deleteAddress->handle($request->user(), $address);

        return to_route('account.addresses.index')->with('status', 'address-deleted');
    }
}
