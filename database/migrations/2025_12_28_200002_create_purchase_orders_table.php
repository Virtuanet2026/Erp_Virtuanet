<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**`n     * Ejecutar las migraciones.`n     */
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('supplier_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // usuario que crea
            $table->foreignId('warehouse_id')->constrained()->onDelete('cascade'); // almacén destino
            $table->string('purchase_number')->unique(); // número de orden
            $table->enum('document_type', ['orden_compra', 'factura', 'boleta', 'nota_credito'])->default('orden_compra');
            $table->string('serie', 10); // serie del documento
            $table->string('correlative', 10); // correlativo
            $table->date('purchase_date');
            $table->date('expected_delivery_date')->nullable(); // fecha esperada de entrega
            $table->date('delivery_date')->nullable(); // fecha real de entrega
            $table->enum('payment_status', ['pending', 'partial', 'paid'])->default('pending');
            $table->enum('payment_terms', ['contado', 'credito_7', 'credito_15', 'credito_30', 'credito_60', 'credito_90'])->default('contado');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(18); // IGV 18% por defecto
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->enum('status', ['draft', 'pending', 'confirmed', 'received', 'cancelled'])->default('draft');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**`n     * Revertir las migraciones.`n     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
    }
};
