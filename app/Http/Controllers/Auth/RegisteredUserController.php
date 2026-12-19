<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Cart\MergeGuestCartAction;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolveTabSessionMiddleware;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    public function store(Request $request, MergeGuestCartAction $mergeGuestCart): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $guestSessionId = $request->session()->getId();
        $rawGuestCartId = $request->session()->get('guest_cart_id');
        $guestCartId = is_numeric($rawGuestCartId) ? (int) $rawGuestCartId : null;

        $user = User::query()->create($validated);

        event(new Registered($user));
        Auth::login($user);
        $request->session()->forget('guest_cart_id');
        $request->session()->regenerate();

        $tabId = ResolveTabSessionMiddleware::extractTabId($request);
        if ($tabId !== null) {
            /** @var array<string, int> $tabUsers */
            $tabUsers = $request->session()->get(ResolveTabSessionMiddleware::SESSION_MAP_KEY, []);
            $tabUsers[$tabId] = $user->id;
            $request->session()->put(ResolveTabSessionMiddleware::SESSION_MAP_KEY, $tabUsers);

            $guard = Auth::guard('web');
            if (method_exists($guard, 'getName')) {
                $request->session()->forget($guard->getName());
            }
            $guard->setUser($user);
        }

        $mergeGuestCart->handle($user, $guestSessionId, $guestCartId);

        return redirect()->route('dashboard');
    }
}
