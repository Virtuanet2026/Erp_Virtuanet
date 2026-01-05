<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**`n     * Ejecutar las migraciones.`n     */
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('supplier_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // usuario que registra
            $table->string('expense_number')->unique(); // número de gasto
            $table->string('category'); // servicios, mantenimiento, suministros, etc.
            $table->text('description')->nullable();
            $table->date('expense_date');
            $table->date('due_date')->nullable();
            $table->string('document_type', 50)->nullable(); // factura, boleta, recibo
            $table->string('document_number', 50)->nullable();
            $table->decimal('amount', 12, 2);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->enum('payment_status', ['pending', 'paid', 'partial'])->default('pending');
            $table->enum('payment_method', ['efectivo', 'transferencia', 'cheque', 'tarjeta', 'otro'])->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['active', 'cancelled'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**`n     * Revertir las migraciones.`n     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
