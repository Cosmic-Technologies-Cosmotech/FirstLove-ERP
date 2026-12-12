<?php

namespace Tests\Feature\Auth;

use App\Models\Bacenta;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
        $app['config']->set('app.key', str_repeat('a', 32));

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_bacenta_login_removes_admin_session_and_remember_cookie(): void
    {
        $admin = User::factory()->create();
        $bacenta = $this->bacenta();
        $login = $this->post('/login', ['email' => $admin->email, 'password' => 'password', 'remember' => true])->assertSessionHasNoErrors();
        $rememberToken = $admin->fresh()->getRememberToken();
        $adminCookie = Auth::guard('web')->getRecallerName();
        $sessionId = session()->getId();
        $csrf = session()->token();

        $this->withCookie($adminCookie, $login->getCookie($adminCookie)->getValue())
            ->withSession(['url.intended' => route('service.index'), 'auth.password_confirmed_at' => time()])
            ->post('/bacenta/login', ['username' => $bacenta->username, 'password' => 'bacenta-password'])
            ->assertSessionHasNoErrors()->assertRedirect(route('bacenta.dashboard'))
            ->assertSessionMissing('url.intended')->assertSessionMissing('auth.password_confirmed_at')->assertCookieExpired($adminCookie);

        $this->assertAuthenticatedAs($bacenta, 'bacenta');
        $this->assertGuest('web');
        $this->assertNotSame($rememberToken, $admin->fresh()->getRememberToken());
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertNotSame($csrf, session()->token());

        // Reload guards to verify the persisted session, not just cached guard state.
        Auth::forgetGuards();
        $this->get(route('bacenta.dashboard'))->assertOk()->assertViewHas('isAdmin', false)
            ->assertSee('YOUR BACENTA')->assertDontSee('CHURCH MANAGEMENT')->assertDontSee(route('service.index'));
        $this->get(route('service.index'))->assertRedirect(route('login'));
        $this->post(route('service.addEdit'), ['name' => 'Unauthorized'])->assertRedirect(route('login'));
        $this->assertDatabaseMissing('services', ['name' => 'Unauthorized']);
    }

    public function test_bacenta_only_account_cannot_access_admin_routes_even_if_it_is_the_default_guard(): void
    {
        $this->actingAs($this->bacenta(), 'bacenta');
        foreach (['service.index', 'bacenta.index', 'ministry.index', 'member.index', 'attendance.index', 'attendance.busing', 'profile.edit'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_admin_login_clears_bacenta_session_and_previous_intended_page(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($this->bacenta(), 'bacenta');
        $this->withSession(['url.intended' => route('members.index'), 'auth.password_confirmed_at' => time()])
            ->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasNoErrors()->assertRedirect(route('dashboard', absolute: false))
            ->assertSessionMissing('url.intended')->assertSessionMissing('auth.password_confirmed_at');
        $this->assertAuthenticatedAs($admin, 'web');
        $this->assertGuest('bacenta');
        Auth::forgetGuards();
        $this->get(route('dashboard'))->assertOk()->assertViewHas('isAdmin', true);
        $this->get(route('members.index'))->assertRedirect(route('login'));
    }

    public function test_failed_bacenta_login_does_not_remove_existing_admin_session(): void
    {
        $admin = User::factory()->create();
        $bacenta = $this->bacenta();
        $this->actingAs($admin, 'web')->post('/bacenta/login', ['username' => $bacenta->username, 'password' => 'wrong'])
            ->assertSessionHasErrors('username');
        $this->assertAuthenticatedAs($admin, 'web');
        $this->assertGuest('bacenta');
    }

    public function test_failed_admin_login_does_not_remove_existing_bacenta_session(): void
    {
        $admin = User::factory()->create();
        $bacenta = $this->bacenta();
        $this->actingAs($bacenta, 'bacenta')->post('/login', ['email' => $admin->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertAuthenticatedAs($bacenta, 'bacenta');
        $this->assertGuest('web');
    }

    public function test_both_logout_endpoints_clear_legacy_dual_sessions_and_rotate_session(): void
    {
        $admin = User::factory()->create();
        $bacenta = $this->bacenta();
        foreach (['bacenta.logout', 'logout'] as $route) {
            $this->actingAs($admin, 'web')->actingAs($bacenta, 'bacenta');
            $this->withSession(['previous-account-data' => 'private']);
            $sessionId = session()->getId();
            $csrf = session()->token();
            $this->post(route($route))->assertRedirect('/')->assertSessionMissing('previous-account-data');
            $this->assertGuest('web');
            $this->assertGuest('bacenta');
            $this->assertNotSame($sessionId, session()->getId());
            $this->assertNotSame($csrf, session()->token());
            Auth::forgetGuards();
            $this->assertGuest('web');
            $this->assertGuest('bacenta');
        }
    }

    public function test_bacenta_dashboard_service_filter_stays_on_bacenta_route(): void
    {
        Service::create(['name' => 'Sunday Service', 'sunday_service' => true]);
        $this->actingAs($this->bacenta(), 'bacenta')->get(route('bacenta.dashboard'))
            ->assertOk()->assertSee('action="'.route('bacenta.dashboard').'"', false)
            ->assertDontSee('action="'.route('dashboard').'"', false);
    }

    public function test_normal_admin_login_keeps_intended_admin_destination(): void
    {
        $admin = User::factory()->create();
        $this->withSession(['url.intended' => route('service.index')])
            ->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasNoErrors()->assertRedirect(route('service.index'));
    }

    private function bacenta(): Bacenta
    {
        return Bacenta::forceCreate([
            'bacenta_name' => 'Central', 'username' => 'central', 'location' => 'Arusha',
            'password' => Hash::make('bacenta-password'), 'is_active' => true,
        ]);
    }
}
