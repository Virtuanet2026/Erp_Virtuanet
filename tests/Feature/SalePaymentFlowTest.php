<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SalePaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $cashier;

    private Customer $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create(['name' => 'FreshMarket', 'is_active' => true]);
        $this->cashier = User::factory()->create([
            'company_id' => $this->company->id,
            'is_active' => true,
        ]);
        $this->cashier->assignRole(Role::firstOrCreate(['name' => 'Cajera', 'guard_name' => 'web']));

        $this->customer = Customer::create([
            'company_id' => $this->company->id,
            'name' => 'Cliente con crédito',
            'credit_limit' => 50000,
            'credit_days' => 30,
            'current_balance' => 0,
            'is_active' => true,
        ]);

        $warehouse = Warehouse::create([
            'company_id' => $this->company->id,
            'manager_id' => $this->cashier->id,
            'name' => 'Bodega Principal',
            'code' => 'BOD-CAJA',
            'is_active' => true,
        ]);
        $this->product = Product::create([
            'company_id' => $this->company->id,
            'name' => 'Producto de caja',
            'slug' => 'producto-caja',
            'sku' => 'CAJA-001',
            'cost_price' => 5000,
            'sale_price' => 10000,
            'total_stock' => 20,
            'unit' => 'unidad',
            'is_active' => true,
            'track_stock' => true,
        ]);
        ProductStock::create([
            'product_id' => $this->product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 20,
            'reserved' => 0,
        ]);
    }

    public function test_cashier_can_take_a_partial_payment_and_leave_the_remainder_on_credit(): void
    {
        $response = $this->actingAs($this->cashier)->post(route('sales.store'), $this->payload([
            'payment_type' => 'partial',
            'payment_method' => 'efectivo',
            'payment_amount' => 4000,
            'due_date' => today()->addDays(30)->toDateString(),
        ]));

        $sale = Sale::latest('id')->firstOrFail();

        $response->assertRedirect(route('sales.show', $sale));
        $response->assertSessionHasNoErrors();
        $this->assertSame('partial', $sale->payment_status);
        $this->assertSame('4000.00', $sale->paid_amount);
        $this->assertSame('7900.00', $sale->balance);
        $this->assertSame(today()->addDays(30)->toDateString(), $sale->due_date->toDateString());
        $this->assertSame('7900.00', $this->customer->fresh()->current_balance);
        $this->assertDatabaseHas('payments', [
            'sale_id' => $sale->id,
            'payment_method' => 'efectivo',
            'amount' => 4000,
        ]);
    }

    public function test_cashier_can_create_a_fully_credit_sale_with_an_automatic_due_date(): void
    {
        $response = $this->actingAs($this->cashier)->post(route('sales.store'), $this->payload([
            'payment_type' => 'credit',
            'payment_method' => null,
            'payment_amount' => 0,
            'due_date' => null,
        ]));

        $sale = Sale::latest('id')->firstOrFail();

        $response->assertSessionHasNoErrors();
        $this->assertSame('pending', $sale->payment_status);
        $this->assertSame('0.00', $sale->paid_amount);
        $this->assertSame('11900.00', $sale->balance);
        $this->assertSame(today()->addDays(30)->toDateString(), $sale->due_date->toDateString());
        $this->assertSame('11900.00', $this->customer->fresh()->current_balance);
        $this->assertSame(0, Payment::count());
    }

    public function test_sale_is_rejected_when_credit_balance_exceeds_customer_available_limit(): void
    {
        $this->customer->update(['credit_limit' => 5000]);

        $response = $this->actingAs($this->cashier)->from(route('sales.create'))->post(
            route('sales.store'),
            $this->payload([
                'payment_type' => 'credit',
                'payment_method' => null,
                'payment_amount' => 0,
            ]),
        );

        $response->assertRedirect(route('sales.create'));
        $response->assertSessionHasErrors('payment_amount');
        $this->assertSame(0, Sale::count());
        $this->assertSame(20, (int) ProductStock::where('product_id', $this->product->id)->value('quantity'));
    }

    public function test_sale_does_not_apply_tax_when_the_field_arrives_empty(): void
    {
        $response = $this->actingAs($this->cashier)->post(route('sales.store'), $this->payload([
            'tax_rate' => null,
            'payment_amount' => 10000,
        ]));

        $sale = Sale::latest('id')->firstOrFail();

        $response->assertSessionHasNoErrors();
        $this->assertSame('0.00', $sale->tax_rate);
        $this->assertSame('10000.00', $sale->total);
    }

    public function test_cashier_can_disable_tax_when_product_prices_already_include_it(): void
    {
        $response = $this->actingAs($this->cashier)->post(route('sales.store'), $this->payload([
            'apply_tax' => false,
            'tax_rate' => 19,
            'payment_amount' => 10000,
        ]));

        $sale = Sale::latest('id')->firstOrFail();

        $response->assertSessionHasNoErrors();
        $this->assertSame('0.00', $sale->tax_rate);
        $this->assertSame('0.00', $sale->tax_amount);
        $this->assertSame('10000.00', $sale->total);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $this->customer->id,
            'document_type' => 'boleta',
            'sale_date' => today()->toDateString(),
            'due_date' => null,
            'items' => [[
                'product_id' => $this->product->id,
                'quantity' => 1,
                'unit_price' => 10000,
                'discount_percentage' => 0,
                'discount_amount' => 0,
            ]],
            'discount_amount' => 0,
            'apply_tax' => true,
            'tax_rate' => 19,
            'payment_type' => 'full',
            'payment_method' => 'efectivo',
            'payment_amount' => 11900,
            'payment_reference' => null,
            'requires_delivery' => false,
        ], $overrides);
    }
}
