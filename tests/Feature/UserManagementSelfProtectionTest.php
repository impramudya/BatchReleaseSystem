<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserManagementSelfProtectionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'pgsql',
            'database.connections.pgsql.database' => 'batch_release_system',
            'database.connections.pgsql.host' => '127.0.0.1',
            'database.connections.pgsql.port' => '3012',
            'database.connections.pgsql.username' => 'postgres',
            'database.connections.pgsql.password' => 'root',
        ]);
        DB::purge('pgsql');
    }

    public function test_admin_cannot_deactivate_own_account(): void
    {
        $admin = User::where('role', 'System Administrator')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->put(route('user-management.update', $admin->id), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => $admin->role,
            'status' => 'inactive',
        ]);

        $response->assertSessionHasErrors('status');
        $admin->refresh();
        $this->assertEquals('active', $admin->status);
    }

    public function test_admin_cannot_change_own_role(): void
    {
        $admin = User::where('role', 'System Administrator')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->put(route('user-management.update', $admin->id), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'Admin',
            'status' => 'active',
        ]);

        $response->assertSessionHasErrors('role');
        $admin->refresh();
        $this->assertEquals('System Administrator', $admin->role);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = User::where('role', 'System Administrator')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->delete(route('user-management.destroy', $admin->id));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_reset_password_uses_configured_default_password(): void
    {
        config(['auth.default_reset_password' => 'Welcome@123']);

        $admin = User::where('role', 'System Administrator')->first();
        $target = User::where('id', '!=', $admin->id)->first();
        $this->assertNotNull($admin);
        $this->assertNotNull($target);

        $response = $this->actingAs($admin)->post(route('user-management.reset-password', $target->id));

        $response->assertSessionHas('status', "Password for {$target->name} successfully reset to: Welcome@123");
        $target->refresh();
        $this->assertNull($target->password_changed_at);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Welcome@123', $target->password));
    }

    public function test_reset_password_fails_when_default_password_not_configured(): void
    {
        config(['auth.default_reset_password' => null]);

        $admin = User::where('role', 'System Administrator')->first();
        $target = User::where('id', '!=', $admin->id)->first();
        $originalHash = $target->password;

        $response = $this->actingAs($admin)->post(route('user-management.reset-password', $target->id));

        $response->assertSessionHas('error');
        $target->refresh();
        $this->assertSame($originalHash, $target->password);
    }
}
