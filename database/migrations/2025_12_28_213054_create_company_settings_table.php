<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**`n     * Ejecutar las migraciones.`n     */
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            
            // Datos de la empresa
            $table->string('logo')->nullable();
            $table->string('business_name');
            $table->string('ruc', 20);
            $table->string('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            
            // Configuración de impuestos
            $table->decimal('tax_rate', 5, 2)->default(19.00); // IVA 19%
            $table->boolean('tax_included')->default(false); // Precios incluyen impuesto
            
            // Series y numeración
            $table->string('invoice_series', 10)->default('F001'); // Serie de facturas
            $table->integer('invoice_number')->default(1); // Número de factura
            $table->string('ticket_series', 10)->default('B001'); // Serie de boletas
            $table->integer('ticket_number')->default(1); // Número de boleta
            $table->string('quotation_series', 10)->default('C001'); // Serie de cotizaciones
            $table->integer('quotation_number')->default(1); // Número de cotización
            $table->string('purchase_series', 10)->default('OC'); // Serie de orden de compra
            $table->integer('purchase_number')->default(1); // Número de orden de compra
            
            // Configuración de moneda
            $table->string('default_currency', 3)->default('CLP'); // CLP, USD, EUR
            $table->decimal('exchange_rate', 10, 4)->default(1.0000); // Tipo de cambio
            
            // Métodos de pago predeterminados
            $table->json('payment_methods')->nullable(); // ["efectivo", "transferencia", "tarjeta"]
            
            // Configuraciones adicionales
            $table->boolean('low_stock_alert')->default(true);
            $table->integer('low_stock_threshold')->default(10);
            $table->boolean('allow_negative_stock')->default(false);
            $table->boolean('multi_warehouse')->default(true);
            
            // Backup
            $table->timestamp('last_backup_at')->nullable();
            $table->string('backup_frequency')->default('weekly'); // daily, weekly, monthly
            
            $table->timestamps();
            
            // Índices
            $table->index('company_id');
        });
    }

    /**`n     * Revertir las migraciones.`n     */
    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
