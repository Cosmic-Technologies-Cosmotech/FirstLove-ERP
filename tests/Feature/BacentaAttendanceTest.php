<?php

namespace Tests\Feature;

use App\Models\Bacenta;
use App\Models\Member;
use App\Models\MembershipAttendance;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BacentaAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private Bacenta $group;
    private Service $sunday;
    private Member $member;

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
        Carbon::setTestNow('2026-12-11 12:00:00');
        $this->group = $this->group('Central');
        $this->actingAs($this->group, 'bacenta');
        $this->sunday = Service::create(['name' => 'Sunday Service', 'sunday_service' => true]);
        $this->member = $this->member($this->group, 'Grace');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_register_defaults_to_latest_calendar_sunday_and_loads_only_own_members_and_reports(): void
    {
        $outside = $this->member($this->group('Other'), 'Outside');
        $this->report([$outside->id], $outside->bacenta_id);
        $own = $this->report([$this->member->id]);
        Service::create(['name' => 'Alphabetically first', 'sunday_service' => false]);
        $this->get(route('membership.index'))->assertOk()->assertSee('ba-member-card')->assertSee('Grace')->assertDontSee('Outside')
            ->assertViewHas('selectedService', fn ($service) => $service->is($this->sunday))
            ->assertViewHas('serviceDate', '2026-12-06')
            ->assertViewHas('selectedIds', fn ($ids) => $ids->all() === [$this->member->id])
            ->assertViewHas('recentReports', fn ($reports) => $reports->total() === 1 && $reports->first()->is($own));
    }

    public function test_save_uses_authenticated_bacenta_and_calculates_count_including_admin_reports(): void
    {
        $other = $this->group('Other');
        $this->post(route('membership.submit'), $this->payload() + ['user_ids' => [$this->member->id], 'bacenta_id' => $other->id, 'member_count' => 999])
            ->assertSessionHasNoErrors()->assertRedirect(route('membership.index', $this->selection()));
        $record = MembershipAttendance::firstOrFail();
        $this->assertSame($this->group->id, $record->bacenta_id);
        $this->assertEquals(1, $record->member_count);
        $this->assertSame([$this->member->id], $record->presentMemberIds());
        $this->actingAs(\App\Models\User::factory()->create(), 'web')->get(route('attendance.index', $this->selection()))
            ->assertOk()->assertViewHas('membershipTotal', 1);
    }

    public function test_saved_selections_can_be_corrected_and_cleared_without_duplicate_reports(): void
    {
        $saved = $this->report([$this->member->id]);
        $this->post(route('membership.submit'), $this->payload())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('membership_attendances', 1);
        $this->assertEquals(0, $saved->fresh()->member_count);
        $this->assertSame([], $saved->fresh()->presentMemberIds());
        $this->get(route('membership.present-members', $this->selection()))->assertOk()->assertViewHas('reportedTotal', 0);
        $this->post(route('membership.submit'), $this->payload() + ['user_ids' => [$this->member->id]])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('membership_attendances', 1);
        $this->assertEquals(1, $saved->fresh()->member_count);
    }

    public function test_foreign_member_ids_and_duplicate_selections_are_rejected(): void
    {
        $outside = $this->member($this->group('Other'), 'Outside');
        $base = $this->payload();
        $this->post(route('membership.submit'), $base + ['user_ids' => [$this->member->id, $outside->id]])->assertSessionHasErrors('user_ids');
        $this->post(route('membership.submit'), $base + ['user_ids' => [999]])->assertSessionHasErrors('user_ids');
        $this->post(route('membership.submit'), $base + ['user_ids' => [$this->member->id, $this->member->id]])->assertSessionHasErrors('user_ids.0');
        $this->assertDatabaseCount('membership_attendances', 0);
    }

    public function test_stale_report_or_changed_member_register_requires_review(): void
    {
        $old = $this->payload();
        $saved = $this->report([$this->member->id]);
        $this->post(route('membership.submit'), $old)->assertSessionHasErrors('revision');
        $old = $this->payload();
        $this->member($this->group, 'New member');
        $this->post(route('membership.submit'), $old)->assertSessionHasErrors('revision');
        $this->assertEquals(1, $saved->fresh()->member_count);
    }

    public function test_invalid_context_and_incomplete_forms_cannot_save(): void
    {
        $base = $this->payload();
        foreach (['service_id' => 999, 'service_date' => '2026-12-13', 'user_ids' => 'invalid', 'revision' => 'bad', 'register_complete' => null] as $key => $value) {
            $this->post(route('membership.submit'), array_replace($base, [$key => $value]))->assertSessionHasErrors($key);
        }
        $this->assertDatabaseCount('membership_attendances', 0);
    }

    public function test_validation_keeps_intentionally_cleared_selections(): void
    {
        $this->report([$this->member->id]);
        $data = array_replace($this->payload(), ['revision' => str_repeat('0', 64)]);
        $this->from(route('membership.index', $this->selection()))->post(route('membership.submit'), $data)->assertSessionHasErrors('revision');
        $this->get(route('membership.index', $this->selection()))->assertOk()->assertViewHas('selectedIds', fn ($ids) => $ids->isEmpty());
    }

    public function test_historical_attendees_and_count_only_entries_are_preserved_without_exposing_other_members(): void
    {
        $outside = $this->member($this->group('Other'), 'Outside');
        $saved = $this->report([$this->member->id, $outside->id]);
        $saved->update(['member_count' => 5, 'user_ids' => json_encode([$this->member->id, $outside->id])]);
        $this->get(route('membership.index'))->assertOk()->assertDontSee('Outside')->assertViewHas('preserved', fn ($value) => $value['count'] === 4);
        $this->post(route('membership.submit'), $this->payload())->assertSessionHasNoErrors();
        $this->assertEquals(4, $saved->fresh()->member_count);
        $this->assertSame([$outside->id], $saved->fresh()->presentMemberIds());
        $this->get(route('membership.present-members', $this->selection()))->assertOk()->assertDontSee('Outside')->assertViewHas('members', fn ($members) => $members->total() === 0)->assertViewHas('reportedTotal', 4);
    }

    public function test_legacy_duplicate_reports_are_not_silently_overwritten(): void
    {
        $this->report([$this->member->id]);
        $this->report([]);
        $this->get(route('membership.index'))->assertOk()->assertSee('multiple historical reports');
        $this->post(route('membership.submit'), $this->payload())->assertSessionHasErrors('revision');
        $this->assertDatabaseCount('membership_attendances', 2);
    }

    public function test_results_default_to_latest_own_sunday_report_and_support_service_filters(): void
    {
        $this->report([$this->member->id], date: '2026-11-29');
        $this->report([], $this->group('Other')->id);
        $this->report([], date: '2026-12-13');
        $midweek = Service::create(['name' => 'Midweek']);
        MembershipAttendance::create(['service_id' => $midweek->id, 'service_date' => '2026-12-09', 'bacenta_id' => $this->group->id, 'user_ids' => [], 'member_count' => 0]);
        $this->get(route('membership.present-members'))->assertOk()->assertViewHas('serviceDate', '2026-11-29')->assertViewHas('reportedTotal', 1)
            ->assertSee(route('members.detail', $this->member->id))->assertDontSee(route('member.details', $this->member->id));
        $this->get(route('membership.present-members', ['service_id' => 'all']))->assertOk()->assertViewHas('serviceDate', '2026-12-09')->assertViewHas('reportedTotal', 0);
        $this->get(route('membership.present-members', ['service_id' => $midweek->id, 'service_date' => '2026-12-06']))->assertOk()->assertViewHas('reportedTotal', null)->assertSee('No report for this selection yet.');
    }

    public function test_empty_states_and_zero_attendance_work(): void
    {
        $this->member->delete();
        $this->get(route('membership.index'))->assertOk()->assertSee('Add your first member');
        $this->post(route('membership.submit'), $this->payload())->assertSessionHasNoErrors();
        $this->assertDatabaseHas('membership_attendances', ['bacenta_id' => $this->group->id, 'member_count' => 0]);
        MembershipAttendance::query()->delete();
        $this->sunday->delete();
        $this->get(route('membership.index'))->assertOk()->assertSee('A service is needed first.');
        $this->get(route('membership.present-members'))->assertOk()->assertViewHas('reportedTotal', null);
    }

    private function payload(): array
    {
        return $this->selection() + ['revision' => $this->get(route('membership.index', $this->selection()))->assertOk()->viewData('revision'), 'register_complete' => 1];
    }

    private function selection(): array
    {
        return ['service_id' => $this->sunday->id, 'service_date' => '2026-12-06'];
    }

    private function report(array $ids, ?int $groupId = null, string $date = '2026-12-06'): MembershipAttendance
    {
        return MembershipAttendance::create(['service_id' => $this->sunday->id, 'service_date' => $date, 'bacenta_id' => $groupId ?? $this->group->id, 'user_ids' => $ids, 'member_count' => count($ids)]);
    }

    private function group(string $name): Bacenta
    {
        return Bacenta::forceCreate(['bacenta_name' => $name, 'username' => $name, 'password' => 'unused', 'location' => 'Arusha', 'is_active' => true]);
    }

    private function member(Bacenta $group, string $name): Member
    {
        return Member::create(['first_name' => $name, 'last_name' => 'Mollel', 'phone' => '255700'.Member::count(), 'bacenta_id' => $group->id]);
    }
}
