<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use App\Notifications\NewDeliveryNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourierApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_courier_can_login_claim_and_complete_a_delivery(): void
    {
        $company = Company::create(['name' => 'FreshMarket', 'is_active' => true]);
        $courier = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'repartidor@freshmarket.cl',
            'password' => 'password',
            'is_active' => true,
        ]);
        $courier->assignRole('Repartidor');

        $customer = Customer::create([
            'company_id' => $company->id,
            'name' => 'Cliente despacho',
            'phone' => '+56912345678',
            'is_active' => true,
        ]);

        $sale = $this->delivery($company, $courier, $customer);
        $courier->notify(new NewDeliveryNotification($sale));

        $login = $this->postJson('/api/v1/courier/login', [
            'email' => $courier->email,
            'password' => 'password',
            'device_name' => 'Samsung de prueba',
        ]);

        $login->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', $courier->email);

        $headers = ['Authorization' => 'Bearer '.$login->json('access_token')];

        $this->getJson('/api/v1/courier/deliveries', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.id', $sale->id)
            ->assertJsonPath('data.0.delivery_status', 'pending')
            ->assertJsonPath('data.0.delivery_latitude', -33.4489)
            ->assertJsonPath('data.0.delivery_longitude', -70.6693);

        $this->getJson('/api/v1/courier/notifications', $headers)
            ->assertOk()
            ->assertJsonPath('notifications.0.type', 'new_delivery')
            ->assertJsonPath('notifications.0.data.sale_id', $sale->id);

        $this->postJson("/api/v1/courier/deliveries/{$sale->id}/claim", [], $headers)
            ->assertOk()
            ->assertJsonPath('data.delivery_status', 'assigned')
            ->assertJsonPath('data.assigned_courier.id', $courier->id);

        $this->patchJson("/api/v1/courier/deliveries/{$sale->id}/status", [
            'status' => 'out_for_delivery',
        ], $headers)->assertOk()->assertJsonPath('data.delivery_status', 'out_for_delivery');

        $this->patchJson("/api/v1/courier/deliveries/{$sale->id}/status", [
            'status' => 'delivered',
            'notes' => 'Entregado al cliente.',
        ], $headers)->assertOk()
            ->assertJsonPath('data.delivery_status', 'delivered')
            ->assertJsonPath('data.delivery_notes', 'Entregado al cliente.');

        $this->assertNotNull($sale->fresh()->delivered_at);
    }

    public function test_non_courier_cannot_open_a_mobile_session(): void
    {
        $company = Company::create(['name' => 'FreshMarket', 'is_active' => true]);
        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'vendedor@freshmarket.cl',
            'password' => 'password',
            'is_active' => true,
        ]);
        $user->assignRole('Vendedor');

        $this->postJson('/api/v1/courier/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'Android',
        ])->assertForbidden();
    }

    private function delivery(Company $company, User $seller, Customer $customer): Sale
    {
        return Sale::create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'user_id' => $seller->id,
            'sale_number' => 'B001-00000100',
            'document_type' => 'boleta',
            'serie' => 'B001',
            'correlative' => '100',
            'sale_date' => today(),
            'payment_status' => 'paid',
            'subtotal' => 10000,
            'tax_rate' => 19,
            'tax_amount' => 1900,
            'total' => 11900,
            'paid_amount' => 11900,
            'balance' => 0,
            'requires_delivery' => true,
            'delivery_address' => 'Av. Mercado 123, Santiago',
            'delivery_latitude' => -33.4489000,
            'delivery_longitude' => -70.6693000,
            'delivery_time' => '18:30',
            'delivery_status' => 'pending',
            'status' => 'confirmed',
        ]);
    }
}
