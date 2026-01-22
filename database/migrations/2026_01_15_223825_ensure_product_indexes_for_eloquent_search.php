<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
       
        if (Schema::hasTable('products')) {

            $indexes = collect(DB::select('SHOW INDEX FROM products'))
                ->pluck('Key_name')
                ->unique()
                ->toArray();

            Schema::table('products', function (Blueprint $table) use ($indexes) {

                if (!in_array('products_company_id_index', $indexes)) {
                    $table->index('company_id');
                }

                if (!in_array('products_category_id_index', $indexes)) {
                    $table->index('category_id');
                }

                if (!in_array('products_is_active_index', $indexes)) {
                    $table->index('is_active');
                }

                if (!in_array('products_sale_price_index', $indexes)) {
                    $table->index('sale_price');
                }

                if (!in_array('products_company_id_category_id_index', $indexes)) {
                    $table->index(['company_id', 'category_id']);
                }

                if (!in_array('products_company_id_is_active_index', $indexes)) {
                    $table->index(['company_id', 'is_active']);
                }
            });
        }

        
        if (Schema::hasTable('product_stocks')) {

            $stockIndexes = collect(DB::select('SHOW INDEX FROM product_stocks'))
                ->pluck('Key_name')
                ->unique()
                ->toArray();

            Schema::table('product_stocks', function (Blueprint $table) use ($stockIndexes) {

                if (!in_array('product_stocks_product_id_index', $stockIndexes)) {
                    $table->index('product_id');
                }

                if (!in_array('product_stocks_product_id_warehouse_id_index', $stockIndexes)) {
                    $table->index(['product_id', 'warehouse_id']);
                }

                if (!in_array('product_stocks_quantity_index', $stockIndexes)) {
                    $table->index('quantity');
                }
            });
        }
    }

    public function down(): void
    {
       
    }
};
