<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**`n     * Ejecutar las migraciones.`n     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('sale_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // quien registra el pago
            $table->string('payment_number')->unique();
            $table->date('payment_date');
            $table->enum('payment_method', ['efectivo', 'tarjeta', 'transferencia', 'cheque', 'otro'])->default('efectivo');
            $table->decimal('amount', 12, 2);
            $table->string('reference')->nullable(); // número de operación, cheque, etc.
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**`n     * Revertir las migraciones.`n     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
