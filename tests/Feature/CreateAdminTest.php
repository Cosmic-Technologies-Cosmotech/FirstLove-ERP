<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_created_admin_can_authenticate(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Admin name', 'Church Admin')
            ->expectsQuestion('Admin email', ' ADMIN@example.com ')
            ->expectsQuestion('Password (at least 12 characters)', 'test-password-123')
            ->expectsQuestion('Confirm password', 'test-password-123')
            ->assertSuccessful();

        $user = User::where('email', 'admin@example.com')->firstOrFail();

        $this->assertSame('Church Admin', $user->name);
        $this->assertTrue(Hash::check('test-password-123', $user->password));
        $this->assertTrue(Auth::guard('web')->attempt([
            'email' => 'admin@example.com',
            'password' => 'test-password-123',
        ]));
    }

    public function test_existing_account_is_not_overwritten(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.com']);
        $originalPassword = $user->password;

        $this->artisan('admin:create')
            ->expectsQuestion('Admin name', 'Replacement Admin')
            ->expectsQuestion('Admin email', 'admin@example.com')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
        $this->assertSame($originalPassword, $user->fresh()->password);
        $this->assertSame($user->name, $user->fresh()->name);
    }

    public function test_mismatched_passwords_do_not_create_an_account(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Admin name', 'Church Admin')
            ->expectsQuestion('Admin email', 'admin@example.com')
            ->expectsQuestion('Password (at least 12 characters)', 'test-password-123')
            ->expectsQuestion('Confirm password', 'different-password')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_short_passwords_do_not_create_an_account(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Admin name', 'Church Admin')
            ->expectsQuestion('Admin email', 'admin@example.com')
            ->expectsQuestion('Password (at least 12 characters)', 'short')
            ->expectsQuestion('Confirm password', 'short')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
