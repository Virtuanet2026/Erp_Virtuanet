<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_cash_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('closed_by')->constrained('users')->cascadeOnDelete();
            $table->string('closure_number')->unique();
            $table->date('closure_date');
            $table->timestamp('closed_at');
            $table->unsignedInteger('sales_count')->default(0);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('total_sales', 14, 2)->default(0);
            $table->decimal('collected_amount', 14, 2)->default(0);
            $table->decimal('pending_amount', 14, 2)->default(0);
            $table->json('payment_breakdown');
            $table->decimal('expected_cash', 14, 2)->default(0);
            $table->decimal('counted_cash', 14, 2)->default(0);
            $table->decimal('cash_difference', 14, 2)->default(0);
            $table->decimal('commission_rate', 5, 2)->default(1);
            $table->decimal('commission_amount', 14, 2)->default(0);
            $table->json('sales_snapshot');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'user_id', 'closure_date'], 'daily_cash_closure_unique');
            $table->index(['company_id', 'closure_date']);
        });

        Schema::table('company_settings', function (Blueprint $table) {
            $table->decimal('cashier_commission_rate', 5, 2)
                ->default(1)
                ->after('payment_methods');
        });

        foreach (['cash_closures.view', 'cash_closures.create', 'cash_closures.export'] as $permission) {
            Permission::findOrCreate($permission);
        }

        $roles = [
            'Super Admin' => ['cash_closures.view', 'cash_closures.create', 'cash_closures.export'],
            'Gerente' => ['cash_closures.view', 'cash_closures.export'],
            'Vendedor' => ['cash_closures.view', 'cash_closures.create', 'cash_closures.export'],
            'Cajera' => ['cash_closures.view', 'cash_closures.create', 'cash_closures.export'],
            'Contador' => ['cash_closures.view', 'cash_closures.export'],
        ];

        foreach ($roles as $name => $permissions) {
            Role::findOrCreate($name)->givePermissionTo($permissions);
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn('cashier_commission_rate');
        });

        Schema::dropIfExists('daily_cash_closures');
    }
};
