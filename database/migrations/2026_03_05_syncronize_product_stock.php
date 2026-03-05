<?php

namespace Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Sincroniza los valores de total_stock en la tabla products
     * con la suma correcta de product_stocks (stock por bodega).
     */
    public function up(): void
    {
        // Actualizar todos los productos con la suma correcta de sus bodegas
        DB::statement('
            UPDATE products p
            SET p.total_stock = (
                SELECT COALESCE(SUM(ps.quantity), 0)
                FROM product_stock ps
                WHERE ps.product_id = p.id
            )
        ');

        DB::table('products')
            ->where('total_stock', '<', 0)
            ->update(['total_stock' => 0]);
    }

    /**
     * Revierte la sincronización (no es posible sin datos anteriores, 
     * pero dejamos esta nota para auditoría).
     */
    public function down(): void
    {
        // No podemos revertir sin guardar los valores anteriores
        // Esta migración es de reparación de integridad de datos
        $this->command->warn('Se ha sincronizado total_stock. No se puede revertir sin datos anteriores.');
    }
};
