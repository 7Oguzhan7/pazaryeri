<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveTabSessionMiddleware
{
    public const HEADER_NAME = 'X-Tab-Id';

    public const COOKIE_NAME = 'tiklaal_active_tab';

    public const SESSION_MAP_KEY = 'tab_auth_users';

    public function handle(Request $request, Closure $next): Response
    {
        $tabId = self::extractTabId($request);

        if ($tabId === null) {
            return $next($request);
        }

        /** @var array<string, int> $tabUsers */
        $tabUsers = $request->session()->get(self::SESSION_MAP_KEY, []);
        $mappedUserId = $tabUsers[$tabId] ?? null;

        if (is_numeric($mappedUserId)) {
            $user = User::query()->find((int) $mappedUserId);

            if ($user) {
                Auth::guard('web')->setUser($user);
            } else {
                unset($tabUsers[$tabId]);
                $request->session()->put(self::SESSION_MAP_KEY, $tabUsers);
                $this->forceGuestForRequest($request);
            }
        } else {
            $this->forceGuestForRequest($request);
        }

        return $next($request);
    }

    public static function extractTabId(Request $request): ?string
    {
        $raw = $request->header(self::HEADER_NAME) ?: $request->cookie(self::COOKIE_NAME);

        if (! is_string($raw)) {
            return null;
        }

        $trimmed = trim($raw);

        return preg_match('/^[a-zA-Z0-9_-]{8,64}$/', $trimmed) === 1 ? $trimmed : null;
    }

    private function forceGuestForRequest(Request $request): void
    {
        $guard = Auth::guard('web');
        $sessionKey = method_exists($guard, 'getName') ? $guard->getName() : null;

        if (is_string($sessionKey) && $request->session()->has($sessionKey)) {
            $request->session()->forget($sessionKey);
        }

        $guard->forgetUser();
    }
}
