<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Cart\MergeGuestCartAction;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolveTabSessionMiddleware;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(Request $request, MergeGuestCartAction $mergeGuestCart): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ]);

        $throttleKey = Str::transliterate(
            Str::lower($request->string('email')->toString()).'|'.$request->ip(),
        );

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            event(new Lockout($request));
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ]);
        }

        $guestSessionId = $request->session()->getId();
        $rawGuestCartId = $request->session()->get('guest_cart_id');
        $guestCartId = is_numeric($rawGuestCartId) ? (int) $rawGuestCartId : null;

        $tabId = ResolveTabSessionMiddleware::extractTabId($request);

        if (! Auth::attempt(
            $request->only('email', 'password'),
            $tabId === null && $request->boolean('remember'),
        )) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->forget('guest_cart_id');
        $request->session()->regenerate();

        $user = $request->user();
        $tabId = ResolveTabSessionMiddleware::extractTabId($request);

        if ($user && $tabId !== null) {
            /** @var array<string, int> $tabUsers */
            $tabUsers = $request->session()->get(ResolveTabSessionMiddleware::SESSION_MAP_KEY, []);
            $tabUsers[$tabId] = $user->id;
            $request->session()->put(ResolveTabSessionMiddleware::SESSION_MAP_KEY, $tabUsers);

            // Çoklu sekme izolasyonu için tekil paylaşılan login anahtarını temizle
            $guard = Auth::guard('web');
            if (method_exists($guard, 'getName')) {
                $request->session()->forget($guard->getName());
            }
            $guard->setUser($user);
        }

        if ($user) {
            $mergeGuestCart->handle($user, $guestSessionId, $guestCartId);
            $this->clearMismatchedIntendedUrl($request, $user);
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $tabId = ResolveTabSessionMiddleware::extractTabId($request);

        if ($tabId !== null) {
            /** @var array<string, int> $tabUsers */
            $tabUsers = $request->session()->get(ResolveTabSessionMiddleware::SESSION_MAP_KEY, []);
            unset($tabUsers[$tabId]);

            if ($tabUsers !== []) {
                $request->session()->put(ResolveTabSessionMiddleware::SESSION_MAP_KEY, $tabUsers);
                $guard = Auth::guard('web');
                if (method_exists($guard, 'getName')) {
                    $request->session()->forget($guard->getName());
                }
                $guard->forgetUser();

                return redirect()->route('home');
            }

            $request->session()->forget(ResolveTabSessionMiddleware::SESSION_MAP_KEY);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function clearMismatchedIntendedUrl(Request $request, User $user): void
    {
        $intended = (string) $request->session()->get('url.intended', '');
        if ($intended === '') {
            return;
        }

        $path = parse_url($intended, PHP_URL_PATH) ?: '';
        $user->loadMissing(['roles', 'seller']);

        if (str_starts_with($path, '/admin') && ! $user->hasRole('admin')) {
            $request->session()->forget('url.intended');
        } elseif (
            str_starts_with($path, '/satici')
            && ! str_starts_with($path, '/satici-basvurusu')
            && ! ($user->hasRole('seller') && $user->seller?->status === Seller::STATUS_APPROVED)
        ) {
            $request->session()->forget('url.intended');
        } elseif (
            (str_starts_with($path, '/odeme') || str_starts_with($path, '/hesabim/siparisler'))
            && ! $user->canShop()
        ) {
            $request->session()->forget('url.intended');
        }
    }
}
