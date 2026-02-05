<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('promociones') && !Schema::hasTable('promotions')) {
            Schema::rename('promociones', 'promotions');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('promotions')) {
            Schema::rename('promotions', 'promociones');
        }
    }
};
