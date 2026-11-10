<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LoginThrottlingTest extends TestCase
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

    public function test_failed_login_locks_account_at_fifth_attempt(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'throttle_unit_test@kalbe.local'],
            [
                'name' => 'Throttle Test User',
                'password' => bcrypt('Password@123'),
                'role' => 'Admin',
                'status' => 'active',
                'failed_login_attempts' => 0,
                'locked_at' => null,
                'password_changed_at' => now(),
            ]
        );

        for ($i = 1; $i <= 4; $i++) {
            $response = $this->from(route('login'))->post(route('login'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);

            $response->assertSessionHasErrors('email');
            $response->assertRedirect(route('login'));
        }

        $user->refresh();
        $this->assertEquals(4, $user->failed_login_attempts);
        $this->assertFalse($user->isLocked());

        // 5th attempt: should lock the account
        $response = $this->from(route('login'))->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $response->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue($user->isLocked());

        $user->delete();
    }

    public function test_throttle_redirects_back_with_validation_error(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'throttle_unit_test2@kalbe.local'],
            [
                'name' => 'Throttle Test User 2',
                'password' => bcrypt('Password@123'),
                'role' => 'Admin',
                'status' => 'active',
                'failed_login_attempts' => 0,
                'locked_at' => null,
                'password_changed_at' => now(),
            ]
        );

        // Hit login multiple times to exceed throttle
        for ($i = 0; $i < 12; $i++) {
            $response = $this->from(route('login'))->post(route('login'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        // The throttled response must redirect back to login with email error, NOT raw 429 page
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');

        $user->delete();
    }

    public function test_custom_429_view_exists(): void
    {
        $this->assertFileExists(resource_path('views/errors/429.blade.php'));
    }
}
