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

    public function test_other_bacenta_cannot_transfer_member(): void
    {
        $a = $this->group('Alpha');
        $b = $this->group('Beta');
        $member = Member::create(['first_name' => 'Jane', 'last_name' => 'Test', 'phone' => '123456', 'bacenta_id' => $a->id]);
        $this->actingAs($b, 'bacenta')->post(route('members.transfer', $member->id), ['bacenta_id' => $b->id])->assertNotFound();
        $this->assertDatabaseCount('member_transfer_history', 0);
    }
}
