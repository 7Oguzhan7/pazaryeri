<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AddressBookTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_province_district_address_and_manage_default(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer)
            ->post(route('account.addresses.store'), [
                'title' => 'Ev Adresim',
                'city' => 'İstanbul',
                'district' => 'Kadıköy',
                'full_address' => 'Caferağa Mah. Moda Cad. No:15 Daire:3',
                'is_default' => false,
            ])
            ->assertRedirect(route('account.addresses.index'));

        $first = Address::query()->where('user_id', $customer->id)->firstOrFail();
        // İlk eklenen adres otomatik varsayılan olur
        $this->assertTrue($first->is_default);

        $this->actingAs($customer)
            ->post(route('account.addresses.store'), [
                'title' => 'Ofis Adresim',
                'city' => 'Ankara',
                'district' => 'Çankaya',
                'full_address' => 'Kızılay Atatürk Bulvarı No:42 Kat:5',
                'is_default' => true,
            ])
            ->assertRedirect(route('account.addresses.index'));

        $second = Address::query()->where('title', 'Ofis Adresim')->firstOrFail();
        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($second->is_default);

        $this->actingAs($customer)
            ->patch(route('account.addresses.default', $first))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertTrue($first->fresh()->is_default);
        $this->assertFalse($second->fresh()->is_default);

        $this->actingAs($customer)
            ->get(route('account.addresses.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Addresses')
                ->has('addresses', 2));
    }

    public function test_address_rejects_district_that_does_not_belong_to_selected_city(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer)
            ->from(route('account.addresses.index'))
            ->post(route('account.addresses.store'), [
                'title' => 'Hatalı Adres',
                'city' => 'İstanbul',
                'district' => 'Çankaya',
                'full_address' => 'Geçersiz il ve ilçe eşleşmesi adresi',
            ])
            ->assertRedirect(route('account.addresses.index'))
            ->assertSessionHasErrors('district');

        $this->assertDatabaseCount('addresses', 0);
    }

    public function test_customer_cannot_modify_or_delete_another_users_address(): void
    {
        $owner = $this->createCustomer('owner@example.test');
        $other = $this->createCustomer('other@example.test');

        $address = Address::query()->create([
            'user_id' => $owner->id,
            'title' => 'Ev',
            'city' => 'İzmir',
            'district' => 'Karşıyaka',
            'full_address' => 'Bostanlı Mah. Cemal Gürsel Cad. No:8',
            'is_default' => true,
        ]);

        $this->actingAs($other)
            ->put(route('account.addresses.update', $address), [
                'title' => 'Yetkisiz',
                'city' => 'İzmir',
                'district' => 'Bornova',
                'full_address' => 'Yetkisiz adres güncelleme denemesi',
            ])
            ->assertForbidden();

        $this->actingAs($other)
            ->patch(route('account.addresses.default', $address))
            ->assertForbidden();

        $this->actingAs($other)
            ->delete(route('account.addresses.destroy', $address))
            ->assertForbidden();

        $this->assertModelExists($address);
    }

    private function createCustomer(string $email = 'customer@example.test'): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'email_verified_at' => now(),
        ]);
        $user->assignRole(Role::findOrCreate('customer', 'web'));

        return $user;
    }
}
