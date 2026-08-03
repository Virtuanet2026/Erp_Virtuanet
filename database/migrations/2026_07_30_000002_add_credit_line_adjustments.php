<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->decimal('credit_adjustment_balance', 12, 2)
                ->default(0)
                ->after('credit_days');
            $table->date('credit_due_date')
                ->nullable()
                ->after('credit_adjustment_balance');
        });

        Schema::create('credit_line_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 30);
            $table->decimal('adjustment_amount', 12, 2)->default(0);
            $table->decimal('previous_used_amount', 12, 2)->default(0);
            $table->decimal('new_used_amount', 12, 2)->default(0);
            $table->decimal('credit_limit', 12, 2);
            $table->date('due_date')->nullable();
            $table->string('description');
            $table->timestamps();

            $table->index(['company_id', 'customer_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_line_changes');

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['credit_adjustment_balance', 'credit_due_date']);
        });
    }
};
