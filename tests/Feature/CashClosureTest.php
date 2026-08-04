<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\DailyCashClosure;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CashClosureTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_close_the_day_with_commission_and_cash_difference(): void
    {
        [$cashier] = $this->createCashierWithSales();

        $response = $this
            ->actingAs($cashier)
            ->post(route('cash-closures.store'), [
                'closure_date' => today()->toDateString(),
                'counted_cash' => 12000,
                'notes' => 'Caja revisada.',
            ]);

        $response->assertSessionHasNoErrors();

        $closure = DailyCashClosure::firstOrFail();
        $this->assertSame(2, $closure->sales_count);
        $this->assertSame('35700.00', $closure->total_sales);
        $this->assertSame('21900.00', $closure->collected_amount);
        $this->assertSame('13800.00', $closure->pending_amount);
        $this->assertSame('11900.00', $closure->expected_cash);
        $this->assertSame('12000.00', $closure->counted_cash);
        $this->assertSame('100.00', $closure->cash_difference);
        $this->assertSame('219.00', $closure->commission_amount);
        $this->assertCount(2, $closure->sales_snapshot);
    }

    public function test_closure_can_be_previewed_and_exported_in_all_formats(): void
    {
        [$cashier] = $this->createCashierWithSales();

        $this->actingAs($cashier)->post(route('cash-closures.store'), [
            'closure_date' => today()->toDateString(),
            'counted_cash' => 11900,
        ])->assertSessionHasNoErrors();

        $closure = DailyCashClosure::firstOrFail();

        $this->actingAs($cashier)
            ->get(route('cash-closures.pdf', $closure))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($cashier)
            ->get(route('cash-closures.ticket', $closure))
            ->assertOk()
            ->assertSee($closure->closure_number);

        $this->actingAs($cashier)
            ->get(route('cash-closures.excel', $closure))
            ->assertOk()
            ->assertDownload("cierre_{$closure->closure_number}.csv");
    }

    public function test_cashier_cannot_access_another_cashiers_closure(): void
    {
        [$cashier, $company] = $this->createCashierWithSales();
        $otherCashier = User::factory()->create(['company_id' => $company->id]);
        $otherCashier->assignRole('Cajera');

        $this->actingAs($cashier)->post(route('cash-closures.store'), [
            'closure_date' => today()->toDateString(),
            'counted_cash' => 11900,
        ]);

        $closure = DailyCashClosure::firstOrFail();

        $this->actingAs($otherCashier)
            ->get(route('cash-closures.pdf', $closure))
            ->assertForbidden();
    }

    public function test_cashier_selector_only_lists_active_users_with_cashier_role(): void
    {
        $company = Company::create(['name' => 'FreshMarket', 'is_active' => true]);
        $manager = User::factory()->create(['company_id' => $company->id, 'name' => 'Gerente']);
        $manager->assignRole('Super Admin');
        $manager->givePermissionTo(Permission::firstOrCreate(['name' => 'users.view', 'guard_name' => 'web']));
        $cashier = User::factory()->create(['company_id' => $company->id, 'name' => 'Lena']);
        $cashier->assignRole('Cajera');
        $accountant = User::factory()->create(['company_id' => $company->id, 'name' => 'Contadora']);
        $accountant->assignRole('Contador');
        $courier = User::factory()->create(['company_id' => $company->id, 'name' => 'Repartidor']);
        $courier->assignRole('Repartidor');

        $this->actingAs($manager)
            ->get(route('cash-closures.index', ['user_id' => $accountant->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('cashier.id', $cashier->id)
                ->where('cashier.name', 'Lena')
                ->has('cashiers', 1)
                ->where('cashiers.0.id', $cashier->id)
                ->where('cashiers.0.name', 'Lena')
                ->where('cashiers.0.role_label', 'Cajera'));
    }

    public function test_manager_sees_an_empty_state_when_company_has_no_cashiers(): void
    {
        $company = Company::create(['name' => 'FreshMarket', 'is_active' => true]);
        $manager = User::factory()->create(['company_id' => $company->id]);
        $manager->assignRole('Super Admin');
        $manager->givePermissionTo(Permission::firstOrCreate(['name' => 'users.view', 'guard_name' => 'web']));

        $this->actingAs($manager)
            ->get(route('cash-closures.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('cashier', null)
                ->has('cashiers', 0)
                ->where('filters.user_id', null));
    }

    private function createCashierWithSales(): array
    {
        $company = Company::query()->create([
            'name' => 'FreshMarket Test',
            'email' => 'test@freshmarket.cl',
            'is_active' => true,
        ]);

        CompanySetting::query()->create([
            'company_id' => $company->id,
            'business_name' => 'FreshMarket Test',
            'ruc' => '76.000.000-0',
            'cashier_commission_rate' => 1,
        ]);

        $cashier = User::factory()->create(['company_id' => $company->id]);
        $cashier->assignRole('Cajera');

        $customer = Customer::query()->create([
            'company_id' => $company->id,
            'name' => 'Cliente Test',
            'document_type' => 'RUT',
            'document_number' => '11.111.111-1',
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'company_id' => $company->id,
            'name' => 'Manzana',
            'slug' => 'manzana-test',
            'sku' => 'MAN-TEST',
            'cost_price' => 500,
            'sale_price' => 1000,
            'unit' => 'kg',
            'is_active' => true,
            'track_stock' => true,
        ]);

        $sales = [
            [
                'number' => 'TEST-VTA-1',
                'subtotal' => 10000,
                'tax' => 1900,
                'total' => 11900,
                'paid' => 11900,
                'balance' => 0,
                'status' => 'paid',
                'method' => 'efectivo',
            ],
            [
                'number' => 'TEST-VTA-2',
                'subtotal' => 20000,
                'tax' => 3800,
                'total' => 23800,
                'paid' => 10000,
                'balance' => 13800,
                'status' => 'partial',
                'method' => 'tarjeta',
            ],
        ];

        foreach ($sales as $index => $data) {
            $sale = Sale::query()->create([
                'company_id' => $company->id,
                'customer_id' => $customer->id,
                'user_id' => $cashier->id,
                'sale_number' => $data['number'],
                'document_type' => 'boleta',
                'serie' => 'B001',
                'correlative' => (string) ($index + 1),
                'sale_date' => today(),
                'payment_status' => $data['status'],
                'subtotal' => $data['subtotal'],
                'tax_rate' => 19,
                'tax_amount' => $data['tax'],
                'total' => $data['total'],
                'paid_amount' => $data['paid'],
                'balance' => $data['balance'],
                'status' => 'confirmed',
            ]);

            SaleItem::query()->create([
                'sale_id' => $sale->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_sku' => $product->sku,
                'quantity' => $index + 1,
                'unit_price' => 1000,
                'subtotal' => $data['subtotal'],
                'tax_amount' => $data['tax'],
                'total' => $data['total'],
            ]);

            Payment::query()->create([
                'company_id' => $company->id,
                'sale_id' => $sale->id,
                'user_id' => $cashier->id,
                'payment_number' => "TEST-PAY-{$index}",
                'payment_date' => today(),
                'payment_method' => $data['method'],
                'amount' => $data['paid'],
            ]);
        }

        return [$cashier, $company];
    }
}
