<?php

use App\Http\Controllers\Account\AddressController as AccountAddressController;
use App\Http\Controllers\Account\DashboardController as AccountDashboardController;
use App\Http\Controllers\Account\FavoritePageController as AccountFavoritePageController;
use App\Http\Controllers\Account\NotificationController as AccountNotificationController;
use App\Http\Controllers\Account\OrderController as AccountOrderController;
use App\Http\Controllers\Account\OrderReturnController as AccountOrderReturnController;
use App\Http\Controllers\Account\SubOrderCancelController as AccountSubOrderCancelController;
use App\Http\Controllers\Admin\BannerController as AdminBannerController;
use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReviewModerationController as AdminReviewModerationController;
use App\Http\Controllers\Admin\SellerApplicationController as AdminSellerApplicationController;
use App\Http\Controllers\Admin\SellerController as AdminSellerController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Seller\ApplicationController as SellerApplicationController;
use App\Http\Controllers\Seller\DashboardController as SellerDashboardController;
use App\Http\Controllers\Seller\ProductController as SellerProductController;
use App\Http\Controllers\Seller\QuestionController as SellerQuestionController;
use App\Http\Controllers\Seller\ReturnRequestController as SellerReturnRequestController;
use App\Http\Controllers\Seller\SubOrderController as SellerSubOrderController;
use App\Http\Controllers\Seller\SubOrderInvoiceController as SellerSubOrderInvoiceController;
use App\Http\Controllers\Storefront\CartCouponController;
use App\Http\Controllers\Storefront\CartItemController;
use App\Http\Controllers\Storefront\CartPageController;
use App\Http\Controllers\Storefront\CategoryPageController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\FavoriteController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\ProductMediaController;
use App\Http\Controllers\Storefront\ProductPageController;
use App\Http\Controllers\Storefront\ProductQuestionController;
use App\Http\Controllers\Storefront\ProductReviewController;
use App\Http\Controllers\Storefront\SearchSuggestionController;
use App\Http\Controllers\Storefront\SellerStoreController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('arama/oneri', SearchSuggestionController::class)
    ->middleware('throttle:60,1')
    ->name('search.suggestions');
Route::get('magaza/{slug}', SellerStoreController::class)->name('sellers.show');
Route::get('kategori/{slug}', CategoryPageController::class)->name('categories.show');
Route::get('urun/{slug}', ProductPageController::class)->name('products.show');
Route::post('urun/{product:slug}/gorseller', [ProductMediaController::class, 'store'])
    ->middleware('auth')
    ->name('products.media.store');
Route::post('urun/{product:slug}/yorumlar', [ProductReviewController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('products.reviews.store');

Route::get('sepet', CartPageController::class)->name('cart.show');
Route::post('cart/items', [CartItemController::class, 'store'])->name('cart.items.store');
Route::patch('cart/items/{cartItem}', [CartItemController::class, 'update'])->name('cart.items.update');
Route::delete('cart/items/{cartItem}', [CartItemController::class, 'destroy'])->name('cart.items.destroy');
Route::post('sepet/kupon', [CartCouponController::class, 'store'])->name('cart.coupon.store');
Route::delete('sepet/kupon', [CartCouponController::class, 'destroy'])->name('cart.coupon.destroy');

Route::post('odeme/iyzico/callback', [CheckoutController::class, 'callback'])
    ->name('checkout.callback');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('odeme', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('odeme', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('odeme/3d-secure/{token}', [CheckoutController::class, 'showThreeDS'])->name('checkout.threeds.show');
    Route::get('odeme/hata', [CheckoutController::class, 'failed'])->name('checkout.failed');
});

Route::post('favoriler/{product}', [FavoriteController::class, 'toggle'])
    ->middleware('auth')
    ->name('favorites.toggle');

Route::get('satici-basvurusu', [SellerApplicationController::class, 'create'])
    ->middleware(['auth', 'verified'])
    ->name('seller.application.create');
Route::post('satici-basvurusu', [SellerApplicationController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('seller.application.store');

Route::get('dashboard', AccountDashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified'])
    ->prefix('hesabim')
    ->name('account.')
    ->group(function (): void {
        Route::get('/', AccountDashboardController::class)->name('dashboard');
        Route::get('siparisler', [AccountOrderController::class, 'index'])->name('orders.index');
        Route::get('siparisler/{order:order_number}', [AccountOrderController::class, 'show'])->name('orders.show');
        Route::patch('alt-siparisler/{subOrder}/iptal', AccountSubOrderCancelController::class)
            ->name('sub-orders.cancel');
        Route::post('siparis-kalemleri/{orderItem}/iade', [AccountOrderReturnController::class, 'store'])
            ->name('returns.store');
        Route::get('bildirimler', [AccountNotificationController::class, 'index'])->name('notifications.index');
        Route::patch('bildirimler/{notificationId}/okundu', [AccountNotificationController::class, 'markAsRead'])
            ->name('notifications.read');
        Route::post('bildirimler/tumunu-oku', [AccountNotificationController::class, 'markAllAsRead'])
            ->name('notifications.read-all');
        Route::get('favoriler', AccountFavoritePageController::class)->name('favorites.index');
        Route::get('adresler', [AccountAddressController::class, 'index'])->name('addresses.index');
        Route::post('adresler', [AccountAddressController::class, 'store'])->name('addresses.store');
        Route::put('adresler/{address}', [AccountAddressController::class, 'update'])->name('addresses.update');
        Route::patch('adresler/{address}/varsayilan', [AccountAddressController::class, 'setDefault'])
            ->name('addresses.default');
        Route::delete('adresler/{address}', [AccountAddressController::class, 'destroy'])->name('addresses.destroy');
    });

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('users', [AdminUserController::class, 'index'])
            ->name('users.index');

        Route::get('sellers', [AdminSellerController::class, 'index'])
            ->name('sellers.index');

        Route::resource('categories', CategoryController::class)
            ->except(['show']);

        Route::resource('brands', AdminBrandController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::get('products', [AdminProductController::class, 'index'])
            ->name('products.index');
        Route::patch('products/{product}/status', [AdminProductController::class, 'updateStatus'])
            ->name('products.status');

        Route::get('orders', [AdminOrderController::class, 'index'])
            ->name('orders.index');
        Route::get('orders/export', [AdminOrderController::class, 'export'])
            ->name('orders.export');
        Route::post('reports/queue', [AdminDashboardController::class, 'queueReport'])
            ->name('reports.queue');

        Route::get('orders/{order:order_number}', [AdminOrderController::class, 'show'])
            ->name('orders.show');

        Route::resource('coupons', AdminCouponController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::resource('banners', AdminBannerController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::get('seller-applications', [AdminSellerApplicationController::class, 'index'])
            ->name('seller-applications.index');
        Route::patch('seller-applications/{seller}/approve', [AdminSellerApplicationController::class, 'approve'])
            ->name('seller-applications.approve');
        Route::patch('seller-applications/{seller}/reject', [AdminSellerApplicationController::class, 'reject'])
            ->name('seller-applications.reject');

        Route::get('reviews', [AdminReviewModerationController::class, 'index'])
            ->name('reviews.index');
        Route::patch('reviews/{review}/approve', [AdminReviewModerationController::class, 'approve'])
            ->name('reviews.approve');
        Route::delete('reviews/{review}', [AdminReviewModerationController::class, 'destroy'])
            ->name('reviews.destroy');
    });

Route::get('satici', SellerDashboardController::class)
    ->middleware(['auth', 'verified', 'role:seller', 'approved.seller'])
    ->name('seller.dashboard');

Route::middleware(['auth', 'verified', 'role:seller', 'approved.seller'])
    ->prefix('satici')
    ->name('seller.')
    ->group(function (): void {
        Route::get('siparisler', [SellerSubOrderController::class, 'index'])
            ->name('orders.index');
        Route::patch('siparisler/{subOrder}/durum', [SellerSubOrderController::class, 'updateStatus'])
            ->name('orders.status');
        Route::get('siparisler/{subOrder}/fatura', SellerSubOrderInvoiceController::class)
            ->name('orders.invoice');

        Route::get('sorular', [SellerQuestionController::class, 'index'])
            ->name('questions.index');
        Route::patch('sorular/{productQuestion}/cevapla', [SellerQuestionController::class, 'answer'])
            ->name('questions.answer');

        Route::get('iadeler', [SellerReturnRequestController::class, 'index'])
            ->name('returns.index');
        Route::patch('iadeler/{orderReturn}', [SellerReturnRequestController::class, 'decide'])
            ->name('returns.decide');

        Route::patch('urunler/{product}/durum', [SellerProductController::class, 'updateStatus'])
            ->name('products.status');
        Route::resource('urunler', SellerProductController::class)
            ->parameters(['urunler' => 'product'])
            ->except(['show'])
            ->names('products');
    });

Route::post('dil/{locale}', LocaleController::class)->name('locale.switch');

Route::middleware('auth')->group(function (): void {
    Route::post('urun/{slug}/sorular', [ProductQuestionController::class, 'store'])
        ->middleware('verified')
        ->name('products.questions.store');
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
