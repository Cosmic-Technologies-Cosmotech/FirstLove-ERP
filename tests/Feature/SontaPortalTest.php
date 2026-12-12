<?php
namespace Tests\Feature;

use App\Models\{Bacenta, Member, Ministry, Service, SontaMinistration, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SontaPortalTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        return $app;
    }

    protected function setUp(): void { parent::setUp(); $this->withoutVite(); }

    private function sonta(string $name = 'Choir'): Ministry
    {
        return Ministry::forceCreate(['name' => $name, 'status' => true, 'username' => strtolower($name), 'password' => Hash::make('password123')]);
    }

    private function member(Ministry $sonta, string $name): Member
    {
        $bacenta = Bacenta::forceCreate(['bacenta_name' => $name, 'location' => 'Arusha', 'username' => $name, 'password' => Hash::make('password123'), 'is_active' => true]);
        return Member::create(['first_name' => $name, 'last_name' => 'Test', 'phone' => $name, 'bacenta_id' => $bacenta->id, 'ministry' => $sonta->id]);
    }

    public function test_login_clears_other_guards_and_blocks_admin_and_bacenta_actions(): void
    {
        $sonta = $this->sonta();
        $this->actingAs(User::factory()->create());
        $this->post(route('sonta.login'), ['username' => 'choir', 'password' => 'password123'])->assertRedirect(route('sonta.overview'));
        $this->assertAuthenticatedAs($sonta, 'sonta');
        $this->assertGuest('web');
        $this->assertGuest('bacenta');
        $this->getJson(route('member.create'))->assertUnauthorized();
        $this->postJson(route('members.store'), [])->assertUnauthorized();
        $this->getJson(route('attendance.index'))->assertUnauthorized();
        $this->getJson(route('membership.index'))->assertUnauthorized();
        $sonta->update(['status' => false]);
        auth('sonta')->forgetUser();
        $this->get(route('sonta.overview'))->assertRedirect(route('sonta.login'));
    }

    public function test_overview_and_register_are_scoped_and_do_not_modify_attendance(): void
    {
        $a = $this->sonta();
        $b = $this->sonta('Ushers');
        $own = $this->member($a, 'OwnSinger');
        $other = $this->member($b, 'OtherSinger');
        $service = Service::create(['name' => 'Sunday']);
        $this->actingAs($a, 'sonta')->get(route('sonta.overview'))->assertOk()->assertSee('OwnSinger')->assertDontSee('OtherSinger');
        $this->get(route('sonta.register'))->assertOk();
        $payload = ['service_id' => $service->id, 'service_date' => now()->toDateString(), 'revision' => 0, 'complete_register' => 1, 'member_ids' => [$other->id]];
        $this->post(route('sonta.register.save'), $payload)->assertSessionHasErrors('member_ids');
        $payload['member_ids'] = [$own->id];
        $this->post(route('sonta.register.save'), $payload)->assertRedirect();
        $this->assertSame([$own->id], SontaMinistration::first()->member_ids);
        $this->assertDatabaseCount('membership_attendances', 0);
        $this->post(route('sonta.register.save'), $payload)->assertSessionHasErrors('revision');
        $own->update(['ministry' => $b->id]);
        $payload['revision'] = 1;
        $payload['member_ids'] = [];
        $this->post(route('sonta.register.save'), $payload)->assertRedirect();
        $this->assertSame([$own->id], SontaMinistration::first()->member_ids);
        $this->get(route('sonta.overview'))->assertDontSee('OwnSinger');
    }

    public function test_admin_sets_credentials_and_leader_from_the_sonta_only(): void
    {
        $a = $this->sonta();
        $b = $this->sonta('Ushers');
        $own = $this->member($a, 'OwnSinger');
        $other = $this->member($b, 'OtherSinger');
        $this->actingAs(User::factory()->create());
        $this->get(route('ministry.index', ['edit' => $a->id]))->assertOk();
        $payload = ['id' => $a->id, 'name' => 'Choir', 'status' => 1, 'leader_id' => $other->id, 'username' => 'choir', 'password' => 'newpassword123', 'password_confirmation' => 'newpassword123'];
        $this->post(route('ministry.addEdit'), $payload)->assertSessionHasErrors('leader_id');
        $payload['leader_id'] = $own->id;
        $this->post(route('ministry.addEdit'), $payload)->assertRedirect();
        $this->assertEquals($own->id, $a->fresh()->leader_id);
        $this->assertTrue(Hash::check('newpassword123', $a->fresh()->password));
        $this->get(route('member.search', ['ministry_id' => $a->id]))->assertJsonCount(1, 'results');
        $this->get(route('sonta.login'))->assertOk();
        $this->get(route('welcome'))->assertOk()->assertSee('Sonta Login');
    }
}
