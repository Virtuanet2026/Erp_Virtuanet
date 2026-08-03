<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CreditLineChange;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CreditLineTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_see_credit_lines_and_real_sale_balances(): void
    {
        [$user, $company] = $this->authorizedUser();
        $customer = $this->customer($company, [
            'credit_limit' => 500000,
            'credit_days' => 30,
        ]);

        $sale = Sale::query()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'sale_number' => 'TEST-CREDIT-1',
            'document_type' => 'factura',
            'serie' => 'F001',
            'correlative' => '1',
            'sale_date' => today(),
            'due_date' => today()->addDays(30),
            'payment_status' => 'partial',
            'subtotal' => 300000,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'total' => 300000,
            'paid_amount' => 0,
            'balance' => 300000,
            'status' => 'confirmed',
        ]);

        $this->actingAs($user)
            ->get(route('collections.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Collections/Index')
                ->where('stats.total_credit', 500000)
                ->where('stats.used_amount', 300000)
                ->where('stats.available_amount', 200000)
                ->where('creditLines.data.0.status', 'pending')
                ->where('creditLines.data.0.credit_days', 30)
            );

        $this->actingAs($user)
            ->get(route('collections.show', $customer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Collections/Show')
                ->where('customer.id', $customer->id)
                ->where('customer.credit_limit', 500000)
                ->where('customer.used_amount', 300000)
                ->where('customer.available_amount', 200000)
                ->where('purchases.data.0.id', $sale->id)
                ->where('purchases.data.0.total', 300000)
                ->where('purchases.data.0.balance', 300000)
            );
    }

    public function test_authorized_user_can_register_and_update_a_credit_line(): void
    {
        [$user, $company] = $this->authorizedUser();
        $customer = $this->customer($company);

        $this->actingAs($user)
            ->post(route('collections.store'), [
                'customer_id' => $customer->id,
                'credit_limit' => 750000,
                'credit_days' => 45,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'credit_limit' => 750000,
            'credit_days' => 45,
        ]);

        $this->actingAs($user)
            ->put(route('collections.update', $customer), [
                'credit_limit' => 900000,
                'credit_days' => 60,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'credit_limit' => 900000,
            'credit_days' => 60,
        ]);
    }

    public function test_credit_lines_can_be_sorted_and_forms_are_full_pages(): void
    {
        [$user, $company] = $this->authorizedUser();
        $smallerLine = $this->customer($company, [
            'name' => 'Cliente menor',
            'document_number' => '11.111.111-1',
            'credit_limit' => 100000,
        ]);
        $largerLine = $this->customer($company, [
            'name' => 'Cliente mayor',
            'document_number' => '22.222.222-2',
            'credit_limit' => 900000,
        ]);

        $this->actingAs($user)
            ->get(route('collections.index', [
                'sort_by' => 'credit_limit',
                'direction' => 'desc',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Collections/Index')
                ->where('creditLines.data.0.id', $largerLine->id)
                ->where('creditLines.data.1.id', $smallerLine->id)
                ->where('filters.sort_by', 'credit_limit')
                ->where('filters.direction', 'desc')
            );

        $this->actingAs($user)
            ->get(route('collections.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Collections/Form')
                ->where('customer', null)
                ->has('customers', 2)
            );

        $this->actingAs($user)
            ->get(route('collections.edit', $largerLine))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Collections/Form')
                ->where('customer.id', $largerLine->id)
                ->where('customer.credit_limit', 900000)
            );
    }

    public function test_used_amount_adjustments_record_the_authenticated_user_in_history(): void
    {
        [$user, $company] = $this->authorizedUser();
        $customer = $this->customer($company, [
            'credit_limit' => 500000,
            'credit_days' => 30,
        ]);
        $dueDate = today()->addDays(30)->toDateString();

        $this->actingAs($user)
            ->put(route('collections.update', $customer), [
                'credit_limit' => 500000,
                'credit_days' => 30,
                'credit_due_date' => $dueDate,
                'adjustment_type' => 'increase',
                'adjustment_amount' => 100000,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'credit_adjustment_balance' => 100000,
        ]);
        $this->assertSame($dueDate, $customer->fresh()->credit_due_date->toDateString());
        $this->assertDatabaseHas('credit_line_changes', [
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'action' => 'increase',
            'adjustment_amount' => 100000,
            'previous_used_amount' => 0,
            'new_used_amount' => 100000,
            'description' => 'Aumento de monto usado',
        ]);

        $this->actingAs($user)
            ->put(route('collections.update', $customer), [
                'credit_limit' => 500000,
                'credit_days' => 30,
                'credit_due_date' => $dueDate,
                'adjustment_type' => 'decrease',
                'adjustment_amount' => 40000,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'credit_adjustment_balance' => 60000,
        ]);
        $this->assertDatabaseHas('credit_line_changes', [
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'action' => 'decrease',
            'adjustment_amount' => -40000,
            'previous_used_amount' => 100000,
            'new_used_amount' => 60000,
            'description' => 'Disminución de monto usado',
        ]);

        $this->actingAs($user)
            ->get(route('collections.edit', $customer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Collections/Form')
                ->where('customer.used_amount', 60000)
                ->where('customer.credit_due_date', $dueDate)
                ->has('history', 2)
                ->where('history.0.responsible', $user->name)
                ->where('history.0.event', 'Disminución de monto usado')
            );

        $this->assertSame(2, CreditLineChange::query()
            ->where('customer_id', $customer->id)
            ->where('user_id', $user->id)
            ->count());
    }

    public function test_user_cannot_manage_another_company_credit_line(): void
    {
        [$user] = $this->authorizedUser();
        $otherCompany = Company::query()->create([
            'name' => 'Otra empresa',
            'email' => 'otra@example.com',
            'is_active' => true,
        ]);
        $otherCustomer = $this->customer($otherCompany, ['credit_limit' => 100000]);

        $this->actingAs($user)
            ->put(route('collections.update', $otherCustomer), [
                'credit_limit' => 250000,
                'credit_days' => 30,
            ])
            ->assertNotFound();

        $this->actingAs($user)
            ->get(route('collections.show', $otherCustomer))
            ->assertNotFound();
    }

    private function authorizedUser(): array
    {
        $company = Company::query()->create([
            'name' => 'FreshMarket Test',
            'email' => 'fresh@example.com',
            'is_active' => true,
        ]);

        $user = User::factory()->create(['company_id' => $company->id]);
        Permission::findOrCreate('collections.view');
        Permission::findOrCreate('collections.manage');
        $user->givePermissionTo(['collections.view', 'collections.manage']);

        return [$user, $company];
    }

    private function customer(Company $company, array $attributes = []): Customer
    {
        return Customer::query()->create([
            'company_id' => $company->id,
            'name' => 'Catalina SpA',
            'document_type' => 'RUT',
            'document_number' => '76.123.456-7',
            'is_active' => true,
            ...$attributes,
        ]);
    }
}
