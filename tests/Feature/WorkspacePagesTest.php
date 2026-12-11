<?php

namespace Tests\Feature;

use App\Models\Bacenta;
use App\Models\Member;
use App\Models\Ministry;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WorkspacePagesTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_workspace_pages_share_navigation_and_highlight_the_current_section(): void
    {
        $this->actingAs(User::factory()->create());
        foreach ([
            '/dashboard' => 'dashboard',
            '/admin/members' => 'member.index',
            '/admin/member-create' => 'member.index',
            '/admin/bacentas' => 'bacenta.index',
            '/admin/ministries' => 'ministry.index',
            '/admin/services' => 'service.index',
            '/admin/attendance/record' => 'attendance.index',
            '/admin/profile' => 'profile.edit',
        ] as $url => $activeRoute) {
            $this->get($url)->assertOk()
                ->assertSee('db-sidebar')->assertSee('db-mobile-navigation')
                ->assertSee('favicon.svg')
                ->assertSee('href="'.route($activeRoute).'" class="db-nav-link is-current"', false)
                ->assertDontSee('chart.sample');
        }
    }

    public function test_public_login_and_recovery_pages_use_the_branded_favicon(): void
    {
        foreach (['/', '/login', '/bacenta/login', '/forgot-password'] as $url) {
            $this->get($url)->assertOk()->assertSee('favicon.svg');
        }
    }

    public function test_bacenta_creation_validates_credentials_and_never_renders_the_password_hash(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/add-bacenta', [
            'bacenta_name' => 'Njiro', 'location' => 'Arusha', 'username' => 'njiro',
            'password' => 'long-password', 'password_confirmation' => 'long-password', 'is_active' => '1',
        ])->assertRedirect(route('bacenta.index'));

        $group = Bacenta::firstOrFail();
        $this->assertTrue(Hash::check('long-password', $group->password));
        $this->get('/admin/bacentas?edit='.$group->id)->assertOk()
            ->assertSee('Edit Bacenta')->assertDontSee($group->password)->assertDontSee('data-password');

        $this->post('/admin/add-bacenta', [
            'bacenta_name' => 'Another', 'location' => 'Arusha', 'username' => 'njiro',
            'password' => 'long-password', 'password_confirmation' => 'long-password', 'is_active' => '1',
        ])->assertSessionHasErrors('username');
        $this->assertDatabaseCount('bacentas', 1);
    }

    public function test_editing_bacenta_preserves_blank_password_and_accepts_inactive_state(): void
    {
        $group = $this->group('one');
        $password = $group->password;
        $this->actingAs(User::factory()->create())->post('/admin/add-bacenta', [
            'id' => $group->id, 'bacenta_name' => 'Updated', 'location' => 'New area',
            'username' => 'one', 'password' => '', 'password_confirmation' => '', 'is_active' => '0',
        ])->assertSessionHasNoErrors()->assertRedirect(route('bacenta.index'));

        $this->assertSame($password, $group->fresh()->password);
        $this->assertDatabaseHas('bacentas', ['id' => $group->id, 'bacenta_name' => 'Updated', 'is_active' => 0]);
    }

    public function test_sonta_editor_loads_existing_values_and_saves_inactive_state(): void
    {
        $ministry = Ministry::create(['name' => 'Choir', 'description' => 'Music ministry', 'status' => true]);
        $this->actingAs(User::factory()->create())->get('/admin/ministries?edit='.$ministry->id)
            ->assertOk()->assertSee('Edit Sonta')->assertSee('Music ministry');
        $this->post('/admin/add-update-ministry', ['id' => $ministry->id, 'name' => 'Choir', 'description' => 'Updated', 'status' => '0'])
            ->assertSessionHasNoErrors()->assertRedirect(route('ministry.index'));
        $this->assertDatabaseHas('ministries', ['id' => $ministry->id, 'status' => 0, 'description' => 'Updated']);
    }

    public function test_service_editor_keeps_one_sunday_default_and_preserves_false_flags(): void
    {
        $old = Service::create(['name' => 'Old default', 'sunday_service' => true]);
        $new = Service::create(['name' => 'New default', 'is_special' => true]);
        $this->actingAs(User::factory()->create())->get('/admin/services?edit='.$new->id)
            ->assertOk()->assertSee('Edit service');
        $this->post('/admin/add-update-service', [
            'id' => $new->id, 'name' => 'New default', 'is_special' => '0', 'bacenta_level' => '0', 'sunday_service' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('service.index'));

        $this->assertDatabaseHas('services', ['id' => $old->id, 'sunday_service' => 0]);
        $this->assertDatabaseHas('services', ['id' => $new->id, 'sunday_service' => 1, 'is_special' => 0, 'bacenta_level' => 0]);
    }

    public function test_member_creation_and_validation_keep_entered_details(): void
    {
        $group = $this->group('members');
        $this->actingAs(User::factory()->create())->from('/admin/member-create')->post('/admin/member-store', ['first_name' => 'Grace'])
            ->assertSessionHasErrors(['last_name', 'phone', 'bacenta_id']);
        $this->get('/admin/member-create')->assertOk()->assertSee('value="Grace"', false);

        $this->post('/admin/member-store', [
            'first_name' => 'Grace', 'last_name' => 'Test', 'phone' => '+255 700 100 100', 'bacenta_id' => $group->id,
            'baptized' => '1', 'nbs_certified' => '0', 'speaks_in_tongues' => '0',
        ])->assertSessionHasNoErrors()->assertRedirect(route('member.index'));
        $this->assertDatabaseHas('members', ['first_name' => 'Grace', 'bacenta_id' => $group->id, 'baptized' => 1]);
    }

    public function test_bacenta_member_creation_uses_the_signed_in_group(): void
    {
        $mine = $this->group('mine');
        $other = $this->group('other');
        $this->actingAs($mine, 'bacenta')->get('/bacenta/member-create')->assertOk()->assertSee('mine')
            ->assertDontSee('href="'.route('service.index').'"', false);
        $this->post('/bacenta/member-store', [
            'first_name' => 'Member', 'last_name' => 'Test', 'phone' => '255700111222', 'bacenta_id' => $other->id,
        ])->assertSessionHasNoErrors()->assertRedirect(route('members.index'));
        $this->assertSame($mine->id, Member::firstOrFail()->bacenta_id);
        $this->get('/bacenta/dashboard')->assertOk()->assertViewHas('isAdmin', false);
    }

    private function group(string $username): Bacenta
    {
        return Bacenta::forceCreate([
            'bacenta_name' => $username, 'username' => $username, 'password' => Hash::make('test-password'),
            'location' => 'Arusha', 'is_active' => true,
        ]);
    }
}
