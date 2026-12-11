<?php

namespace Tests\Feature;

use App\Models\Bacenta;
use App\Models\BusingAttendance;
use App\Models\Member;
use App\Models\MembershipAttendance;
use App\Models\Service;
use App\Models\User;
use App\Models\UsherHeadcount;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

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
        $this->actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_default_uses_latest_recorded_sunday_service_not_an_empty_calendar_sunday(): void
    {
        $sunday = Service::create(['name' => 'Sunday', 'sunday_service' => true]);
        $midweek = Service::create(['name' => 'Midweek']);
        $group = $this->group();
        $this->report($group, $sunday, '2026-11-29', 10);
        $this->report($group, $midweek, '2026-12-09', 50);
        $this->report($group, $sunday, '2026-12-13', 900);

        $this->get(route('attendance.index'))->assertOk()->assertViewHas('selectedService', fn ($s) => $s->is($sunday))
            ->assertViewHas('serviceDate', '2026-11-29')->assertViewHas('membershipTotal', 10)
            ->assertSee('Latest recorded date')->assertDontSee('900')->assertDontSee('chartChart');
    }

    public function test_all_bacentas_are_displayed_with_separate_totals_and_reporting_status(): void
    {
        $sunday = Service::create(['name' => 'Sunday', 'sunday_service' => true]);
        $one = $this->group();
        $zero = $this->group();
        $inactive = $this->group(false);
        for ($i = 0; $i < 5; $i++) $this->group();
        $this->report($one, $sunday, '2026-12-06', 12);
        $this->report($zero, $sunday, '2026-12-06', 0);
        $this->report($inactive, $sunday, '2026-12-06', 8);
        BusingAttendance::create(['bacenta_id' => $one->id, 'service_id' => $sunday->id, 'service_date' => '2026-12-06', 'bus_count' => 4]);
        UsherHeadcount::forceCreate(['service_id' => $sunday->id, 'service_date' => '2026-12-06', 'headcount' => 25]);

        $response = $this->get(route('attendance.index'))->assertOk()->assertViewHas('membershipTotal', 20)
            ->assertViewHas('busingTotal', 4)->assertViewHas('headcountTotal', 25)->assertViewHas('reportedCount', 3)
            ->assertViewHas('activeCount', 7)->assertViewHas('reportedActiveCount', 2)->assertViewHas('pendingCount', 5)
            ->assertViewHas('rows', fn ($rows) => $rows->count() === 8 && $rows->firstWhere('group.id', $zero->id)['membership'] === 0)
            ->assertSee('Inactive')->assertSee('Not submitted')->assertSee('Received');
        foreach (Bacenta::all() as $group) $response->assertSee($group->bacenta_name);
    }

    public function test_explicit_filters_and_all_services_include_only_selected_date(): void
    {
        $sunday = Service::create(['name' => 'Sunday', 'sunday_service' => true]);
        $other = Service::create(['name' => 'Other']);
        $group = $this->group();
        $this->report($group, $sunday, '2026-12-06', 10);
        $this->report($group, $other, '2026-12-06', 3);
        $this->report($group, $other, '2026-12-09', 7);
        $this->get(route('attendance.index', ['service_id' => $other->id]))->assertOk()->assertViewHas('serviceDate', '2026-12-09')->assertViewHas('membershipTotal', 7);
        $this->get(route('attendance.index', ['service_id' => 'all', 'service_date' => '2026-12-06']))->assertOk()
            ->assertViewHas('membershipTotal', 13)->assertViewHas('reportedCount', 1)->assertViewHas('allServices', true);
        $this->get(route('attendance.index', ['service_id' => $sunday->id, 'service_date' => '2026-12-05']))->assertOk()
            ->assertViewHas('membershipTotal', null)->assertViewHas('busingTotal', null)->assertViewHas('headcountTotal', null);
    }

    public function test_latest_date_can_come_from_headcount_or_busing_and_history_is_unique_and_newest_first(): void
    {
        $service = Service::create(['name' => 'Sunday', 'sunday_service' => true]);
        $group = $this->group();
        $this->report($group, $service, '2026-11-29', 12);
        UsherHeadcount::forceCreate(['service_id' => $service->id, 'service_date' => '2026-12-06', 'headcount' => 0]);
        BusingAttendance::create(['bacenta_id' => $group->id, 'service_id' => $service->id, 'service_date' => '2026-12-06', 'bus_count' => 0]);
        $this->get(route('attendance.index'))->assertOk()->assertViewHas('serviceDate', '2026-12-06')
            ->assertViewHas('headcountTotal', 0)->assertViewHas('busingTotal', 0)->assertViewHas('membershipTotal', null)
            ->assertViewHas('recentDates', fn ($dates) => $dates->all() === ['2026-12-06', '2026-11-29']);
    }

    public function test_empty_install_and_missing_sunday_configuration_are_handled(): void
    {
        $this->get(route('attendance.index'))->assertOk()->assertSee('Start with a service.')
            ->assertViewHas('membershipTotal', null)->assertViewHas('serviceDate', '2026-12-06');
        Service::create(['name' => 'Midweek']);
        $this->get(route('attendance.index'))->assertOk()->assertSee('No Sunday default is set.');
    }

    public function test_invalid_filters_are_rejected_on_both_report_pages(): void
    {
        foreach (['attendance.index', 'attendance.present-members'] as $route) {
            foreach ([['service_id' => 999], ['service_id' => 'invalid'], ['service_date' => 'not-a-date'], ['service_date' => '2026-12-13'], ['bacenta_id' => 999]] as $query) {
                $this->from(route($route))->get(route($route, $query))->assertSessionHasErrors(array_key_first($query));
            }
        }
    }

    public function test_attendee_links_scope_by_reported_bacenta_service_and_date(): void
    {
        $service = Service::create(['name' => 'Sunday', 'sunday_service' => true]);
        $one = $this->group();
        $two = $this->group();
        $grace = Member::create(['first_name' => 'Grace', 'last_name' => 'Mollel', 'phone' => '111', 'bacenta_id' => $one->id]);
        $daniel = Member::create(['first_name' => 'Daniel', 'last_name' => 'John', 'phone' => '222', 'bacenta_id' => $two->id]);
        $this->report($one, $service, '2026-12-06', 1, [$grace->id]);
        $this->report($two, $service, '2026-12-06', 1, [$daniel->id]);
        $filters = ['service_id' => $service->id, 'service_date' => '2026-12-06', 'bacenta_id' => $one->id];
        $this->get(route('attendance.index'))->assertSee(e(route('attendance.present-members', $filters)), false);
        $this->get(route('attendance.present-members', $filters))->assertOk()->assertSee('Grace')->assertDontSee('Daniel')
            ->assertViewHas('members', fn ($members) => $members->total() === 1);
        $this->get(route('attendance.present-members'))->assertOk()->assertSee('Grace')->assertSee('Daniel')
            ->assertViewHas('serviceDate', '2026-12-06');
    }

    public function test_count_only_reports_do_not_invent_present_members(): void
    {
        $service = Service::create(['name' => 'Sunday', 'sunday_service' => true]);
        $this->report($this->group(), $service, '2026-12-06', 20);
        $this->get(route('attendance.present-members'))->assertOk()->assertSee('A count, without a member list.')
            ->assertViewHas('reportedTotal', 20)->assertViewHas('members', fn ($members) => $members->total() === 0);
    }

    private function group(bool $active = true): Bacenta
    {
        $name = 'Bacenta '.++$this->sequence;
        return Bacenta::forceCreate(['bacenta_name' => $name, 'username' => $name, 'password' => 'unused', 'is_active' => $active, 'location' => 'Arusha']);
    }

    private function report(Bacenta $group, Service $service, string $date, int $count, array $ids = []): void
    {
        MembershipAttendance::create(['bacenta_id' => $group->id, 'service_id' => $service->id, 'service_date' => $date, 'member_count' => $count, 'user_ids' => $ids]);
    }
}
