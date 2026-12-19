<?php

namespace Tests\Feature;

use App\Http\Middleware\ResolveTabSessionMiddleware;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MultiTabSessionIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_tab_starts_as_guest_and_can_hold_different_role_simultaneously(): void
    {
        $customer = $this->createUserWithRole('customer', 'tab-musteri@example.test');
        $sellerUser = $this->createUserWithRole('seller', 'tab-satici@example.test');
        Seller::query()->create([
            'user_id' => $sellerUser->id,
            'store_name' => 'Sekme Mağazası',
            'slug' => 'sekme-magazasi',
            'tax_number' => '1234567890',
            'iban' => 'TR120006200000000000000001',
            'status' => Seller::STATUS_APPROVED,
        ]);
        $admin = $this->createUserWithRole('admin', 'tab-admin@example.test');

        $tabCustomer = 'tab_customer_1111';
        $tabSeller = 'tab_seller_2222';
        $tabAdmin = 'tab_admin_3333';

        // 1) Sekme 1 müşteri olarak giriş yapar
        $this->withHeader(ResolveTabSessionMiddleware::HEADER_NAME, $tabCustomer)
            ->post('/login', [
                'email' => $customer->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('dashboard', absolute: false));

        // 2) Yeni açılan Sekme 2 (henüz giriş yapmamış) siteyi MİSAFİR modunda görür
        $this->withHeader(ResolveTabSessionMiddleware::HEADER_NAME, $tabSeller)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('auth.user', null));

        // 3) Sekme 2 satıcı olarak giriş yapar
        $this->withHeader(ResolveTabSessionMiddleware::HEADER_NAME, $tabSeller)
            ->post('/login', [
                'email' => $sellerUser->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('dashboard', absolute: false));

        // 4) Sekme 3 admin olarak giriş yapar
        $this->withHeader(ResolveTabSessionMiddleware::HEADER_NAME, $tabAdmin)
            ->post('/login', [
                'email' => $admin->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('dashboard', absolute: false));

        // 5) Üç sekme de AYNI ANDA kendi rollerinde 403 almadan çalışır
        $this->withHeader(ResolveTabSessionMiddleware::HEADER_NAME, $tabCustomer)
            ->get('/hesabim/siparisler')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('auth.user.email', $customer->email));

        $this->withHeader(ResolveTabSessionMiddleware::HEADER_NAME, $tabSeller)
            ->get('/satici')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('auth.user.email', $sellerUser->email));

        foreach (['/admin', '/admin/categories', '/admin/orders', '/admin/sellers', '/admin/brands', '/admin/products'] as $adminPath) {
            $this->withHeader(ResolveTabSessionMiddleware::HEADER_NAME, $tabAdmin)
                ->get($adminPath)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->where('auth.user.email', $admin->email));
        }

        // 6) Sekme 2 çıkış yaptığında Sekme 1 ve Sekme 3 oturumunu kaybetmez
        $this->withHeader(ResolveTabSessionMiddleware::HEADER_NAME, $tabSeller)
            ->post('/logout')
            ->assertRedirect(route('home'));

        $this->withHeader(ResolveTabSessionMiddleware::HEADER_NAME, $tabSeller)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('auth.user', null));

        $this->withHeader(ResolveTabSessionMiddleware::HEADER_NAME, $tabCustomer)
            ->get('/hesabim/siparisler')
            ->assertOk();

        $this->withHeader(ResolveTabSessionMiddleware::HEADER_NAME, $tabAdmin)
            ->get('/admin/categories')
            ->assertOk();
    }

    private function createUserWithRole(string $role, string $email): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'email_verified_at' => now(),
        ]);
        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }
}
