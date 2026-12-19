<?php

namespace App\Providers;

use App\Actions\Storefront\StorefrontCache;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\PersonalAccessToken;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Auth::viaRequest('sanctum', function (Request $request): ?User {
            $bearerToken = $request->bearerToken();

            if (! is_string($bearerToken) || $bearerToken === '') {
                return null;
            }

            $accessToken = PersonalAccessToken::findToken($bearerToken);

            if (! $accessToken) {
                return null;
            }

            $tokenable = $accessToken->tokenable;

            if (! $tokenable instanceof User) {
                return null;
            }

            $accessToken->forceFill(['last_used_at' => now()])->saveQuietly();

            return $tokenable->withAccessToken($accessToken);
        });

        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(60)->by(
                $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip(),
            );
        });

        RateLimiter::for('api-login', function (Request $request): Limit {
            $email = strtolower(trim((string) $request->input('email', '')));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        $cacheInvalidationModels = [
            Category::class,
            Brand::class,
            Product::class,
            ProductVariant::class,
            Seller::class,
            Banner::class,
            Review::class,
        ];

        foreach ($cacheInvalidationModels as $modelClass) {
            $modelClass::saved(static fn () => StorefrontCache::flush());
            $modelClass::deleted(static fn () => StorefrontCache::flush());
        }
    }
}
