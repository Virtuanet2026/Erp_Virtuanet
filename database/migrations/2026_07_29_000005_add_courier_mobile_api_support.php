<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('personal_access_tokens')) {
            Schema::create('personal_access_tokens', function (Blueprint $table) {
                $table->id();
                $table->morphs('tokenable');
                $table->string('name');
                $table->string('token', 64)->unique();
                $table->text('abilities')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable()->index();
                $table->timestamps();
            });
        }

        Schema::table('sales', function (Blueprint $table) {
            $table->string('delivery_status', 30)->nullable()->after('delivery_time')->index();
            $table->foreignId('assigned_courier_id')
                ->nullable()
                ->after('delivery_status')
                ->constrained('users')
                ->nullOnDelete();
            $table->text('delivery_notes')->nullable()->after('assigned_courier_id');
            $table->timestamp('delivered_at')->nullable()->after('delivery_notes');
        });

        DB::table('sales')
            ->where('requires_delivery', true)
            ->whereNull('delivery_status')
            ->update(['delivery_status' => 'pending']);

        $permissionId = DB::table('permissions')
            ->where('name', 'deliveries.mobile')
            ->where('guard_name', 'web')
            ->value('id');

        if (! $permissionId) {
            $permissionId = DB::table('permissions')->insertGetId([
                'name' => 'deliveries.mobile',
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $roleId = DB::table('roles')
            ->where('name', 'Repartidor')
            ->where('guard_name', 'web')
            ->value('id');

        if (! $roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'name' => 'Repartidor',
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('role_has_permissions')->insertOrIgnore([
            'permission_id' => $permissionId,
            'role_id' => $roleId,
        ]);
    }

    public function down(): void
    {
        $roleId = DB::table('roles')
            ->where('name', 'Repartidor')
            ->where('guard_name', 'web')
            ->value('id');
        $permissionId = DB::table('permissions')
            ->where('name', 'deliveries.mobile')
            ->where('guard_name', 'web')
            ->value('id');

        if ($roleId) {
            DB::table('model_has_roles')->where('role_id', $roleId)->delete();
            DB::table('role_has_permissions')->where('role_id', $roleId)->delete();
            DB::table('roles')->where('id', $roleId)->delete();
        }

        if ($permissionId) {
            DB::table('model_has_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('role_has_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }

        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_courier_id');
            $table->dropColumn(['delivery_status', 'delivery_notes', 'delivered_at']);
        });

        Schema::dropIfExists('personal_access_tokens');
    }
};
