<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        //Schema::table('main_tables', function (Blueprint $table) {
        //Schema::table('products', fn (Blueprint $table) => $table->softDeletes());
        //Schema::table('customers', fn (Blueprint $table) => $table->softDeletes());
        //Schema::table('sales', fn (Blueprint $table) => $table->softDeletes());
        //});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('main_tables', function (Blueprint $table) {
        Schema::table('products', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('customers', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('sales', fn (Blueprint $table) => $table->dropSoftDeletes());
        });
    }
};
