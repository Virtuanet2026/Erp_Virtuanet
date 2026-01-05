<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**`n     * Ejecutar las migraciones.`n     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('category_id')->nullable()->constrained()->onDelete('set null');
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku')->unique();
            $table->string('barcode')->nullable()->unique();
            $table->text('description')->nullable();
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->decimal('sale_price', 12, 2)->default(0);
            $table->decimal('wholesale_price', 12, 2)->nullable();
            $table->integer('min_stock')->default(10);
            $table->integer('max_stock')->nullable();
            $table->enum('unit', ['unidad', 'kg', 'litro', 'metro', 'caja', 'paquete'])->default('unidad');
            $table->boolean('is_active')->default(true);
            $table->boolean('track_stock')->default(true);
            $table->json('images')->nullable(); // Múltiples imágenes
            $table->json('variants')->nullable(); // Tallas, colores, etc.
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['company_id', 'sku']);
            $table->index(['company_id', 'barcode']);
        });
    }

    /**`n     * Revertir las migraciones.`n     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
