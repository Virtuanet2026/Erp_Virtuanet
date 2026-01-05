<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**`n     * Ejecutar las migraciones.`n     */
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('ruc')->unique()->nullable();
            $table->string('business_name')->nullable();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('logo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->date('subscription_start')->nullable();
            $table->date('subscription_end')->nullable();
            $table->string('plan')->default('basic'); // Planes: basic, professional, enterprise
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**`n     * Revertir las migraciones.`n     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
