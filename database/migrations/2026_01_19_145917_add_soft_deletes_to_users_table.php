<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * NOTA: deleted_at ya existe en la migración original de users (0001_01_01_000000)
     * Esta migración se mantiene vacía para no generar conflicto.
     */
    public function up(): void
    {
        // No hacer nada - softDeletes ya existe desde la creación de users
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No hacer nada - no agregamos nada en up()
    }
};
