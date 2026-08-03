<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_view_user_access_and_activity_details(): void
    {
        [$administrator, $company, $role] = $this->administrator();
        $user = User::factory()->create([
            'company_id' => $company->id,
            'name' => 'María González',
            'phone' => '+56 9 1111 2222',
            'last_login_at' => now()->subHour(),
            'is_active' => true,
        ]);
        $user->assignRole($role);

        ActivityLog::query()->create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'action' => 'update',
            'module' => 'sales',
            'description' => 'Venta actualizada',
            'ip_address' => '192.168.1.50',
        ]);
        DB::table('sessions')->insert([
            'id' => 'session-user-details',
            'user_id' => $user->id,
            'ip_address' => '192.168.1.50',
            'user_agent' => 'Browser Test',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($administrator)
            ->get(route('users.show', $user))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Users/Show')
                ->where('user.id', $user->id)
                ->where('user.name', 'María González')
                ->where('user.phone', '+56 9 1111 2222')
                ->where('user.company', $company->name)
                ->where('user.roles.0', $role->name)
                ->where('user.session.ip_address', '192.168.1.50')
                ->where('user.session.user_agent', 'Browser Test')
                ->where('user.activity_logs.0.description', 'Venta actualizada')
                ->where('user.activity_logs.0.ip_address', '192.168.1.50')
                ->where('user.last_login_at', $user->last_login_at->toIso8601String())
            );
    }

    public function test_administrator_can_reset_password_without_exposing_it_in_audit_log(): void
    {
        [$administrator, $company, $role] = $this->administrator();
        $user = User::factory()->create([
            'company_id' => $company->id,
            'name' => 'Usuario Operador',
            'email' => 'operador@example.com',
            'is_active' => true,
        ]);
        $user->assignRole($role);

        $this->actingAs($administrator)
            ->put(route('users.update', $user), [
                'name' => 'Usuario Operador',
                'email' => 'operador@example.com',
                'phone' => '+56 9 3333 4444',
                'role' => $role->name,
                'is_active' => true,
                'password' => 'NuevaClaveSegura123',
                'password_confirmation' => 'NuevaClaveSegura123',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertTrue(Hash::check('NuevaClaveSegura123', $user->password));

        $log = ActivityLog::query()
            ->where('module', 'users')
            ->where('description', 'like', '%contraseña restablecida%')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($administrator->id, $log->user_id);
        $this->assertTrue($log->new_values['password_changed']);
        $this->assertArrayNotHasKey('password', $log->old_values);
        $this->assertArrayNotHasKey('password', $log->new_values);
    }

    public function test_users_from_another_company_cannot_be_viewed_or_edited(): void
    {
        [$administrator, , $role] = $this->administrator();
        $otherCompany = Company::query()->create([
            'name' => 'Empresa externa',
            'email' => 'externa@example.com',
            'is_active' => true,
        ]);
        $otherUser = User::factory()->create([
            'company_id' => $otherCompany->id,
            'is_active' => true,
        ]);
        $otherUser->assignRole($role);

        $this->actingAs($administrator)
            ->get(route('users.show', $otherUser))
            ->assertNotFound();

        $this->actingAs($administrator)
            ->put(route('users.update', $otherUser), [
                'name' => 'Intento',
                'email' => $otherUser->email,
                'role' => $role->name,
                'is_active' => true,
            ])
            ->assertNotFound();
    }

    public function test_login_records_last_access_and_inactive_users_cannot_authenticate(): void
    {
        $activeUser = User::factory()->create(['is_active' => true]);

        $this->post('/login', [
            'email' => $activeUser->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertNotNull($activeUser->fresh()->last_login_at);
        $this->post('/logout');

        $inactiveUser = User::factory()->create(['is_active' => false]);
        $this->post('/login', [
            'email' => $inactiveUser->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNull($inactiveUser->fresh()->last_login_at);
    }

    private function administrator(): array
    {
        $company = Company::query()->create([
            'name' => 'FreshMarket Test',
            'email' => 'fresh-users@example.com',
            'is_active' => true,
        ]);
        $administrator = User::factory()->create([
            'company_id' => $company->id,
            'is_active' => true,
        ]);

        foreach (['users.view', 'users.create', 'users.edit', 'users.delete'] as $permission) {
            Permission::findOrCreate($permission);
        }
        $administrator->givePermissionTo([
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
        ]);

        $role = Role::findOrCreate('Vendedor');

        return [$administrator, $company, $role];
    }
}
