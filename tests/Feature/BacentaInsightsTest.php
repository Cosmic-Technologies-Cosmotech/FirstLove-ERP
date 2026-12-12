<?php

namespace Tests\Feature;

use App\Models\{Bacenta, Member, MembershipAttendance, Service, User};
use App\Services\MemberTransfers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BacentaInsightsTest extends TestCase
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

    private function group(string $name): Bacenta
    {
        return Bacenta::forceCreate(['bacenta_name' => $name, 'location' => 'Arusha', 'username' => $name, 'password' => bcrypt('password'), 'is_active' => true]);
    }

    public function test_overview_and_comparison_render_with_recorded_sunday(): void
    {
        $this->withoutVite();
        $a = $this->group('Alpha');
        $b = $this->group('Beta');
        $service = Service::create(['name' => 'Sunday', 'sunday_service' => true]);
        MembershipAttendance::create(['bacenta_id' => $a->id, 'service_id' => $service->id, 'service_date' => '2025-01-05', 'member_count' => 12]);
        $this->actingAs(User::factory()->create())
            ->get(route('bacenta.overview', $a->id))->assertOk()->assertSee('Alpha')->assertSee('12');
        $this->get(route('bacenta.compare', ['bacenta_a' => $a->id, 'bacenta_b' => $b->id]))->assertOk()->assertSee('Beta');
    }

    public function test_noop_profile_save_and_leader_transfer_are_supported(): void
    {
        $a = $this->group('Alpha');
        $b = $this->group('Beta');
        $member = Member::create(['first_name' => 'Jane', 'last_name' => 'Test', 'phone' => '123456', 'bacenta_id' => $a->id]);
        $a->forceFill(['bacenta_leader_id' => $member->id])->save();
        $service = app(MemberTransfers::class);
        $this->assertFalse($service->transfer($member, [], 'bacenta', $a->id, true));
        $this->assertTrue($service->transfer($member, ['bacenta_id' => $b->id], 'bacenta', $a->id));
        $this->assertNull($a->fresh()->bacenta_leader_id);
        $this->assertDatabaseHas('member_transfer_history', ['member_id' => $member->id, 'from_bacenta_id' => $a->id, 'to_bacenta_id' => $b->id]);
    }

    public function test_admin_can_assign_leader_and_manage_shepherds(): void
    {
        $this->withoutVite();
        $a = $this->group('Alpha');
        $b = $this->group('Beta');
        $member = Member::create(['first_name' => 'Jane', 'last_name' => 'Test', 'phone' => '123456', 'bacenta_id' => $a->id]);
        $this->actingAs(User::factory()->create());
        $this->patch(route('bacenta.leader', $a->id), ['bacenta_leader_id' => $member->id])->assertRedirect();
        $this->assertEquals($member->id, $a->fresh()->bacenta_leader_id);
        $this->patch(route('bacenta.leader', $b->id), ['bacenta_leader_id' => $member->id])->assertSessionHasErrors('bacenta_leader_id');
        $this->patch(route('member.shepherd', $member->id), ['is_shepherd' => 1])->assertRedirect();
        $this->assertTrue($member->fresh()->is_shepherd);
        $this->get(route('shepherds.index'))->assertOk()->assertSee('Jane');
        $this->get(route('shepherds.index', ['bacenta_id' => $b->id]))->assertOk()->assertDontSee('Jane');
        $this->assertSame(1, app(\App\Services\BacentaInsights::class)->build($a)['totalShepherds']);
        $this->assertSame(0, app(\App\Services\BacentaInsights::class)->build($b)['totalShepherds']);
        $this->assertSame(1, app(\App\Services\DashboardOverview::class)->build(null, null)['totalShepherds']);
        $this->patch(route('member.shepherd', $member->id), ['is_shepherd' => 0])->assertRedirect();
        $this->assertFalse($member->fresh()->is_shepherd);
    }

    public function test_member_search_is_scoped_bounded_and_admin_only(): void
    {
        $a = $this->group('Alpha');
        $b = $this->group('Beta');
        foreach (range(1, 25) as $number) {
            Member::create(['first_name' => 'Jane', 'last_name' => 'Smith', 'phone' => '123'.$number, 'bacenta_id' => $a->id]);
        }
        Member::create(['first_name' => 'Jane', 'last_name' => 'Other', 'phone' => '999', 'bacenta_id' => $b->id]);
        $this->actingAs(User::factory()->create());
        $this->getJson(route('member.search', ['q' => 'Ja Sm', 'bacenta_id' => $a->id]))
            ->assertOk()->assertJsonCount(20, 'results')->assertJsonPath('more', true);
        $this->getJson(route('member.search', ['q' => 'Ja Sm', 'bacenta_id' => $b->id]))
            ->assertOk()->assertJsonCount(0, 'results');
        $this->getJson(route('member.search', ['q' => '%']))->assertOk()->assertJsonCount(0, 'results');
        auth('web')->logout();
        $this->actingAs($b, 'bacenta')->getJson(route('member.search'))->assertUnauthorized();
    }

    public function test_bacenta_shepherd_directory_never_exposes_other_groups(): void
    {
        $this->withoutVite();
        $a = $this->group('Alpha');
        $b = $this->group('Beta');
        $own = Member::create(['first_name' => 'OwnShepherd', 'last_name' => 'Test', 'phone' => '111', 'bacenta_id' => $a->id, 'is_shepherd' => true]);
        Member::create(['first_name' => 'OtherShepherd', 'last_name' => 'Test', 'phone' => '222', 'bacenta_id' => $b->id, 'is_shepherd' => true]);
        Member::create(['first_name' => 'OrdinaryMember', 'last_name' => 'Test', 'phone' => '333', 'bacenta_id' => $a->id]);
        $this->getJson(route('bacenta.shepherds'))->assertUnauthorized();
        $this->actingAs($a, 'bacenta')->get(route('bacenta.shepherds', ['bacenta_id' => $b->id]))
            ->assertOk()->assertSee('OwnShepherd')->assertDontSee('OtherShepherd')->assertDontSee('OrdinaryMember')
            ->assertViewHas('members', fn ($members) => $members->total() === 1);
        $own->update(['bacenta_id' => $b->id]);
        $this->get(route('bacenta.shepherds'))->assertOk()->assertDontSee('OwnShepherd')->assertSee('No shepherds found.');
    }

    public function test_bacenta_can_manage_shepherd_status_only_for_current_members(): void
    {
        $this->withoutVite();
        $a = $this->group('Alpha');
        $b = $this->group('Beta');
        $own = Member::create(['first_name' => 'OwnShepherd', 'last_name' => 'Test', 'phone' => '111', 'bacenta_id' => $a->id]);
        $other = Member::create(['first_name' => 'OtherShepherd', 'last_name' => 'Test', 'phone' => '222', 'bacenta_id' => $b->id]);
        $this->patchJson(route('members.shepherd', $own->id), ['is_shepherd' => 1])->assertUnauthorized();
        $this->actingAs($a, 'bacenta')->get(route('members.detail', $own->id))->assertOk()->assertSee('Save shepherd status');
        $this->patch(route('members.shepherd', $own->id), ['is_shepherd' => 1, 'bacenta_id' => $b->id])->assertRedirect(route('members.detail', $own->id));
        $this->assertTrue($own->fresh()->is_shepherd);
        $this->assertEquals($a->id, $own->fresh()->bacenta_id);
        $this->get(route('bacenta.shepherds'))->assertSee('OwnShepherd');
        $this->patch(route('members.shepherd', $own->id), ['is_shepherd' => 0])->assertRedirect();
        $this->assertFalse($own->fresh()->is_shepherd);
        $this->patch(route('members.shepherd', $other->id), ['is_shepherd' => 1])->assertNotFound();
        $this->assertFalse($other->fresh()->is_shepherd);
        $this->patchJson(route('members.shepherd', $own->id), ['is_shepherd' => 'invalid'])->assertUnprocessable();
        $own->update(['bacenta_id' => $b->id]);
        $this->patch(route('members.shepherd', $own->id), ['is_shepherd' => 1])->assertNotFound();
    }

    public function test_bacenta_overview_omits_church_reporting_widgets(): void
    {
        $this->withoutVite();
        $group = $this->group('Alpha');
        $this->actingAs($group, 'bacenta')->get(route('bacenta.dashboard'))
            ->assertOk()->assertSee('New members this month')
            ->assertDontSee('Your active Bacenta')->assertDontSee('Bacenta reports received')
            ->assertDontSee('id="followup-heading"', false);
        auth('bacenta')->logout();
        $this->actingAs(User::factory()->create(), 'web')->get(route('dashboard'))
            ->assertOk()->assertSee('Active Bacentas')->assertSee('Bacenta reports received')
            ->assertSee('id="followup-heading"', false);
    }

    public function test_other_bacenta_cannot_transfer_member(): void
    {
        $a = $this->group('Alpha');
        $b = $this->group('Beta');
        $member = Member::create(['first_name' => 'Jane', 'last_name' => 'Test', 'phone' => '123456', 'bacenta_id' => $a->id]);
        $this->actingAs($b, 'bacenta')->post(route('members.transfer', $member->id), ['bacenta_id' => $b->id])->assertNotFound();
        $this->assertDatabaseCount('member_transfer_history', 0);
    }
}
