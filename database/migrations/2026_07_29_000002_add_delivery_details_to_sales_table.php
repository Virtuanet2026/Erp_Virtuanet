<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->boolean('requires_delivery')->default(false)->after('notes');
            $table->string('delivery_address', 500)->nullable()->after('requires_delivery');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['requires_delivery', 'delivery_address']);
        });
    }
};
