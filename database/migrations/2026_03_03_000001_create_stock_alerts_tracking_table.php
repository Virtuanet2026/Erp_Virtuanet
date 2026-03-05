<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar la migración.
     * 
     * Tabla para registrar y controlar alertas de stock predicho
     * enviadas por la IA, evitando duplicados en períodos cortos.
     */
    public function up(): void
    {
        Schema::create('stock_alert_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('company_id')->nullable()->constrained()->onDelete('cascade');
            $table->integer('days_until_stockout');
            $table->integer('suggested_quantity');
            $table->float('confidence_level');
            $table->string('status')->default('sent'); // sent, acknowledged, resolved
            $table->timestamp('sent_at')->useCurrent();
            $table->timestamp('acknowledged_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // Índices para búsqueda rápida
            $table->index(['product_id', 'sent_at']);
            $table->index(['company_id', 'sent_at']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Revertir la migración.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_alert_logs');
    }
};
