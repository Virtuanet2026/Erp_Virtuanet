<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**`n     * Ejecutar las migraciones.`n     */
    public function up(): void
    {
        Schema::create('account_payables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('supplier_id')->constrained()->onDelete('cascade');
            $table->foreignId('purchase_order_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('account_number')->unique(); // número de cuenta por pagar
            $table->string('document_type', 50); // factura, boleta, nota_credito
            $table->string('document_number', 50);
            $table->date('issue_date'); // fecha de emisión
            $table->date('due_date'); // fecha de vencimiento
            $table->decimal('original_amount', 12, 2); // monto original
            $table->decimal('paid_amount', 12, 2)->default(0); // monto pagado
            $table->decimal('balance', 12, 2); // saldo pendiente
            $table->enum('payment_status', ['pending', 'partial', 'paid', 'overdue'])->default('pending');
            $table->text('notes')->nullable();
            $table->enum('status', ['active', 'cancelled'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('account_payable_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_payable_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('payment_number')->unique(); // número de pago
            $table->date('payment_date');
            $table->decimal('amount', 12, 2);
            $table->enum('payment_method', ['efectivo', 'transferencia', 'cheque', 'tarjeta', 'otro']);
            $table->string('reference')->nullable(); // número de operación, cheque, etc.
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**`n     * Revertir las migraciones.`n     */
    public function down(): void
    {
        Schema::dropIfExists('account_payable_payments');
        Schema::dropIfExists('account_payables');
    }
};
