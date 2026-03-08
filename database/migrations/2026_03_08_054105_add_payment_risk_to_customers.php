<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->unsignedTinyInteger('payment_risk_score')->nullable()->after('current_balance');
            $table->string('payment_risk_category')->nullable()->after('payment_risk_score'); // bajo, medio, alto, critico
            $table->timestamp('risk_analyzed_at')->nullable()->after('payment_risk_category');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['payment_risk_score', 'payment_risk_category', 'risk_analyzed_at']);
        });
    }
};
