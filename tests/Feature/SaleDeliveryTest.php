<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SaleDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_keeps_the_selected_delivery_address(): void
    {
        $company = Company::create(['name' => 'FreshMarket', 'is_active' => true]);
        $user = User::factory()->create(['company_id' => $company->id]);
        $customer = Customer::create([
            'company_id' => $company->id,
            'name' => 'Cliente con despacho',
            'address' => 'Av. Mercado 2450, Santiago',
            'is_active' => true,
        ]);

        $sale = Sale::create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'sale_number' => 'TEST-DESPACHO-1',
            'document_type' => 'boleta',
            'serie' => 'B001',
            'correlative' => '1',
            'sale_date' => today(),
            'subtotal' => 10000,
            'tax_rate' => 19,
            'tax_amount' => 1900,
            'total' => 11900,
            'paid_amount' => 11900,
            'balance' => 0,
            'payment_status' => 'paid',
            'requires_delivery' => true,
            'delivery_address' => 'Los Alerces 123, Ñuñoa',
            'delivery_latitude' => -33.4569400,
            'delivery_longitude' => -70.6482700,
            'delivery_time' => '18:30',
            'status' => 'confirmed',
        ]);

        $this->assertTrue($sale->fresh()->requires_delivery);
        $this->assertSame('Los Alerces 123, Ñuñoa', $sale->fresh()->delivery_address);
        $this->assertSame('18:30', substr($sale->fresh()->delivery_time, 0, 5));
    }

    public function test_new_customer_can_be_created_without_an_address(): void
    {
        $company = Company::create(['name' => 'FreshMarket', 'is_active' => true]);
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->post(route('customers.store'), [
                'name' => 'Cliente sin dirección',
                'type' => 'persona',
                'document_type' => 'RUT',
                'document_number' => '11.111.111-1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customers', [
            'company_id' => $company->id,
            'name' => 'Cliente sin dirección',
            'address' => null,
        ]);
    }

    public function test_cashier_can_apply_a_fixed_discount_to_a_product(): void
    {
        // Una configuración incompleta de permisos no debe impedir registrar ventas.
        DB::table('permissions')->where('name', 'sales.view')->delete();

        $company = Company::create(['name' => 'FreshMarket', 'is_active' => true]);
        $user = User::factory()->create(['company_id' => $company->id]);
        $courier = User::factory()->create([
            'company_id' => $company->id,
            'is_active' => true,
        ]);
        $courier->assignRole('Repartidor');
        $customer = Customer::create([
            'company_id' => $company->id,
            'name' => 'Cliente Test',
            'is_active' => true,
        ]);
        $warehouse = Warehouse::create([
            'company_id' => $company->id,
            'manager_id' => $user->id,
            'name' => 'Bodega Test',
            'code' => 'BOD-TEST',
            'is_active' => true,
        ]);
        $product = Product::create([
            'company_id' => $company->id,
            'name' => 'Papa cosecha',
            'slug' => 'papa-cosecha-test',
            'sku' => 'PAPA-TEST',
            'cost_price' => 500,
            'sale_price' => 1000,
            'total_stock' => 100,
            'unit' => 'kg',
            'is_active' => true,
            'track_stock' => true,
        ]);
        ProductStock::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 100,
            'reserved' => 0,
        ]);

        $response = $this->actingAs($user)
            ->post(route('sales.store'), [
                'customer_id' => $customer->id,
                'document_type' => 'boleta',
                'sale_date' => today()->toDateString(),
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'unit_price' => 1000,
                    'discount_amount' => 200,
                ]],
                'discount_amount' => 0,
                'tax_rate' => 19,
                'payment_method' => 'efectivo',
                'payment_amount' => 2142,
                'requires_delivery' => true,
                'delivery_address' => 'Av. Mercado 123, Santiago',
                'delivery_latitude' => -33.4489000,
                'delivery_longitude' => -70.6693000,
                'delivery_time' => '16:45',
            ]);

        $response->assertSessionHasNoErrors();
        $this->assertNull($response->getSession()->get('error'));

        $sale = Sale::latest('id')->firstOrFail();
        $item = SaleItem::where('sale_id', $sale->id)->firstOrFail();

        $this->assertSame('19.00', $sale->tax_rate);
        $this->assertSame('1800.00', $item->subtotal);
        $this->assertSame('200.00', $item->discount_amount);
        $this->assertSame('2142.00', $sale->total);
        $this->assertSame('paid', $sale->payment_status);
        $this->assertTrue($sale->requires_delivery);
        $this->assertSame('16:45', substr($sale->delivery_time, 0, 5));
        $this->assertSame('-33.4489000', $sale->delivery_latitude);
        $this->assertSame('-70.6693000', $sale->delivery_longitude);
        $this->assertDatabaseHas('product_stock', [
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 98,
        ]);
        $this->assertSame(
            1,
            $courier->notifications()->where('data->type', 'new_delivery')->count()
        );
    }
}
