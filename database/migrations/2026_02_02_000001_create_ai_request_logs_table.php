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
        Schema::create('ai_request_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('company_id')->nullable()->constrained()->onDelete('set null');
            $table->string('feature', 50)->comment('Funcionalidad: chat, stock_prediction, etc.');
            $table->integer('prompt_tokens')->default(0);
            $table->integer('completion_tokens')->default(0);
            $table->integer('total_tokens')->default(0);
            $table->decimal('cost_usd', 10, 6)->default(0)->comment('Costo estimado en USD');
            $table->integer('response_time_ms')->default(0)->comment('Tiempo de respuesta en ms');
            $table->string('status', 20)->default('success')->comment('success, error, exception');
            $table->text('error_message')->nullable()->comment('Mensaje de error si falló');
            $table->timestamps();

            // Índices para consultas frecuentes
            $table->index('company_id');
            $table->index('feature');
            $table->index('created_at');
            $table->index(['company_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_request_logs');
    }
};
