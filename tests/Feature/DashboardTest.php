<?php

namespace Tests\Feature;

use App\Models\Bacenta;
use App\Models\Member;
use App\Models\MembershipAttendance;
use App\Models\Ministry;
use App\Models\Service;
use App\Models\User;
use App\Models\UsherHeadcount;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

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
        Carbon::setTestNow('2026-12-11 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_empty_dashboard_uses_empty_states_instead_of_demo_statistics(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $response->assertOk()->assertViewHas('totalMembers', 0)
            ->assertViewHas('latestMembership', null)
            ->assertViewHas('selectedService', null)
            ->assertSee('Set up your first service.')
            ->assertSee('Make room for your first member.')
            ->assertDontSee('Clients')->assertDontSee('chart.sample');
    }

    public function test_counts_and_service_filter_use_real_records_and_exclude_future_attendance(): void
    {
        $one = $this->group();
        $two = $this->group();
        $this->group(false);
        $this->member($one);
        $this->member($two, ['created_at' => '2026-11-01 10:00:00']);
        Ministry::create(['name' => 'Choir', 'status' => true]);
        Ministry::create(['name' => 'Inactive ministry', 'status' => false]);
        $sunday = Service::create(['name' => 'Sunday service', 'sunday_service' => true]);
        $other = Service::create(['name' => 'Midweek service']);
        $this->attendance($one, $sunday, '2026-12-06', 12);
        $this->attendance($two, $sunday, '2026-12-06', 8);
        $this->attendance($one, $sunday, '2026-12-13', 500);
        $this->attendance($one, $other, '2026-12-09', 3);

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()
            ->assertViewHas('totalMembers', 2)->assertViewHas('newThisMonth', 1)
            ->assertViewHas('activeGroups', 2)->assertViewHas('totalGroups', 3)
            ->assertViewHas('activeMinistries', 1)->assertViewHas('latestMembership', 20)
            ->assertViewHas('reportedGroups', 2)->assertViewHas('reportingPercent', 100)
            ->assertViewHas('history', fn ($history) => $history->count() === 1 && $history[0]['total'] === 20);

        $this->get('/dashboard?service_id='.$other->id)->assertOk()
            ->assertViewHas('latestMembership', 3)
            ->assertViewHas('missingGroups', fn ($groups) => $groups->count() === 1 && $groups->first()->id === $two->id);
    }

    public function test_snapshot_does_not_mix_counts_from_different_dates_and_keeps_zero_reports(): void
    {
        $group = $this->group();
        $service = Service::create(['name' => 'Sunday']);
        $this->attendance($group, $service, '2026-11-29', 10);
        $this->attendance($group, $service, '2026-12-06', 0);

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()
            ->assertViewHas('latestMembership', 0)->assertViewHas('latestHeadcount', null)
            ->assertViewHas('reportedGroups', 1);

        UsherHeadcount::forceCreate(['service_id' => $service->id, 'service_date' => '2026-12-10', 'headcount' => 25]);
        $this->get('/dashboard')->assertOk()->assertViewHas('latestMembership', null)
            ->assertViewHas('latestHeadcount', 25)->assertViewHas('reportedGroups', 0)
            ->assertViewHas('latestDate', fn ($date) => $date->toDateString() === '2026-12-10');
    }

    public function test_bacenta_dashboard_does_not_expose_another_groups_members_or_statistics(): void
    {
        $mine = $this->group();
        $other = $this->group();
        $this->member($mine, ['first_name' => 'MyMember', 'dob' => '2000-12-20']);
        $this->member($other, ['first_name' => 'OtherPrivateMember', 'dob' => '2000-12-21']);
        $service = Service::create(['name' => 'Sunday']);
        $this->attendance($mine, $service, '2026-12-06', 4);
        $this->attendance($other, $service, '2026-12-10', 40);

        $this->actingAs($mine, 'bacenta')->get('/dashboard')->assertOk()
            ->assertViewHas('isAdmin', false)->assertViewHas('totalMembers', 1)
            ->assertViewHas('latestMembership', 4)->assertViewHas('activeGroups', 1)
            ->assertViewHas('birthdays', fn ($birthdays) => $birthdays->count() === 1)
            ->assertSee('MyMember')->assertDontSee('OtherPrivateMember')->assertDontSee('/admin/members');
    }

    public function test_upcoming_birthdays_include_january_and_exclude_dates_beyond_thirty_days(): void
    {
        $group = $this->group();
        $this->member($group, ['first_name' => 'Today', 'dob' => '2000-12-11']);
        $this->member($group, ['first_name' => 'January', 'dob' => '2000-01-05']);
        $this->member($group, ['first_name' => 'Later', 'dob' => '2000-01-20']);

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()
            ->assertViewHas('birthdays', fn ($birthdays) => $birthdays->pluck('member.first_name')->all() === ['Today', 'January']
                && $birthdays[0]['days'] === 0 && $birthdays[1]['date']->year === 2027);
    }

    public function test_february_twenty_ninth_birthdays_are_shown_in_non_leap_years(): void
    {
        Carbon::setTestNow('2027-02-20 12:00:00');
        $this->member($this->group(), ['dob' => '2000-02-29']);

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()
            ->assertViewHas('birthdays', fn ($birthdays) => $birthdays->first()['date']->toDateString() === '2027-02-28');
    }

    public function test_history_is_limited_to_eight_dates_in_chronological_order(): void
    {
        $group = $this->group();
        $service = Service::create(['name' => 'Sunday']);
        for ($day = 1; $day <= 10; $day++) {
            $this->attendance($group, $service, sprintf('2026-11-%02d', $day), $day);
        }

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()
            ->assertViewHas('history', fn ($history) => $history->pluck('total')->all() === [3, 4, 5, 6, 7, 8, 9, 10]);
    }

    public function test_invalid_service_filter_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())->from('/dashboard')
            ->get('/dashboard?service_id=999')->assertRedirect('/dashboard')->assertSessionHasErrors('service_id');
    }

    private function group(bool $active = true): Bacenta
    {
        $id = ++$this->sequence;

        return Bacenta::forceCreate([
            'bacenta_name' => 'Bacenta '.$id, 'username' => 'group'.$id,
            'location' => 'Arusha', 'password' => bcrypt('test-password'), 'is_active' => $active,
        ]);
    }

    private function member(Bacenta $group, array $attributes = []): Member
    {
        return Member::forceCreate([
            'first_name' => 'Member', 'last_name' => 'Test', 'phone' => '255700'.++$this->sequence,
            'bacenta_id' => $group->id, ...$attributes,
        ]);
    }

    private function attendance(Bacenta $group, Service $service, string $date, int $count): void
    {
        MembershipAttendance::create([
            'bacenta_id' => $group->id, 'service_id' => $service->id,
            'service_date' => $date, 'member_count' => $count, 'user_ids' => [],
        ]);
    }
}
